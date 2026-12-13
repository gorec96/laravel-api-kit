<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Encryption\Encrypter;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

final class ReplayIdempotentRequests
{
    /**
     * How long a response is kept for a retry with the same key, in seconds.
     */
    private const int TTL = 60 * 60 * 24;

    /**
     * Answer a retried request that changes something (any method but GET,
     * HEAD and OPTIONS) and carries the same Idempotency-Key with the response
     * of the first attempt, instead of running it again. Even a PUT or DELETE
     * that leaves the same state answers differently the second time, such as
     * a 422 for a password already changed or a 404 for a revoked token. Keys
     * belong to the token that sent them, so a response is only ever replayed
     * to that token, and is kept encrypted with a key only that token yields.
     * A response marked `Cache-Control: no-store` holds a secret (a new token,
     * a TOTP secret, recovery codes), so only the fact that the request
     * succeeded is kept: a retry is answered with a 409, never with the secret.
     * Guests have no token: their requests always run.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->headers->get('Idempotency-Key');
        $user = $request->user('sanctum');
        $token = $user instanceof User ? $user->currentAccessToken() : null;

        if ($key === null || in_array($request->getMethod(), ['GET', 'HEAD', 'OPTIONS'], true) || ! $token instanceof PersonalAccessToken) {
            return $next($request);
        }

        if ($key === '' || mb_strlen($key) > 255) {
            return response()->json(['message' => 'The Idempotency-Key header must be between 1 and 255 characters.'], 400);
        }

        $cacheKey = "idempotency:{$token->id}:".hash('sha256', $key);

        $fingerprint = $this->fingerprint($request);

        // Keyed with the token's own hash, a kept response can no longer be read once the token is revoked or the account deleted...
        $encrypter = new Encrypter(hash_hmac('sha256', $token->token, config()->string('app.key'), true), config()->string('app.cipher'));

        $lock = Cache::lock("{$cacheKey}:lock", 60);

        if ($lock->get() !== true) {
            return response()->json(['message' => 'A request with this Idempotency-Key is still being processed.'], 409);
        }

        try {
            $stored = Cache::get($cacheKey);
            $original = is_string($stored) ? json_decode($encrypter->decryptString($stored), true) : null;

            if (is_array($original)) {
                return $this->replay($original, $fingerprint);
            }

            $response = $next($request);

            // Only a completed request is kept: a failed one is retried for real...
            if ($response->isSuccessful() && ($content = $response->getContent()) !== false) {
                Cache::put($cacheKey, $encrypter->encryptString((string) json_encode(
                    $response->headers->hasCacheControlDirective('no-store')
                        ? ['fingerprint' => $fingerprint]
                        : [
                            'fingerprint' => $fingerprint,
                            'status' => $response->getStatusCode(),
                            'content_type' => $response->headers->get('Content-Type'),
                            'content' => $content,
                        ],
                )), self::TTL);
            }

            return $response;
        } finally {
            $lock->release();
        }
    }

    /**
     * Fingerprint what the request asks for, uploaded files included, which a
     * multipart body leaves out of its raw content. The body may hold a
     * password, so the fingerprint is keyed with the application key.
     */
    private function fingerprint(Request $request): string
    {
        $files = array_map(
            fn (UploadedFile $file): string => (string) hash_file('sha256', $file->getPathname()),
            array_filter(Arr::flatten($request->allFiles()), fn (mixed $file): bool => $file instanceof UploadedFile),
        );

        return hash_hmac('sha256', implode("\n", [
            $request->method(),
            $request->path(),
            $request->getContent(),
            (string) json_encode($request->post()),
            ...$files,
        ]), config()->string('app.key'));
    }

    /**
     * Rebuild the stored response, unless the key was first used for another
     * request, or the response held a secret and was not kept.
     *
     * @param  array<mixed>  $original
     */
    private function replay(array $original, string $fingerprint): Response
    {
        if (! hash_equals(Arr::string($original, 'fingerprint'), $fingerprint)) {
            return response()->json(['message' => 'This Idempotency-Key was already used for a different request.'], 422);
        }

        if (! array_key_exists('content', $original)) {
            return response()->json(['message' => 'This request already succeeded. Its response held a secret, which is never kept, so it can not be sent again.'], 409, ['Idempotent-Replayed' => 'true']);
        }

        $response = response(Arr::string($original, 'content'), Arr::integer($original, 'status'), ['Idempotent-Replayed' => 'true']);

        if (is_string($contentType = $original['content_type'] ?? null)) {
            $response->headers->set('Content-Type', $contentType);
        }

        return $response;
    }
}
