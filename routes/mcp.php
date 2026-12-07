<?php

use App\Http\Controllers\McpController;
use Illuminate\Support\Facades\Route;

/*
| AI assistant connector (Model Context Protocol). Outside the "web" group: no cookies,
| sessions or CSRF; every request carries the MCP_TOKEN instead.
*/
Route::match(['GET', 'POST', 'DELETE'], '/mcp/{token?}', McpController::class)
    ->where('token', '[A-Za-z0-9_\-]{32,200}')
    ->middleware('throttle:120,1')
    ->name('mcp');
