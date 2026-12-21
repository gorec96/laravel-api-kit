<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;

test('the openapi document is served locally', function (): void {
    app()->detectEnvironment(fn (): string => 'local');

    $document = $this->getJson('/docs/api.json')->assertOk()->json();

    expect($document['components']['securitySchemes']['http']['scheme'])->toBe('bearer')
        ->and($document['paths']['/v1/login']['post']['security'])->toBe([])
        ->and($document['paths']['/v1/user']['get']['responses']['200']['content'])->toHaveKey('application/vnd.api+json');
});

test('the input of a delete is documented as a json body, never in the url', function (): void {
    app()->detectEnvironment(fn (): string => 'local');

    $operation = $this->getJson('/docs/api.json')->assertOk()->json('paths./v1/user/two-factor.delete');

    expect($operation)->not->toHaveKey('parameters')
        ->and($operation['requestBody']['content']['application/json']['schema']['properties'])->toHaveKeys(['password', 'code', 'recovery_code'])
        ->and($operation['requestBody']['content']['application/json']['schema']['required'])->toBe(['password']);
});

test('the interactive reference is served locally, without a third-party proxy', function (): void {
    app()->detectEnvironment(fn (): string => 'local');

    $this->get('/docs/api')
        ->assertOk()
        ->assertSee('Scalar.createApiReference', escape: false)
        ->assertDontSee('proxy.scalar.com');
});

test('the interactive reference answers two requests in a row without a stored session', function (): void {
    app()->detectEnvironment(fn (): string => 'local');

    $this->get('/docs/api')->assertOk();
    $this->get('/docs/api')->assertOk();

    expect(Schema::hasTable('sessions'))->toBeFalse();
});

test('the documentation is hidden outside the local environment', function (): void {
    $this->get('/docs/api')->assertForbidden();
    $this->getJson('/docs/api.json')->assertForbidden();
});
