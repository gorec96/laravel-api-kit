<?php

test('the health check endpoint responds', function () {
    $this->get('/up')->assertOk();
});

test('unknown routes return json', function () {
    $this->get('/nope')
        ->assertNotFound()
        ->assertJsonStructure(['message']);
});
