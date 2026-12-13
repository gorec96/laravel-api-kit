<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Context;
use Illuminate\Support\Str;

test('every response carries the id that the logs and queued jobs carry', function (): void {
    $requestId = $this->getJson('/api/v1/user')->assertUnauthorized()->headers->get('Request-Id');

    expect(Str::isUuid($requestId))->toBeTrue()
        ->and(Context::get('request_id'))->toBe($requestId);
});

test('browsers can read the request id', function (): void {
    $exposed = $this->getJson('/api/v1/user', ['Origin' => 'http://localhost:3000'])->headers->get('Access-Control-Expose-Headers');

    expect(explode(', ', (string) $exposed))->toContain('Request-Id');
});
