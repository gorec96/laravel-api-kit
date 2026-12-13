<?php

declare(strict_types=1);

test('the health check endpoint responds', function (): void {
    $this->get('/up')->assertOk();
});

test('unknown routes return json', function (): void {
    $this->get('/nope')
        ->assertNotFound()
        ->assertJsonStructure(['message']);
});

test('stored files are never served from a /storage url', function (string $method): void {
    $this->json($method, '/storage/avatars/photo.webp')->assertNotFound();
})->with(['GET', 'PUT']);
