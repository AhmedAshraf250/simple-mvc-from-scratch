<?php

namespace Ahmed\Http;

/**
 * HTTP Request Handler
 * 
 * Design Patterns Used:
 * - Value Object Pattern: Immutable representation of HTTP request
 * - Factory Pattern: Static capture() method creates instances
 * - Fluent Interface: Method chaining for better DX
 * 
 * SOLID Principles:
 * - Single Responsibility: Only handles HTTP request data
 * - Open/Closed: Extensible via inheritance
 * - Interface Segregation: Provides specific methods for different data sources
 */
class Request
{
    /**
     * Route parameters (extracted from URL patterns like /user/{id})
     * @var array
     */
    protected array $routeParameters = [];

    /**
     * Request method override (for PUT, PATCH, DELETE via POST)
     * @var string|null
     */
    protected ?string $methodOverride = null;

    /**
     * Create a new Request instance
     */
    public function __construct()
    {
        // Check for method override (Laravel-style)
        $this->detectMethodOverride();
    }

    /**
     * Create a Request instance from PHP globals
     * Factory Method Pattern
     * 
     * @return static
     */
    public static function capture(): static
    {
        return new static();
    }

    /**
     * Detect if the request method is being overridden
     * Allows POST requests to simulate PUT, PATCH, DELETE
     * 
     * @return void
     */
    protected function detectMethodOverride(): void
    {
        if ($this->isPost() && $this->has('_method')) {
            $this->methodOverride = strtoupper($this->input('_method'));
        }
    }

    /**
     * Get the request method (GET, POST, PUT, PATCH, DELETE, etc.)
     * 
     * @return string
     */
    public function method(): string
    {
        // Return override if exists
        if ($this->methodOverride) {
            return $this->methodOverride;
        }

        return strtoupper($this->server('REQUEST_METHOD', 'GET'));
    }

    /**
     * Check if the request method matches
     * 
     * @param string $method
     * @return bool
     */
    public function isMethod(string $method): bool
    {
        return $this->method() === strtoupper($method);
    }

    /**
     * Check if the request is a GET request
     * 
     * @return bool
     */
    public function isGet(): bool
    {
        return $this->isMethod('GET');
    }

    /**
     * Check if the request is a POST request
     * 
     * @return bool
     */
    public function isPost(): bool
    {
        return $this->isMethod('POST');
    }

    /**
     * Check if the request is a PUT request
     * 
     * @return bool
     */
    public function isPut(): bool
    {
        return $this->isMethod('PUT');
    }

    /**
     * Check if the request is a PATCH request
     * 
     * @return bool
     */
    public function isPatch(): bool
    {
        return $this->isMethod('PATCH');
    }

    /**
     * Check if the request is a DELETE request
     * 
     * @return bool
     */
    public function isDelete(): bool
    {
        return $this->isMethod('DELETE');
    }

    /**
     * Check if the request is an AJAX request
     * 
     * @return bool
     */
    public function isAjax(): bool
    {
        return $this->header('X-Requested-With') === 'XMLHttpRequest';
    }

    /**
     * Check if the request expects JSON response
     * 
     * @return bool
     */
    public function expectsJson(): bool
    {
        return str_contains($this->header('Accept', ''), 'application/json');
    }

    /**
     * Get all input data (POST + GET + ROUTE parameters)
     * 
     * @return array
     */
    public function all(): array
    {
        return array_merge($this->query(), $this->post(), $this->routeParameters);
    }

    /**
     * Get a specific input value from any source (POST, GET, or ROUTE)
     * 
     * @param string|null $key
     * @param mixed $default
     * @return mixed
     */
    public function input(?string $key = null, mixed $default = null): mixed
    {
        if (is_null($key)) {
            return $this->all();
        }

        // Check route parameters first
        if (isset($this->routeParameters[$key])) {
            return $this->routeParameters[$key];
        }

        // Check POST data
        if (isset($_POST[$key])) {
            return $_POST[$key];
        }

        // Check GET data
        if (isset($_GET[$key])) {
            return $_GET[$key];
        }

        return $default;
    }

    /**
     * Check if input key exists
     * 
     * @param string $key
     * @return bool
     */
    public function has(string $key): bool
    {
        return !is_null($this->input($key));
    }

    /**
     * Check if multiple input keys exist
     * 
     * @param array $keys
     * @return bool
     */
    public function hasAll(array $keys): bool
    {
        foreach ($keys as $key) {
            if (!$this->has($key)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Check if any of the given keys exist
     * 
     * @param array $keys
     * @return bool
     */
    public function hasAny(array $keys): bool
    {
        foreach ($keys as $key) {
            if ($this->has($key)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get only specific keys from input
     * 
     * @param array $keys
     * @return array
     */
    public function only(array $keys): array
    {
        $result = [];

        foreach ($keys as $key) {
            if ($this->has($key)) {
                $result[$key] = $this->input($key);
            }
        }

        return $result;
    }

    /**
     * Get all input except specific keys
     * 
     * @param array $keys
     * @return array
     */
    public function except(array $keys): array
    {
        $all = $this->all();

        foreach ($keys as $key) {
            unset($all[$key]);
        }

        return $all;
    }

    /**
     * Get POST data
     * 
     * @param string|null $key
     * @param mixed $default
     * @return mixed
     */
    public function post(?string $key = null, mixed $default = null): mixed
    {
        if (is_null($key)) {
            return $_POST;
        }

        return $_POST[$key] ?? $default;
    }

    /**
     * Get GET (query string) data
     * 
     * @param string|null $key
     * @param mixed $default
     * @return mixed
     */
    public function query(?string $key = null, mixed $default = null): mixed
    {
        if (is_null($key)) {
            return $_GET;
        }

        return $_GET[$key] ?? $default;
    }

    /**
     * Get COOKIE data
     * 
     * @param string|null $key
     * @param mixed $default
     * @return mixed
     */
    public function cookie(?string $key = null, mixed $default = null): mixed
    {
        if (is_null($key)) {
            return $_COOKIE;
        }

        return $_COOKIE[$key] ?? $default;
    }

    /**
     * Get SERVER data
     * 
     * @param string|null $key
     * @param mixed $default
     * @return mixed
     */
    public function server(?string $key = null, mixed $default = null): mixed
    {
        if (is_null($key)) {
            return $_SERVER;
        }

        return $_SERVER[$key] ?? $default;
    }

    /**
     * Get request header
     * 
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    public function header(string $key, mixed $default = null): mixed
    {
        // Convert to server format (e.g., Content-Type -> HTTP_CONTENT_TYPE)
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $key));

        return $this->server($key, $default);
    }

    /**
     * Get all headers
     * 
     * @return array
     */
    public function headers(): array
    {
        $headers = [];

        foreach ($_SERVER as $key => $value) {
            if (str_starts_with($key, 'HTTP_')) {
                $headers[substr($key, 5)] = $value;
            }
        }

        return $headers;
    }

    /**
     * Get the request path (without query string)
     * 
     * @return string
     */
    public function path(): string
    {
        $uri = $this->server('REQUEST_URI', '/');

        // Remove query string
        [$path] = explode('?', $uri);

        // Remove leading/trailing slashes
        return trim($path, '/');
    }

    /**
     * Get the full URL
     * 
     * @return string
     */
    public function url(): string
    {
        $scheme = $this->isSecure() ? 'https' : 'http';
        $host = $this->server('HTTP_HOST');
        $uri = $this->server('REQUEST_URI');

        return "{$scheme}://{$host}{$uri}";
    }

    /**
     * Check if the request is secure (HTTPS)
     * 
     * @return bool
     */
    public function isSecure(): bool
    {
        return $this->server('HTTPS') === 'on' || $this->server('SERVER_PORT') == 443;
    }

    /**
     * Get the client IP address
     * 
     * @return string|null
     */
    public function ip(): ?string
    {
        return $this->server('REMOTE_ADDR');
    }

    /**
     * Get the user agent
     * 
     * @return string|null
     */
    public function userAgent(): ?string
    {
        return $this->server('HTTP_USER_AGENT');
    }

    /**
     * Set route parameters (extracted by Router)
     * 
     * @param array $parameters
     * @return $this
     */
    public function setRouteParameters(array $parameters): static
    {
        $this->routeParameters = $parameters;

        return $this;
    }

    /**
     * Get a route parameter
     * 
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    public function route(string $key, mixed $default = null): mixed
    {
        return $this->routeParameters[$key] ?? $default;
    }

    /**
     * Get all route parameters
     * 
     * @return array
     */
    public function routeParameters(): array
    {
        return $this->routeParameters;
    }

    /**
     * Get uploaded files
     * 
     * @param string|null $key
     * @return array|null
     */
    public function file(?string $key = null): array|null
    {
        if (is_null($key)) {
            return $_FILES;
        }

        return $_FILES[$key] ?? null;
    }

    /**
     * Check if a file was uploaded
     * 
     * @param string $key
     * @return bool
     */
    public function hasFile(string $key): bool
    {
        return isset($_FILES[$key]) && $_FILES[$key]['error'] === UPLOAD_ERR_OK;
    }

    /**
     * Get the request body content (for JSON requests)
     * 
     * @return string
     */
    public function getContent(): string
    {
        return file_get_contents('php://input');
    }

    /**
     * Get JSON decoded content
     * 
     * @param bool $assoc
     * @return mixed
     */
    public function json(bool $assoc = true): mixed
    {
        $content = $this->getContent();

        return json_decode($content, $assoc);
    }
}
