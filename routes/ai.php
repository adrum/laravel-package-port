<?php

use App\Http\Middleware\RecordUsage;
use App\Mcp\Servers\CatalogServer;
use Laravel\Mcp\Facades\Mcp;

Mcp::web('/mcp', CatalogServer::class)->middleware(['throttle:120,1', RecordUsage::class.':mcp']);
