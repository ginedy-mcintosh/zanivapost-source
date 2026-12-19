<?php

declare(strict_types=1);

use App\Http\Middleware\Mcp\AuthenticateMcp;
use App\Http\Middleware\Mcp\ChallengeChatGptToolCalls;
use App\Http\Middleware\Mcp\LoadMcpWorkspace;
use App\Mcp\Servers\TryPostServer;
use Illuminate\Support\Facades\Route;
use Laravel\Mcp\Facades\Mcp;

Route::middleware('throttle:mcp-oauth')->group(fn () => Mcp::oauthRoutes());

Mcp::web('/mcp/trypost', TryPostServer::class)
    ->middleware([ChallengeChatGptToolCalls::class, AuthenticateMcp::class.':api', LoadMcpWorkspace::class, 'throttle:mcp'])
    ->name('mcp.trypost');

// The same server under the ZanivaPost name; /mcp/trypost stays for apps already connected to it.
Mcp::web('/mcp/zanivapost', TryPostServer::class)
    ->middleware([ChallengeChatGptToolCalls::class, AuthenticateMcp::class.':api', LoadMcpWorkspace::class, 'throttle:mcp'])
    ->name('mcp.zanivapost');
