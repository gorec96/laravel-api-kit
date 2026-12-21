<?php

declare(strict_types=1);

use App\Actions\DeleteUnverifiedUsers;
use App\Enums\TokenAbility;
use App\Features\Avatars\Models\Avatar;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Sleep;
use Laravel\Sanctum\Sanctum;

beforeEach(function (): void {
    Storage::fake('local');

    $this->user = User::factory()->create();

    /**
     * A JPEG whose left half is red and right half blue, carrying an EXIF
     * orientation and, when given, a marker inside its EXIF segment.
     */
    $this->photo = function (int $width = 800, int $height = 600, int $orientation = 1, string $marker = '', string $name = 'photo.jpg'): UploadedFile {
        $image = imagecreatetruecolor($width, $height);
        imagefilledrectangle($image, 0, 0, intdiv($width, 2) - 1, $height - 1, (int) imagecolorallocate($image, 255, 0, 0));
        imagefilledrectangle($image, intdiv($width, 2), 0, $width - 1, $height - 1, (int) imagecolorallocate($image, 0, 0, 255));

        ob_start();
        imagejpeg($image, null, 95);
        $jpeg = (string) ob_get_clean();

        // A big-endian TIFF header with one IFD entry: Orientation (0x0112), a SHORT...
        $tiff = "MM\x00\x2A".pack('N', 8).pack('n', 1).pack('nnN', 0x0112, 3, 1).pack('n', $orientation)."\x00\x00".pack('N', 0).$marker;
        $exif = "Exif\x00\x00".$tiff;

        return UploadedFile::fake()->createWithContent($name, mb_substr($jpeg, 0, 2, '8bit')."\xFF\xE1".pack('n', mb_strlen($exif, '8bit') + 2).$exif.mb_substr($jpeg, 2, null, '8bit'));
    };

    $this->storedBytes = fn (): string => Storage::disk('local')->get(Avatar::query()->sole()->path) ?? '';
});

test('an uploaded picture is stored re-encoded as a square webp and served to its owner', function (): void {
    Sanctum::actingAs($this->user, ['*']);

    $this->post('/api/v1/user/avatar', ['avatar' => ($this->photo)()])->assertNoContent();

    $response = $this->get('/api/v1/user/avatar')
        ->assertOk()
        ->assertHeader('Content-Type', 'image/webp')
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    $size = getimagesizefromstring($response->streamedContent());

    expect($size[0])->toBe(512)
        ->and($size[1])->toBe(512)
        ->and($size['mime'])->toBe('image/webp');
});

test('nothing of the original file is kept: its bytes, its metadata or its name', function (): void {
    Sanctum::actingAs($this->user, ['*']);

    $this->post('/api/v1/user/avatar', [
        'avatar' => ($this->photo)(marker: 'GPS 41.9028 N 12.4964 E', name: 'holiday-in-rome.jpg'),
    ])->assertNoContent();

    expect(($this->storedBytes)())->toStartWith('RIFF')->not->toContain('GPS 41.9028', 'Exif')
        ->and(Storage::disk('local')->allFiles())->toHaveCount(1)
        ->and(Storage::disk('local')->allFiles()[0])->not->toContain('holiday');
});

test('a picture is turned upright as its exif orientation says', function (int $orientation, array $red, array $blue): void {
    Sanctum::actingAs($this->user, ['*']);

    // The photo is red on its left half and blue on its right half, as stored...
    $this->post('/api/v1/user/avatar', ['avatar' => ($this->photo)(200, 100, orientation: $orientation)])->assertNoContent();

    $avatar = imagecreatefromstring(($this->storedBytes)());
    $isRed = fn (int $color): bool => ($color >> 16 & 0xFF) > 200 && ($color & 0xFF) < 60;
    $isBlue = fn (int $color): bool => ($color & 0xFF) > 200 && ($color >> 16 & 0xFF) < 60;

    expect(imagesx($avatar))->toBe(100)
        ->and($isRed(imagecolorat($avatar, ...$red)))->toBeTrue()
        ->and($isBlue(imagecolorat($avatar, ...$blue)))->toBeTrue();
})->with([
    'mirrored (2)' => [2, [90, 50], [10, 50]],
    'upside down (3)' => [3, [90, 50], [10, 50]],
    'mirrored and turned counter-clockwise (5)' => [5, [50, 10], [50, 90]],
    'turned clockwise (6)' => [6, [50, 10], [50, 90]],
    'mirrored and turned clockwise (7)' => [7, [50, 90], [50, 10]],
    'turned counter-clockwise (8)' => [8, [50, 90], [50, 10]],
]);

test('a new picture replaces the old one and its file', function (): void {
    Sanctum::actingAs($this->user, ['*']);

    $this->post('/api/v1/user/avatar', ['avatar' => ($this->photo)()])->assertNoContent();
    $first = Avatar::query()->sole()->path;

    $this->post('/api/v1/user/avatar', ['avatar' => ($this->photo)(400, 400)])->assertNoContent();

    expect(Avatar::query()->sole()->path)->not->toBe($first)
        ->and(Storage::disk('local')->allFiles())->toBe([Avatar::query()->sole()->path]);
});

test('the avatar can be deleted with its file', function (): void {
    Sanctum::actingAs($this->user, ['*']);

    $this->post('/api/v1/user/avatar', ['avatar' => ($this->photo)()])->assertNoContent();
    $this->delete('/api/v1/user/avatar')->assertNoContent();

    $this->get('/api/v1/user/avatar')->assertNotFound();

    expect(Avatar::query()->count())->toBe(0)
        ->and(Storage::disk('local')->allFiles())->toBe([]);
});

test('an unverified account can still upload and delete its avatar', function (): void {
    $user = User::factory()->unverified()->create();
    $token = $user->createToken('laptop')->plainTextToken;

    $this->withToken($token)->post('/api/v1/user/avatar', ['avatar' => ($this->photo)()])->assertNoContent();
    $this->withToken($token)->delete('/api/v1/user/avatar')->assertNoContent();

    expect(Avatar::query()->count())->toBe(0);
});

test('a seventh upload in a minute is refused', function (): void {
    Sanctum::actingAs($this->user, ['*']);

    foreach (range(1, 6) as $ignored) {
        $this->post('/api/v1/user/avatar', ['avatar' => ($this->photo)(200, 100)])->assertNoContent();
    }

    $this->post('/api/v1/user/avatar', ['avatar' => ($this->photo)(200, 100)])->assertTooManyRequests();
});

test('creating six tokens does not hold up an upload', function (): void {
    Sanctum::actingAs($this->user, ['*']);

    foreach (range(1, 6) as $ignored) {
        $this->postJson('/api/v1/user/tokens', ['name' => 'agent', 'abilities' => [TokenAbility::ReadProfile->value]])->assertCreated();
    }

    $this->post('/api/v1/user/avatar', ['avatar' => ($this->photo)()])->assertNoContent();
});

test('a user without an avatar gets a 404', function (): void {
    Sanctum::actingAs($this->user, ['*']);

    $this->get('/api/v1/user/avatar')->assertNotFound();
});

test('only pictures within the limits are accepted', function (UploadedFile $file): void {
    Sanctum::actingAs($this->user, ['*']);

    $this->post('/api/v1/user/avatar', ['avatar' => $file], ['Accept' => 'application/json'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('avatar');

    expect(Storage::disk('local')->allFiles())->toBe([]);
})->with([
    'not a picture' => fn (): UploadedFile => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'),
    'a picture named like another type' => fn (): UploadedFile => UploadedFile::fake()->createWithContent('photo.jpg', '<svg xmlns="http://www.w3.org/2000/svg"/>'),
    'too many pixels' => fn (): UploadedFile => UploadedFile::fake()->image('huge.png', 4097, 10),
    'too heavy' => fn (): UploadedFile => UploadedFile::fake()->image('heavy.jpg')->size(5121),
    'a broken picture' => fn (): UploadedFile => UploadedFile::fake()->createWithContent('broken.jpg', mb_substr((string) UploadedFile::fake()->image('broken.jpg', 300, 300)->get(), 0, 300, '8bit')),
]);

test('a token limited to reading the profile can download but not change the avatar', function (): void {
    $token = $this->user->createToken('reader', [TokenAbility::ReadProfile->value])->plainTextToken;
    Avatar::factory()->for($this->user)->create();

    $this->withToken($token)->post('/api/v1/user/avatar', ['avatar' => ($this->photo)()])->assertForbidden();
    $this->withToken($token)->delete('/api/v1/user/avatar')->assertForbidden();

    expect(Avatar::query()->count())->toBe(1);
});

test('only the owner ever gets their avatar', function (): void {
    $owner = User::factory()->create();
    Sanctum::actingAs($owner, ['*']);
    $this->post('/api/v1/user/avatar', ['avatar' => ($this->photo)()])->assertNoContent();

    $this->app['auth']->forgetGuards();
    Sanctum::actingAs($this->user, ['*']);

    $this->get('/api/v1/user/avatar')->assertNotFound();
});

test('a retried upload of another picture with the same idempotency key is refused', function (): void {
    $token = $this->user->createToken('laptop')->plainTextToken;

    $this->withToken($token)->withHeader('Idempotency-Key', 'avatar')
        ->post('/api/v1/user/avatar', ['avatar' => ($this->photo)()])
        ->assertNoContent();

    $this->withToken($token)->withHeader('Idempotency-Key', 'avatar')
        ->post('/api/v1/user/avatar', ['avatar' => ($this->photo)(400, 400)])
        ->assertUnprocessable();
});

test('deleting the account erases its avatar and the file', function (): void {
    Sanctum::actingAs($this->user, ['*']);

    $this->post('/api/v1/user/avatar', ['avatar' => ($this->photo)()])->assertNoContent();
    $this->deleteJson('/api/v1/user', ['password' => 'password'])->assertNoContent();

    expect(Avatar::query()->count())->toBe(0)
        ->and(Storage::disk('local')->allFiles())->toBe([]);
});

test('the cleanup of unverified accounts erases their avatar and the file', function (): void {
    $user = User::factory()->unverified()->create(['created_at' => now()->subDays(8)]);
    Sanctum::actingAs($user, ['*']);

    $this->post('/api/v1/user/avatar', ['avatar' => ($this->photo)()])->assertNoContent();

    resolve(DeleteUnverifiedUsers::class)->handle();

    expect($user->fresh())->toBeNull()
        ->and(Avatar::query()->count())->toBe(0)
        ->and(Storage::disk('local')->allFiles())->toBe([]);
});

test('pictures stay on the private disk even when the default disk is public', function (): void {
    config(['filesystems.default' => 'public']);
    Storage::fake('public');
    Sanctum::actingAs($this->user, ['*']);

    $this->post('/api/v1/user/avatar', ['avatar' => ($this->photo)()])->assertNoContent();

    $this->get('/api/v1/user/avatar')->assertOk();

    expect(Storage::disk('public')->allFiles())->toBe([])
        ->and(Storage::disk('local')->allFiles())->toBe([Avatar::query()->sole()->path]);
});

test('a picture that could not become the avatar is not left on the disk', function (): void {
    Avatar::saving(fn (): never => throw new RuntimeException('The database is unavailable.'));
    Sanctum::actingAs($this->user, ['*']);

    $this->post('/api/v1/user/avatar', ['avatar' => ($this->photo)()])->assertInternalServerError();

    expect(Storage::disk('local')->allFiles())->toBe([]);
});

test('an upload waits for the one already changing the avatar, and leaves nothing behind if it gives up', function (): void {
    Sanctum::actingAs($this->user, ['*']);
    $this->post('/api/v1/user/avatar', ['avatar' => ($this->photo)()])->assertNoContent();
    $first = Avatar::query()->sole()->path;

    $running = Cache::lock("avatar:{$this->user->id}", 10);
    $running->get();
    Sleep::fake(syncWithCarbon: true);

    $this->post('/api/v1/user/avatar', ['avatar' => ($this->photo)(400, 400)])->assertInternalServerError();

    $running->release();

    expect(Storage::disk('local')->allFiles())->toBe([$first]);
});

test('an account whose deletion fails keeps its avatar and the file', function (): void {
    Sanctum::actingAs($this->user, ['*']);
    $this->post('/api/v1/user/avatar', ['avatar' => ($this->photo)()])->assertNoContent();

    User::deleting(fn (): never => throw new RuntimeException('The database is unavailable.'));

    $this->deleteJson('/api/v1/user', ['password' => 'password'])->assertInternalServerError();

    expect(Storage::disk('local')->allFiles())->toBe([Avatar::query()->sole()->path]);
});

test('deleting the account is not held up by an upload that does not let go', function (): void {
    Sanctum::actingAs($this->user, ['*']);
    $this->post('/api/v1/user/avatar', ['avatar' => ($this->photo)()])->assertNoContent();

    Cache::lock("avatar:{$this->user->id}", 10)->get();
    Sleep::fake(syncWithCarbon: true);

    $this->deleteJson('/api/v1/user', ['password' => 'password'])->assertNoContent();

    expect(Storage::disk('local')->allFiles())->toBe([]);
});
