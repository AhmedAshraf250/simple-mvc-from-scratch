<?php

namespace Ahmed\Foundation;

use Ahmed\Container\Container;
use Ahmed\Http\Request;
use Ahmed\Http\Response;
use Ahmed\Routing\Router;
use Exception;
use Throwable;

/**
 * HTTP Kernel - Handles HTTP request/response lifecycle
 * 
 * Design Patterns Used:
 * - Pipeline Pattern: Processes request through middleware layers
 * - Template Method Pattern: Defines request handling skeleton
 * - Chain of Responsibility: Middleware chain processing
 * 
 * SOLID Principles:
 * - Single Responsibility: Only handles HTTP request lifecycle
 * - Open/Closed: Extensible via middleware without modification
 * - Dependency Inversion: Depends on abstractions (Container, Router)
 */
class Kernel
{
    /**
     * Application container
     * @var Container
     */
    protected Container $container;

    /**
     * Router instance
     * @var Router
     */
    protected Router $router;

    /**
     * Global middleware stack
     * Applied to all requests
     * @var array
     */
    protected array $middleware = [];

    /**
     * Middleware groups
     * @var array
     */
    protected array $middlewareGroups = [
        'web' => [],
        'api' => [],
    ];

    /**
     * Route middleware aliases
     * @var array
     */
    protected array $routeMiddleware = [];

    /**
     * Create a new HTTP Kernel instance
     * 
     * @param Container $container
     */
    public function __construct(Container $container)
    {
        $this->container = $container;
        $this->router = $container->make(Router::class);
    }

    /**
     * Handle an incoming HTTP request
     * Main entry point for request processing
     * 
     * @param Request $request
     * @return Response
     */
    public function handle(Request $request): Response
    {
        try {
            // Bind request to container for easy access
            $this->container->instance(Request::class, $request);

            // Dispatch request through router
            $response = $this->dispatchToRouter($request);

            // Prepare response for sending
            return $response->prepare();
        } catch (Throwable $e) {
            // Handle exceptions and convert to response
            return $this->handleException($request, $e);
        }
    }

    /**
     * Dispatch the request to the router
     * 
     * @param Request $request
     * @return Response
     */
    protected function dispatchToRouter(Request $request): Response
    {
        return $this->router->dispatch($request);
    }

    /**
     * Handle exception and convert to HTTP response
     * 
     * @param Request $request
     * @param Throwable $e
     * @return Response
     */
    protected function handleException(Request $request, Throwable $e): Response
    {
        // In production: log error and show generic message
        // In development: show detailed error

        $statusCode = $this->getStatusCodeFromException($e);

        // Check if request expects JSON
        if ($request->expectsJson() || $request->isAjax()) {
            return $this->renderJsonException($e, $statusCode);
        }

        // Render HTML exception
        return $this->renderHtmlException($e, $statusCode);
    }

    /**
     * Get HTTP status code from exception
     * 
     * @param Throwable $e
     * @return int
     */
    protected function getStatusCodeFromException(Throwable $e): int
    {
        // Check if it's an HTTP exception with status code property
        if (property_exists($e, 'statusCode')) {
            return $e->statusCode;
        }

        // Check if exception has getStatusCode method (custom exceptions)
        if (method_exists($e, 'getStatusCode') && is_callable([$e, 'getStatusCode'])) {
            return $e->getStatusCode();
        }

        // Check for specific exception types
        $exceptionMap = [
            'NotFoundException' => 404,
            'NotFoundHttpException' => 404,
            'UnauthorizedException' => 401,
            'ForbiddenException' => 403,
            'ValidationException' => 422,
            'MethodNotAllowedException' => 405,
        ];

        $exceptionClass = get_class($e);
        $shortClass = substr($exceptionClass, strrpos($exceptionClass, '\\') + 1);

        if (isset($exceptionMap[$shortClass])) {
            return $exceptionMap[$shortClass];
        }

        // Default to 500 Internal Server Error
        return 500;
    }

    /**
     * Render exception as JSON response
     * 
     * @param Throwable $e
     * @param int $statusCode
     * @return Response
     */
    protected function renderJsonException(Throwable $e, int $statusCode): Response
    {
        $data = [
            'error' => true,
            'message' => $e->getMessage(),
        ];

        // Add debug info if in debug mode
        if ($this->container->make(Application::class)->isDebug()) {
            $data['exception'] = get_class($e);
            $data['file'] = $e->getFile();
            $data['line'] = $e->getLine();
            $data['trace'] = $e->getTraceAsString();
        }

        return Response::json($data, $statusCode);
    }

    /**
     * Render exception as HTML response
     * 
     * @param Throwable $e
     * @param int $statusCode
     * @return Response
     */
    protected function renderHtmlException(Throwable $e, int $statusCode): Response
    {
        $isDebug = $this->container->make(Application::class)->isDebug();

        if ($isDebug) {
            // Detailed error page
            $html = $this->renderDetailedError($e, $statusCode);
        } else {
            // Generic error page
            $html = $this->renderGenericError($statusCode);
        }

        return new Response($html, $statusCode);
    }

    /**
     * Render detailed error page (for development)
     * 
     * @param Throwable $e
     * @param int $statusCode
     * @return string
     */
    protected function renderDetailedError(Throwable $e, int $statusCode): string
    {
        $class = get_class($e);
        $message = htmlspecialchars($e->getMessage());
        $file = htmlspecialchars($e->getFile());
        $line = $e->getLine();
        $trace = nl2br(htmlspecialchars($e->getTraceAsString()));

        return <<<HTML
<!DOCTYPE html>
<html>
<head>
    <title>Error {$statusCode}</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .error-container { background: white; padding: 20px; border-radius: 5px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .error-title { color: #d32f2f; margin: 0 0 10px 0; }
        .error-message { font-size: 18px; margin: 10px 0; }
        .error-details { background: #f5f5f5; padding: 15px; border-radius: 3px; margin: 15px 0; }
        .error-trace { background: #263238; color: #aed581; padding: 15px; border-radius: 3px; overflow-x: auto; font-size: 12px; }
        .label { font-weight: bold; color: #666; }
    </style>
</head>
<body>
    <div class="error-container">
        <h1 class="error-title">⚠️ Error {$statusCode}</h1>
        <div class="error-message">{$message}</div>
        <div class="error-details">
            <p><span class="label">Exception:</span> {$class}</p>
            <p><span class="label">File:</span> {$file}</p>
            <p><span class="label">Line:</span> {$line}</p>
        </div>
        <div class="error-trace">{$trace}</div>
    </div>
</body>
</html>
HTML;
    }

    /**
     * Render generic error page (for production)
     * 
     * @param int $statusCode
     * @return string
     */
    protected function renderGenericError(int $statusCode): string
    {
        $message = match ($statusCode) {
            404 => 'Page Not Found',
            403 => 'Forbidden',
            401 => 'Unauthorized',
            500 => 'Internal Server Error',
            503 => 'Service Unavailable',
            default => 'An Error Occurred'
        };

        return <<<HTML
<!DOCTYPE html>
<html>
<head>
    <title>Error {$statusCode}</title>
    <style>
        body { font-family: Arial, sans-serif; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; background: #f5f5f5; }
        .error-container { text-align: center; padding: 40px; background: white; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .error-code { font-size: 72px; font-weight: bold; color: #d32f2f; margin: 0; }
        .error-message { font-size: 24px; color: #666; margin: 20px 0; }
    </style>
</head>
<body>
    <div class="error-container">
        <h1 class="error-code">{$statusCode}</h1>
        <p class="error-message">{$message}</p>
    </div>
</body>
</html>
HTML;
    }

    /**
     * Terminate the request/response cycle
     * Called after response has been sent
     * 
     * @param Request $request
     * @param Response $response
     * @return void
     */
    public function terminate(Request $request, Response $response): void
    {
        // Perform any cleanup tasks
        // Log request/response
        // Close database connections
        // etc.

        // This is called AFTER response is sent to user
        // So it doesn't affect response time
    }

    /**
     * Get the router instance
     * 
     * @return Router
     */
    public function getRouter(): Router
    {
        return $this->router;
    }

    /**
     * Add global middleware
     * 
     * @param string $middleware
     * @return $this
     */
    public function pushMiddleware(string $middleware): static
    {
        $this->middleware[] = $middleware;
        return $this;
    }

    /**
     * Get global middleware
     * 
     * @return array
     */
    public function getMiddleware(): array
    {
        return $this->middleware;
    }

    /**
     * Add middleware to a group
     * 
     * @param string $group
     * @param string $middleware
     * @return $this
     */
    public function pushMiddlewareToGroup(string $group, string $middleware): static
    {
        if (!isset($this->middlewareGroups[$group])) {
            $this->middlewareGroups[$group] = [];
        }

        $this->middlewareGroups[$group][] = $middleware;
        return $this;
    }

    /**
     * Register route middleware alias
     * 
     * @param string $name
     * @param string $class
     * @return $this
     */
    public function aliasMiddleware(string $name, string $class): static
    {
        $this->routeMiddleware[$name] = $class;
        return $this;
    }

    /**
     * Get middleware groups
     * 
     * @return array
     */
    public function getMiddlewareGroups(): array
    {
        return $this->middlewareGroups;
    }

    /**
     * Get route middleware
     * 
     * @return array
     */
    public function getRouteMiddleware(): array
    {
        return $this->routeMiddleware;
    }
}
