<?php

/**
 * Ahmed Framework - Entry Point
 * 
 * This is the single entry point for all HTTP requests.
 * The web server should redirect all requests here.
 */

use Ahmed\Foundation\Application;
use Ahmed\Http\Request;

// ════════════════════════════════════════════════════════════════
// 1. LOAD AUTOLOADER
// ════════════════════════════════════════════════════════════════

require __DIR__ . '/../autoload.php';

// ════════════════════════════════════════════════════════════════
// 2. CREATE APPLICATION INSTANCE
// ════════════════════════════════════════════════════════════════

$app = new Application(
    basePath: dirname(__DIR__)
);

// The Application:
// Initializes Container
// Registers core services (Request, Router, Kernel)
// Binds paths (app, config, public, storage)

// ════════════════════════════════════════════════════════════════
// 3. LOAD ROUTES
// ════════════════════════════════════════════════════════════════

// Get router from container
$router = $app->make('router');

// Load route definitions
require __DIR__ . '/../routes/web.php';

// Routes are now registered in the Router

// ════════════════════════════════════════════════════════════════
// 4. HANDLE REQUEST
// ════════════════════════════════════════════════════════════════

// Capture incoming HTTP request
$request = Request::capture();

// Handle request through Application
// This will:
// 1. Bootstrap the application
// 2. Get Kernel from container
// 3. Kernel dispatches request to Router
// 4. Router finds matching route
// 5. Router resolves and executes controller
// 6. Response is returned
$response = $app->handle($request);

// ════════════════════════════════════════════════════════════════
// 5. SEND RESPONSE
// ════════════════════════════════════════════════════════════════

// Send response to browser
// - Sends HTTP headers
// - Sends response body
$response->send();

// ════════════════════════════════════════════════════════════════
// 6. TERMINATE
// ════════════════════════════════════════════════════════════════

// Perform cleanup tasks (after response sent)
// - Log request/response
// - Close connections
// - etc.
$app->terminate($request, $response);

// ════════════════════════════════════════════════════════════════
// END OF REQUEST LIFECYCLE
// ════════════════════════════════════════════════════════════════