<?php

declare(strict_types=1);

#region USE

use Laravel\Mcp\Facades\Mcp;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;
use Narsil\Cms\Mcp\Servers\PageMetadataServer;

#endregion

Mcp::web('/mcp/narsil/page-metadata', PageMetadataServer::class)
    ->middleware(['auth:sanctum', 'verified', CheckAbilities::class . ':metadata:generate', 'throttle:10,1,narsil-metadata:']);
