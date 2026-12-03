<?php

declare(strict_types=1);

use App\Enums\TokenAbility;
use App\Features\Mcp\Mcp\Servers\AppServer;
use App\Features\Mcp\Mcp\Tools\CurrentUserTool;
use App\Models\User;
use Illuminate\Support\Str;

test('agents can read the current user', function (): void {
    $user = User::factory()->create();
    $user->withAccessToken($user->createToken('agent', [TokenAbility::ReadProfile->value])->accessToken);

    AppServer::actingAs($user)
        ->tool(CurrentUserTool::class)
        ->assertOk()
        ->assertStructuredContent([
            'name' => $user->name,
            'email' => $user->email,
            'email_verified' => true,
        ]);
});

test('the mcp endpoint requires a token', function (): void {
    $this->postJson('/mcp', [
        'jsonrpc' => '2.0',
        'id' => 1,
        'method' => 'tools/list',
    ])->assertUnauthorized();
});

test('the mcp endpoint lists tools for token holders', function (): void {
    $token = User::factory()->create()->createToken('agent')->plainTextToken;

    $this->withToken($token)->postJson('/mcp', [
        'jsonrpc' => '2.0',
        'id' => 1,
        'method' => 'tools/list',
    ])->assertOk()->assertJsonPath('result.tools.0.name', 'current-user-tool');
});

test('tools are hidden from tokens without the ability they need', function (): void {
    $token = User::factory()->create()->createToken('agent', ['unknown:ability'])->plainTextToken;

    $this->withToken($token)->postJson('/mcp', [
        'jsonrpc' => '2.0',
        'id' => 1,
        'method' => 'tools/list',
    ])->assertOk()->assertJsonCount(0, 'result.tools');
});

test('tools act on behalf of the token owner', function (): void {
    $user = User::factory()->create();

    $this->withToken($user->createToken('agent')->plainTextToken)->postJson('/mcp', [
        'jsonrpc' => '2.0',
        'id' => 1,
        'method' => 'tools/call',
        'params' => ['name' => 'current-user-tool', 'arguments' => []],
    ])->assertOk()->assertJsonPath('result.structuredContent.email', $user->email);
});

test('tools can not be called with a token without the ability they need', function (): void {
    $user = User::factory()->create();

    $this->withToken($user->createToken('agent', ['unknown:ability'])->plainTextToken)->postJson('/mcp', [
        'jsonrpc' => '2.0',
        'id' => 1,
        'method' => 'tools/call',
        'params' => ['name' => 'current-user-tool', 'arguments' => []],
    ])->assertBadRequest()
        ->assertJsonPath('error.code', -32602)
        ->assertJsonPath('error.message', 'Tool [current-user-tool] not found.')
        ->assertJsonMissingPath('result')
        ->assertDontSee($user->email);
});

test('every tool decides which tokens it is shown to', function (): void {
    $files = [...glob(app_path('Mcp/Tools/*.php')) ?: [], ...glob(app_path('Features/*/Mcp/Tools/*.php')) ?: []];

    expect($files)->not->toBeEmpty();

    foreach ($files as $file) {
        $tool = 'App'.str_replace(['/', '.php'], ['\\', ''], Str::after($file, app_path()));

        expect(method_exists($tool, 'shouldRegister'))->toBeTrue("{$tool} must define shouldRegister.");
    }
});
