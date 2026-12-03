<?php

declare(strict_types=1);

namespace App\Features\Mcp\Mcp\Servers;

use App\Features\Mcp\Mcp\Tools\CurrentUserTool;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('App Server')]
#[Version('1.0.0')]
#[Instructions('Exposes this application to AI agents on behalf of the user who owns the API token.')]
final class AppServer extends Server
{
    protected array $tools = [
        CurrentUserTool::class,
    ];

    protected array $resources = [
        //
    ];

    protected array $prompts = [
        //
    ];
}
