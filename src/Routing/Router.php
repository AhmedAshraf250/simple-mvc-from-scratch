<?php

namespace Ahmed\Routing;

use Ahmed\Container\Container;
use Ahmed\Http\Request;
use Ahmed\Http\Response;
use Closure;
use Exception;

/**
 * Router - Manages and dispatches routes
 * 
 * Design Patterns Used:
 * - Registry Pattern: Stores and retrieves routes
 * - Factory Pattern: Creates Route instances
 * - Chain of Responsibility: Tries routes until one matches
 * - Facade Pattern: Simplifies route registration
 * 
 * SOLID Principles:
 * - Single Responsibility: Only manages routing logic
 * - Open/Closed: Extensible via route groups and custom matchers
 * - Dependency Inversion: Depends on Container abstraction
 */
class Router
{
    /**
     * Application container instance
     * @var Container
     */
    protected Container $container;

    /**
     * All registered routes
     * @var array
     */
    protected array $routes = [];

    /**
     * Named routes registry
     * @var array
     */
    protected array $namedRoutes = [];

    /**
     * Current route group attributes
     * @var array
     */
    protected array $groupStack = [];

    /**
     * Currently matched route
     * @var Route|null
     */
    protected ?Route $currentRoute = null;

    /**
     * Global route patterns (constraints)
     * @var array
     */
    protected array $patterns = [];

    /**
     * Create a new Router instance
     * 
     * @param Container $container
     */
    public function __construct(Container $container)
    {
        $this->container = $container;
    }

    /**
     * Register a GET route
     * 
     * @param string $uri
     * @param Closure|array|string $action
     * @return Route
     */
    public function get(string $uri, Closure|array|string $action): Route
    {
        return $this->addRoute('GET', $uri, $action);
    }

    /**
     * Register a POST route
     * 
     * @param string $uri
     * @param Closure|array|string $action
     * @return Route
     */
    public function post(string $uri, Closure|array|string $action): Route
    {
        return $this->addRoute('POST', $uri, $action);
    }

    /**
     * Register a PUT route
     * 
     * @param string $uri
     * @param Closure|array|string $action
     * @return Route
     */
    public function put(string $uri, Closure|array|string $action): Route
    {
        return $this->addRoute('PUT', $uri, $action);
    }

    /**
     * Register a PATCH route
     * 
     * @param string $uri
     * @param Closure|array|string $action
     * @return Route
     */
    public function patch(string $uri, Closure|array|string $action): Route
    {
        return $this->addRoute('PATCH', $uri, $action);
    }

    /**
     * Register a DELETE route
     * 
     * @param string $uri
     * @param Closure|array|string $action
     * @return Route
     */
    public function delete(string $uri, Closure|array|string $action): Route
    {
        return $this->addRoute('DELETE', $uri, $action);
    }

    /**
     * Register a route that responds to any HTTP method
     * 
     * @param string $uri
     * @param Closure|array|string $action
     * @return Route
     */
    public function any(string $uri, Closure|array|string $action): Route
    {
        return $this->addRoute(['GET', 'POST', 'PUT', 'PATCH', 'DELETE'], $uri, $action);
    }

    /**
     * Register a route that responds to multiple HTTP methods
     * 
     * @param array $methods
     * @param string $uri
     * @param Closure|array|string $action
     * @return Route
     */
    public function match(array $methods, string $uri, Closure|array|string $action): Route
    {
        return $this->addRoute($methods, $uri, $action);
    }

    /**
     * Add a route to the collection
     * 
     * @param array|string $methods
     * @param string $uri
     * @param Closure|array|string $action
     * @return Route
     */
    protected function addRoute(array|string $methods, string $uri, Closure|array|string $action): Route
    {
        $route = new Route($methods, $uri, $action);

        // Apply group attributes if inside a group
        if (!empty($this->groupStack)) {
            $this->applyGroupAttributes($route);
        }

        // Apply global patterns
        if (!empty($this->patterns)) {
            $route->where($this->patterns);
        }

        // Store the route
        $this->routes[] = $route;

        return $route;
    }

    /**
     * Apply group attributes to a route
     * 
     * @param Route $route
     * @return void
     */
    protected function applyGroupAttributes(Route $route): void
    {
        $attributes = end($this->groupStack);

        // Apply prefix
        if (isset($attributes['prefix'])) {
            $route->setPrefix($attributes['prefix']);
        }

        // Apply middleware
        if (isset($attributes['middleware'])) {
            $route->middleware($attributes['middleware']);
        }
    }

    /**
     * Create a route group with shared attributes
     * 
     * @param array $attributes
     * @param Closure $callback
     * @return void
     */
    public function group(array $attributes, Closure $callback): void
    {
        // Merge with parent group if exists
        if (!empty($this->groupStack)) {
            $attributes = $this->mergeGroupAttributes($attributes, end($this->groupStack));
        }

        // Add to group stack
        $this->groupStack[] = $attributes;

        // Execute callback (routes will be registered with group attributes)
        $callback($this);

        // Remove from stack
        array_pop($this->groupStack);
    }

    /**
     * Merge group attributes with parent group
     * 
     * @param array $new
     * @param array $old
     * @return array
     */
    protected function mergeGroupAttributes(array $new, array $old): array
    {
        // Merge prefixes
        if (isset($old['prefix'])) {
            $new['prefix'] = trim($old['prefix'], '/') . '/' . trim($new['prefix'] ?? '', '/');
        }

        // Merge middleware
        if (isset($old['middleware'])) {
            $new['middleware'] = array_merge(
                (array) $old['middleware'],
                (array) ($new['middleware'] ?? [])
            );
        }

        return $new;
    }

    /**
     * Set global parameter pattern
     * 
     * @param string|array $key
     * @param string|null $pattern
     * @return $this
     */
    public function pattern(string|array $key, ?string $pattern = null): static
    {
        if (is_array($key)) {
            $this->patterns = array_merge($this->patterns, $key);
        } else {
            $this->patterns[$key] = $pattern;
        }

        return $this;
    }

    /**
     * Dispatch the request to matching route
     * 
     * @param Request $request
     * @return Response
     * @throws Exception
     */
    public function dispatch(Request $request): Response
    {
        // Find matching route
        $route = $this->findRoute($request);

        if (!$route) {
            return $this->handleNotFound($request);
        }

        // Store current route
        $this->currentRoute = $route;

        // Bind route parameters to request
        $request->setRouteParameters($route->getParameters());

        // Execute the route action
        return $this->runRoute($request, $route);
    }

    /**
     * Find the route matching the request
     * 
     * @param Request $request
     * @return Route|null
     */
    protected function findRoute(Request $request): ?Route
    {
        $method = $request->method();
        $path = $request->path();

        foreach ($this->routes as $route) {
            if ($route->matches($method, $path)) {
                return $route;
            }
        }

        return null;
    }

    /**
     * Run the route action and return response
     * 
     * @param Request $request
     * @param Route $route
     * @return Response
     * @throws Exception
     */
    protected function runRoute(Request $request, Route $route): Response
    {
        $action = $route->getAction();

        // Handle Closure action
        if ($action instanceof Closure) {
            return $this->runClosure($request, $action);
        }

        // Handle Controller action
        return $this->runController($request, $route);
    }

    /**
     * Run a Closure action
     * 
     * @param Request $request
     * @param Closure $action
     * @return Response
     */
    protected function runClosure(Request $request, Closure $action): Response
    {
        // Resolve dependencies for closure
        $parameters = $this->resolveMethodDependencies($action, $request);

        $response = call_user_func_array($action, $parameters);

        return $this->prepareResponse($response);
    }

    /**
     * Run a Controller action
     * 
     * @param Request $request
     * @param Route $route
     * @return Response
     * @throws Exception
     */
    protected function runController(Request $request, Route $route): Response
    {
        $controllerAction = $route->getControllerAction();

        if (!$controllerAction) {
            throw new Exception("Invalid route action");
        }

        [$controller, $method] = $controllerAction;

        // Resolve controller from container (with dependency injection)
        $controllerInstance = $this->container->make($controller);

        // Check if method exists
        if (!method_exists($controllerInstance, $method)) {
            throw new Exception("Method {$method} not found in controller {$controller}");
        }

        // Resolve method dependencies
        $parameters = $this->resolveMethodDependencies(
            [$controllerInstance, $method],
            $request
        );

        // Call controller method
        $response = call_user_func_array([$controllerInstance, $method], $parameters);

        return $this->prepareResponse($response);
    }

    /**
     * Resolve method dependencies using reflection and container
     * 
     * @param callable|array $callback
     * @param Request $request
     * @return array
     * @throws Exception
     */
    protected function resolveMethodDependencies(callable|array $callback, Request $request): array
    {
        $reflector = is_array($callback)
            ? new \ReflectionMethod($callback[0], $callback[1])
            : new \ReflectionFunction($callback);

        $parameters = [];

        foreach ($reflector->getParameters() as $parameter) {
            $type = $parameter->getType();

            // If no type hint, check route parameters
            if (!$type || $type->isBuiltin()) {
                // Try to get from route parameters
                $paramName = $parameter->getName();
                if ($request->has($paramName)) {
                    $parameters[] = $request->input($paramName);
                } elseif ($parameter->isDefaultValueAvailable()) {
                    $parameters[] = $parameter->getDefaultValue();
                } else {
                    throw new Exception("Cannot resolve parameter: {$paramName}");
                }
                continue;
            }

            // Resolve from container (auto-injection)
            $parameters[] = $this->container->make($type->getName());
        }

        return $parameters;
    }

    /**
     * Prepare response (convert various types to Response object)
     * 
     * @param mixed $response
     * @return Response
     */
    protected function prepareResponse(mixed $response): Response
    {
        // Already a Response object
        if ($response instanceof Response) {
            return $response;
        }

        // Array or object - convert to JSON
        if (is_array($response) || is_object($response)) {
            return Response::json($response);
        }

        // String or other - create text response
        return new Response((string) $response);
    }

    /**
     * Handle 404 Not Found
     * 
     * @param Request $request
     * @return Response
     */
    protected function handleNotFound(Request $request): Response
    {
        return Response::notFound("Route not found: {$request->method()} {$request->path()}");
    }

    /**
     * Get the currently matched route
     * 
     * @return Route|null
     */
    public function current(): ?Route
    {
        return $this->currentRoute;
    }

    /**
     * Get all registered routes
     * 
     * @return array
     */
    public function getRoutes(): array
    {
        return $this->routes;
    }

    /**
     * Check if a named route exists
     * 
     * @param string $name
     * @return bool
     */
    public function hasNamedRoute(string $name): bool
    {
        foreach ($this->routes as $route) {
            if ($route->getName() === $name) {
                return true;
            }
        }
        return false;
    }

    /**
     * Get a route by name
     * 
     * @param string $name
     * @return Route|null
     */
    public function getByName(string $name): ?Route
    {
        foreach ($this->routes as $route) {
            if ($route->getName() === $name) {
                return $route;
            }
        }
        return null;
    }

    /**
     * Generate URL for a named route
     * 
     * @param string $name
     * @param array $parameters
     * @return string
     * @throws Exception
     */
    public function url(string $name, array $parameters = []): string
    {
        $route = $this->getByName($name);

        if (!$route) {
            throw new Exception("Route [{$name}] not found");
        }

        $uri = $route->getUri();

        // Replace parameters in URI
        foreach ($parameters as $key => $value) {
            $uri = str_replace('{' . $key . '}', $value, $uri);
        }

        return '/' . trim($uri, '/');
    }

    /**
     * Get routes as array for debugging
     * 
     * @return array
     */
    public function toArray(): array
    {
        return array_map(function ($route) {
            return $route->toArray();
        }, $this->routes);
    }
}
