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
