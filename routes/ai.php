<?php

use App\Mcp\Servers\PlatbyServer;
use Laravel\Mcp\Facades\Mcp;

// MCP server pro AI klienty. Načítá ho balíček laravel/mcp mimo skupinu "api",
// protože JsonMiddleware by odpovědi zabalil do JSONu podruhé.
Mcp::web('mcp', PlatbyServer::class)->middleware(['auth:sanctum', 'is_admin']);
