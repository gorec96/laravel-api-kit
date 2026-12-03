<?php

declare(strict_types=1);

test('the openapi document is served locally', function (): void {
    app()->detectEnvironment(fn (): string => 'local');

    $document = $this->getJson('/docs/api.json')->assertOk()->json();

    expect($document['components']['securitySchemes']['http']['scheme'])->toBe('bearer')
        ->and($document['paths']['/v1/login']['post']['security'])->toBe([])
        ->and($document['paths']['/v1/user']['get']['responses']['200']['content'])->toHaveKey('application/vnd.api+json');
});

test('the interactive reference is served locally, without a third-party proxy', function (): void {
    app()->detectEnvironment(fn (): string => 'local');

    $this->get('/docs/api')
        ->assertOk()
        ->assertSee('Scalar.createApiReference', escape: false)
        ->assertDontSee('proxy.scalar.com');
});

test('the documentation is hidden outside the local environment', function (): void {
    $this->get('/docs/api')->assertForbidden();
    $this->getJson('/docs/api.json')->assertForbidden();
});
