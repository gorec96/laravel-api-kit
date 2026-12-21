<?php

declare(strict_types=1);

use App\Features\Mcp\Mcp\Servers\AppServer;
use Laravel\Mcp\Facades\Mcp;

// Agents authenticate with the same Sanctum tokens as any other API client...
Mcp::web('/mcp', AppServer::class)
    ->middleware(['auth:sanctum', 'verified', 'throttle:api']);
