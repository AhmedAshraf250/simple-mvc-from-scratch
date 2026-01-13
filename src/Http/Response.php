<?php

namespace Ahmed\Http;

/**
 * HTTP Response Handler
 * 
 * Design Patterns Used:
 * - Builder Pattern: Fluent interface for building responses
 * - Factory Pattern: Static methods for creating different response types
 * - Strategy Pattern: Different rendering strategies (HTML, JSON, etc.)
 * 
 * SOLID Principles:
 * - Single Responsibility: Only handles HTTP response creation and sending
 * - Open/Closed: Extensible via inheritance for custom response types
 * - Liskov Substitution: Can be extended without breaking contracts
 */
class Response
{
    /**
     * HTTP status codes
     */
    const HTTP_OK = 200;
    const HTTP_CREATED = 201;
    const HTTP_NO_CONTENT = 204;
    const HTTP_MOVED_PERMANENTLY = 301;
    const HTTP_FOUND = 302;
    const HTTP_NOT_MODIFIED = 304;
    const HTTP_BAD_REQUEST = 400;
    const HTTP_UNAUTHORIZED = 401;
    const HTTP_FORBIDDEN = 403;
    const HTTP_NOT_FOUND = 404;
    const HTTP_METHOD_NOT_ALLOWED = 405;
    const HTTP_UNPROCESSABLE_ENTITY = 422;
    const HTTP_INTERNAL_SERVER_ERROR = 500;
    const HTTP_SERVICE_UNAVAILABLE = 503;

    /**
     * HTTP status text mapping
     * @var array
     */
    protected static array $statusTexts = [
        200 => 'OK',
        201 => 'Created',
        204 => 'No Content',
        301 => 'Moved Permanently',
        302 => 'Found',
        304 => 'Not Modified',
        400 => 'Bad Request',
        401 => 'Unauthorized',
        403 => 'Forbidden',
        404 => 'Not Found',
        405 => 'Method Not Allowed',
        422 => 'Unprocessable Entity',
        500 => 'Internal Server Error',
        503 => 'Service Unavailable',
    ];

    /**
     * Response headers
     * @var array
     */
    protected array $headers = [];

    /**
     * Response cookies
     * @var array
     */
    protected array $cookies = [];

    /**
     * Has the response been sent?
     * @var bool
     */
    protected bool $sent = false;

    /**
     * Create a new Response instance
     * 
     * @param mixed $content
     * @param int $statusCode
     * @param array $headers
     */
    public function __construct(
        protected mixed $content = '',
        protected int $statusCode = self::HTTP_OK,
        array $headers = []
    ) {
        $this->setHeaders($headers);
    }

    /**
     * Factory: Create a new Response instance
     * 
     * @param mixed $content
     * @param int $statusCode
     * @param array $headers
     * @return static
     */
    public static function make(mixed $content = '', int $statusCode = 200, array $headers = []): static
    {
        return new static($content, $statusCode, $headers);
    }

    /**
     * Factory: Create a JSON response
     * 
     * @param mixed $data
     * @param int $statusCode
     * @param array $headers
     * @return static
     */
    public static function json(mixed $data, int $statusCode = 200, array $headers = []): static
    {
        $response = new static(
            json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            $statusCode,
            $headers
        );

        return $response->header('Content-Type', 'application/json');
    }

    /**
     * Factory: Create a redirect response
     * 
     * @param string $url
     * @param int $statusCode
     * @return static
     */
    public static function redirect(string $url, int $statusCode = 302): static
    {
        return (new static('', $statusCode))
            ->header('Location', $url);
    }

    /**
     * Factory: Create a 404 Not Found response
     * 
     * @param string $message
     * @return static
     */
    public static function notFound(string $message = 'Not Found'): static
    {
        return new static($message, self::HTTP_NOT_FOUND);
    }

    /**
     * Factory: Create a 403 Forbidden response
     * 
     * @param string $message
     * @return static
     */
    public static function forbidden(string $message = 'Forbidden'): static
    {
        return new static($message, self::HTTP_FORBIDDEN);
    }

    /**
     * Factory: Create a 401 Unauthorized response
     * 
     * @param string $message
     * @return static
     */
    public static function unauthorized(string $message = 'Unauthorized'): static
    {
        return new static($message, self::HTTP_UNAUTHORIZED);
    }

    /**
     * Factory: Create a 500 Internal Server Error response
     * 
     * @param string $message
     * @return static
     */
    public static function error(string $message = 'Internal Server Error'): static
    {
        return new static($message, self::HTTP_INTERNAL_SERVER_ERROR);
    }

    /**
     * Factory: Create a 204 No Content response
     * 
     * @return static
     */
    public static function noContent(): static
    {
        return new static('', self::HTTP_NO_CONTENT);
    }

    /**
     * Set the response content
     * 
     * @param mixed $content
     * @return $this
     */
    public function setContent(mixed $content): static
    {
        $this->content = $content;

        return $this;
    }

    /**
     * Get the response content
     * 
     * @return mixed
     */
    public function getContent(): mixed
    {
        return $this->content;
    }

    /**
     * Set the response status code
     * 
     * @param int $statusCode
     * @return $this
     */
    public function setStatusCode(int $statusCode): static
    {
        $this->statusCode = $statusCode;

        return $this;
    }

    /**
     * Get the response status code
     * 
     * @return int
     */
    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    /**
     * Get status text for current status code
     * 
     * @return string
     */
    public function getStatusText(): string
    {
        return static::$statusTexts[$this->statusCode] ?? 'Unknown Status';
    }

    /**
     * Set a single header
     * 
     * @param string $key
     * @param string $value
     * @return $this
     */
    public function header(string $key, string $value): static
    {
        $this->headers[$key] = $value;

        return $this;
    }

    /**
     * Set multiple headers at once
     * 
     * @param array $headers
     * @return $this
     */
    public function setHeaders(array $headers): static
    {
        foreach ($headers as $key => $value) {
            $this->header($key, $value);
        }

        return $this;
    }

    /**
     * Get a header value
     * 
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    public function getHeader(string $key, mixed $default = null): mixed
    {
        return $this->headers[$key] ?? $default;
    }

    /**
     * Get all headers
     * 
     * @return array
     */
    public function getHeaders(): array
    {
        return $this->headers;
    }

    /**
     * Check if a header exists
     * 
     * @param string $key
     * @return bool
     */
    public function hasHeader(string $key): bool
    {
        return isset($this->headers[$key]);
    }

    /**
     * Remove a header
     * 
     * @param string $key
     * @return $this
     */
    public function removeHeader(string $key): static
    {
        unset($this->headers[$key]);

        return $this;
    }

    /**
     * Set a cookie
     * 
     * @param string $name
     * @param string $value
     * @param int $expire
     * @param string $path
     * @param string $domain
     * @param bool $secure
     * @param bool $httpOnly
     * @return $this
     */
    public function cookie(
        string $name,
        string $value,
        int $expire = 0,
        string $path = '/',
        string $domain = '',
        bool $secure = false,
        bool $httpOnly = true
    ): static {
        $this->cookies[] = [
            'name' => $name,
            'value' => $value,
            'expire' => $expire,
            'path' => $path,
            'domain' => $domain,
            'secure' => $secure,
            'httpOnly' => $httpOnly,
        ];

        return $this;
    }

    /**
     * Set response to be downloadable
     * 
     * @param string $filename
     * @param string|null $contentType
     * @return $this
     */
    public function download(string $filename, ?string $contentType = null): static
    {
        $contentType = $contentType ?? 'application/octet-stream';

        return $this
            ->header('Content-Type', $contentType)
            ->header('Content-Disposition', "attachment; filename=\"{$filename}\"");
    }

    /**
     * Set cache control headers
     * 
     * @param int $maxAge in seconds
     * @return $this
     */
    public function cache(int $maxAge): static
    {
        return $this
            ->header('Cache-Control', "public, max-age={$maxAge}")
            ->header('Expires', gmdate('D, d M Y H:i:s', time() + $maxAge) . ' GMT');
    }

    /**
     * Prevent caching
     * 
     * @return $this
     */
    public function noCache(): static
    {
        return $this
            ->header('Cache-Control', 'no-cache, no-store, must-revalidate')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }

    /**
     * Check if response is successful (2xx)
     * 
     * @return bool
     */
    public function isSuccessful(): bool
    {
        return $this->statusCode >= 200 && $this->statusCode < 300;
    }

    /**
     * Check if response is a redirect (3xx)
     * 
     * @return bool
     */
    public function isRedirect(): bool
    {
        return $this->statusCode >= 300 && $this->statusCode < 400;
    }

    /**
     * Check if response is client error (4xx)
     * 
     * @return bool
     */
    public function isClientError(): bool
    {
        return $this->statusCode >= 400 && $this->statusCode < 500;
    }

    /**
     * Check if response is server error (5xx)
     * 
     * @return bool
     */
    public function isServerError(): bool
    {
        return $this->statusCode >= 500 && $this->statusCode < 600;
    }

    /**
     * Check if response is OK (200)
     * 
     * @return bool
     */
    public function isOk(): bool
    {
        return $this->statusCode === self::HTTP_OK;
    }

    /**
     * Check if response is Not Found (404)
     * 
     * @return bool
     */
    public function isNotFound(): bool
    {
        return $this->statusCode === self::HTTP_NOT_FOUND;
    }

    /**
     * Check if response is Forbidden (403)
     * 
     * @return bool
     */
    public function isForbidden(): bool
    {
        return $this->statusCode === self::HTTP_FORBIDDEN;
    }

    /**
     * Send HTTP headers
     * 
     * @return $this
     */
    protected function sendHeaders(): static
    {
        // Prevent sending headers twice
        if (headers_sent()) {
            return $this;
        }

        // Send status code
        http_response_code($this->statusCode);

        // Send custom headers
        foreach ($this->headers as $key => $value) {
            header("{$key}: {$value}");
        }

        // Send cookies
        foreach ($this->cookies as $cookie) {
            setcookie(
                $cookie['name'],
                $cookie['value'],
                $cookie['expire'],
                $cookie['path'],
                $cookie['domain'],
                $cookie['secure'],
                $cookie['httpOnly']
            );
        }

        return $this;
    }

    /**
     * Send the response content
     * 
     * @return $this
     */
    protected function sendContent(): static
    {
        echo $this->content;

        return $this;
    }

    /**
     * Send the response (headers + content)
     * 
     * @return $this
     */
    public function send(): static
    {
        // Prevent sending twice
        if ($this->sent) {
            return $this;
        }

        $this->sendHeaders();
        $this->sendContent();

        $this->sent = true;

        // Flush output buffers
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        } elseif (ob_get_level() > 0) {
            ob_end_flush();
        }

        return $this;
    }

    /**
     * Check if response has been sent
     * 
     * @return bool
     */
    public function isSent(): bool
    {
        return $this->sent;
    }

    /**
     * Convert response to string
     * 
     * @return string
     */
    public function __toString(): string
    {
        return (string) $this->content;
    }

    /**
     * Prepare response for sending
     * Sets default headers if not set
     * 
     * @return $this
     */
    public function prepare(): static
    {
        // Set default Content-Type if not set
        if (!$this->hasHeader('Content-Type')) {
            $this->header('Content-Type', 'text/html; charset=UTF-8');
        }

        // Set Content-Length if not set and content is not empty
        if (!$this->hasHeader('Content-Length') && !empty($this->content)) {
            $this->header('Content-Length', (string) strlen($this->content));
        }

        return $this;
    }
}
