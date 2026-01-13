<?php

namespace Ahmed\Routing;

use Closure;

/**
 * Route - Represents a single route definition
 * 
 * Design Patterns Used:
 * - Value Object Pattern: Immutable representation of a route
 * - Fluent Interface: Method chaining for route configuration
 * - Strategy Pattern: Different handler types (Closure, Controller)
 * 
 * SOLID Principles:
 * - Single Responsibility: Only represents and matches a single route
 * - Open/Closed: Extensible via inheritance for custom route types
 * - Liskov Substitution: Can be extended without breaking route matching
 */
class Route
{
    /**
     * Route URI pattern
     * @var string
     */
    protected string $uri;

    /**
     * HTTP methods this route responds to
     * @var array
     */
    protected array $methods;

    /**
     * Route action (Closure or Controller@method)
     * @var Closure|array|string
     */
    protected Closure|array|string $action;

    /**
     * Route name for URL generation
     * @var string|null
     */
    protected ?string $name = null;

    /**
     * Route middleware stack
     * @var array
     */
    protected array $middleware = [];

    /**
     * Extracted parameters from URI
     * @var array
     */
    protected array $parameters = [];

    /**
     * Compiled regex pattern for matching
     * @var string|null
     */
    protected ?string $compiled = null;

    /**
     * Parameter names from URI pattern
     * @var array
     */
    protected array $parameterNames = [];

    /**
     * Route prefix (for route groups)
     * @var string
     */
    protected string $prefix = '';

    /**
     * Parameter constraints (regex patterns)
     * @var array
     */
    protected array $wheres = [];

    /**
     * Create a new Route instance
     * 
     * @param array|string $methods HTTP methods
     * @param string $uri Route URI pattern
     * @param Closure|array|string $action Route handler
     */
    public function __construct(array|string $methods, string $uri, Closure|array|string $action)
    {
        $this->methods = is_array($methods) ? $methods : [$methods];
        $this->uri = $uri;
        $this->action = $action;
    }

    /**
     * Get the route URI
     * 
     * @return string
     */
    public function getUri(): string
    {
        // Build full URI with prefix
        $uri = trim($this->uri, '/');

        if (!empty($this->prefix)) {
            $uri = trim($this->prefix, '/') . '/' . $uri;
        }

        // Always start with /
        return '/' . ltrim($uri, '/');
    }

    /**
     * Get the route methods
     * 
     * @return array
     */
    public function getMethods(): array
    {
        return $this->methods;
    }

    /**
     * Get the route action
     * 
     * @return Closure|array|string
     */
    public function getAction(): Closure|array|string
    {
        return $this->action;
    }

    /**
     * Set route name
     * 
     * @param string $name
     * @return $this
     */
    public function name(string $name): static
    {
        $this->name = $name;
        return $this;
    }

    /**
     * Get route name
     * 
     * @return string|null
     */
    public function getName(): ?string
    {
        return $this->name;
    }

    /**
     * Add middleware to route
     * 
     * @param array|string $middleware
     * @return $this
     */
    public function middleware(array|string $middleware): static
    {
        $middleware = is_array($middleware) ? $middleware : func_get_args();
        $this->middleware = array_merge($this->middleware, $middleware);
        return $this;
    }

    /**
     * Get route middleware
     * 
     * @return array
     */
    public function getMiddleware(): array
    {
        return $this->middleware;
    }

    /**
     * Set route prefix
     * 
     * @param string $prefix
     * @return $this
     */
    public function setPrefix(string $prefix): static
    {
        $this->prefix = trim($prefix, '/');
        return $this;
    }

    /**
     * Add parameter constraint
     * 
     * @param string|array $name Parameter name or array of constraints
     * @param string|null $pattern Regex pattern
     * @return $this
     */
    public function where(string|array $name, ?string $pattern = null): static
    {
        if (is_array($name)) {
            foreach ($name as $key => $value) {
                $this->where($key, $value);
            }
            return $this;
        }

        $this->wheres[$name] = $pattern;
        $this->compiled = null; // Reset compiled pattern
        return $this;
    }

    /**
     * Check if route matches the given request
     * 
     * @param string $method HTTP method
     * @param string $path Request path
     * @return bool
     */
    public function matches(string $method, string $path): bool
    {
        // Check if method matches
        if (!in_array(strtoupper($method), $this->methods)) {
            return false;
        }

        // Compile the route pattern if not already done
        if ($this->compiled === null) {
            $this->compile();
        }

        // Match against compiled pattern
        return (bool) preg_match($this->compiled, '/' . trim($path, '/'), $this->parameters);
    }

    /**
     * Compile the route pattern into a regex
     * Converts /users/{id}/{name} into regex pattern
     * 
     * @return void
     */
    protected function compile(): void
    {
        $uri = $this->getUri();

        // Find all parameters in URI (e.g., {id}, {name})
        preg_match_all('/\{(\w+)\}/', $uri, $matches);
        $this->parameterNames = $matches[1];

        // Replace parameters with regex patterns
        $pattern = $uri;

        foreach ($this->parameterNames as $paramName) {
            // Use custom constraint if exists, otherwise match anything except /
            $constraint = $this->wheres[$paramName] ?? '[^/]+';

            // Replace {param} with capturing group
            $pattern = str_replace(
                '{' . $paramName . '}',
                '(' . $constraint . ')',
                $pattern
            );
        }

        // Compile to full regex with delimiters and anchors
        $this->compiled = '#^' . $pattern . '$#';
    }

    /**
     * Get matched parameters from last match
     * 
     * @return array
     */
    public function getParameters(): array
    {
        // Remove the full match (index 0)
        $parameters = array_slice($this->parameters, 1);

        // Combine parameter names with values
        return array_combine($this->parameterNames, $parameters) ?: [];
    }

    /**
     * Bind parameters to the route
     * Used after matching to store parameter values
     * 
     * @param array $parameters
     * @return $this
     */
    public function bind(array $parameters): static
    {
        $this->parameters = $parameters;
        return $this;
    }

    /**
     * Check if route has a specific HTTP method
     * 
     * @param string $method
     * @return bool
     */
    public function hasMethod(string $method): bool
    {
        return in_array(strtoupper($method), $this->methods);
    }

    /**
     * Get the controller class and method from action
     * Returns null if action is a Closure
     * 
     * @return array|null [ControllerClass, method]
     */
    public function getControllerAction(): ?array
    {
        if ($this->action instanceof Closure) {
            return null;
        }

        if (is_array($this->action)) {
            // [Controller::class, 'method']
            return $this->action;
        }

        if (is_string($this->action) && str_contains($this->action, '@')) {
            // 'Controller@method'
            return explode('@', $this->action, 2);
        }

        return null;
    }

    /**
     * Check if route action is a Closure
     * 
     * @return bool
     */
    public function isClosure(): bool
    {
        return $this->action instanceof Closure;
    }

    /**
     * Get the parameter names defined in the route
     * 
     * @return array
     */
    public function getParameterNames(): array
    {
        if (empty($this->parameterNames) && $this->compiled === null) {
            $this->compile();
        }

        return $this->parameterNames;
    }

    /**
     * Get route information for debugging
     * 
     * @return array
     */
    public function toArray(): array
    {
        return [
            'uri' => $this->getUri(),
            'methods' => $this->methods,
            'name' => $this->name,
            'action' => $this->isClosure() ? 'Closure' : $this->action,
            'middleware' => $this->middleware,
            'parameters' => $this->getParameterNames(),
        ];
    }

    /**
     * Convert route to string representation
     * 
     * @return string
     */
    public function __toString(): string
    {
        $methods = implode('|', $this->methods);
        return "[{$methods}] {$this->getUri()}";
    }
}
