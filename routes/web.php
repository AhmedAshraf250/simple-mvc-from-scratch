<?php

/**
 * Web Routes
 * 
 * Define your application routes here.
 * Routes are loaded by public/index.php
 * 
 * @var \Ahmed\Routing\Router $router
 */

use Ahmed\Http\Request;
use Ahmed\Http\Response;
use Ahmed\Routing\Router;
use App\Controllers\HomeController;

// ════════════════════════════════════════════════════════════════
// BASIC ROUTES
// ════════════════════════════════════════════════════════════════

// Home page
// $router->get('/', [HomeController::class, 'index'])
$router->get('/', [HomeController::class, 'index'])
    ->name('home');
$router->get('/t', [HomeController::class, 'test'])
    ->name('test');

// Hello World example
$router->get('/hello', [HomeController::class, 'hello'])
    ->name('hello');

// ════════════════════════════════════════════════════════════════
// CLOSURE ROUTES
// ════════════════════════════════════════════════════════════════

// Simple closure
$router->get('/test', function (Router $router) {
    return Response::json([
        'message' => 'Test route working!',
        'timestamp' => time()
    ]);
});

// Closure with Request injection
$router->get('/echo', function (Request $request) {
    $name = $request->input('name', 'Guest');

    return Response::json([
        'message' => "Hello, {$name}!",
        'method' => $request->method(),
        'path' => $request->path()
    ]);
});

// ════════════════════════════════════════════════════════════════
// ROUTES WITH PARAMETERS
// ════════════════════════════════════════════════════════════════

// Route with parameter
$router->get('/users/{id}', function (Request $request, int $id) {
    return Response::json([
        'user_id' => $id,
        'message' => "Showing user #{$id}"
    ]);
})->where('id', '[0-9]+')
    ->name('users.show');

// Multiple parameters
$router->get('/posts/{id}/comments/{commentId}', function ($id, $commentId) {
    return Response::json([
        'post_id' => $id,
        'comment_id' => $commentId
    ]);
})->where([
    'id' => '[0-9]+',
    'commentId' => '[0-9]+'
]);

// ════════════════════════════════════════════════════════════════
// ROUTE GROUPS
// ════════════════════════════════════════════════════════════════

// API routes group
$router->group(['prefix' => 'api'], function ($router) {

    // GET /api/status
    $router->get('/status', function () {
        return Response::json([
            'status' => 'running',
            'version' => '1.0.0'
        ]);
    });

    // GET /api/health
    $router->get('/health', function () {
        return Response::json(['healthy' => true]);
    });
});

// Admin routes group (for future use with middleware)
$router->group(['prefix' => 'admin'], function ($router) {

    $router->get('/dashboard', function () {
        return Response::make('<h1>Admin Dashboard</h1>');
    })->name('admin.dashboard');
});

// ════════════════════════════════════════════════════════════════
// GLOBAL PARAMETER PATTERNS
// ════════════════════════════════════════════════════════════════

// Apply patterns globally
$router->pattern('id', '[0-9]+');
$router->pattern('uuid', '[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}');

// ════════════════════════════════════════════════════════════════
// HTTP METHOD EXAMPLES
// ════════════════════════════════════════════════════════════════

// POST example
$router->post('/contact', function (Request $request) {
    $name = $request->input('name');
    $email = $request->input('email');
    $message = $request->input('message');

    return Response::json([
        'success' => true,
        'message' => 'Contact form submitted',
        'data' => compact('name', 'email', 'message')
    ], 201);
});

// PUT example
$router->put('/users/{id}', function (Request $request, int $id) {
    return Response::json([
        'success' => true,
        'message' => "User #{$id} updated",
        'data' => $request->only(['name', 'email'])
    ]);
});

// DELETE example
$router->delete('/users/{id}', function (int $id) {
    return Response::json([
        'success' => true,
        'message' => "User #{$id} deleted"
    ]);
});

// MATCH multiple methods
$router->match(['GET', 'POST'], '/form', function (Request $request) {
    if ($request->isPost()) {
        return Response::json([
            'message' => 'Form submitted',
            'data' => $request->post()
        ]);
    }

    return Response::make('<form method="POST">...</form>');
});

// ANY method
$router->any('/webhook', function (Request $request) {
    return Response::json([
        'received' => true,
        'method' => $request->method()
    ]);
});
