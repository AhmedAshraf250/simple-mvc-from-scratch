<?php

namespace Ahmed\Http\Exceptions;

use Exception;

/**
 * Base HTTP Exception
 */
abstract class HttpException extends Exception
{
    /**
     * HTTP status code
     * @var int
     */
    protected int $statusCode;

    /**
     * Additional headers
     * @var array
     */
    protected array $headers = [];

    /**
     * Create a new HTTP exception
     * 
     * @param string $message
     * @param int $statusCode
     * @param array $headers
     */
    public function __construct(string $message = '', int $statusCode = 500, array $headers = [])
    {
        parent::__construct($message);
        $this->statusCode = $statusCode;
        $this->headers = $headers;
    }

    /**
     * Get the HTTP status code
     * 
     * @return int
     */
    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    /**
     * Get additional headers
     * 
     * @return array
     */
    public function getHeaders(): array
    {
        return $this->headers;
    }
}

/**
 * 404 Not Found Exception
 */
class NotFoundException extends HttpException
{
    public function __construct(string $message = 'Not Found', array $headers = [])
    {
        parent::__construct($message, 404, $headers);
    }
}

/**
 * 401 Unauthorized Exception
 */
class UnauthorizedException extends HttpException
{
    public function __construct(string $message = 'Unauthorized', array $headers = [])
    {
        parent::__construct($message, 401, $headers);
    }
}

/**
 * 403 Forbidden Exception
 */
class ForbiddenException extends HttpException
{
    public function __construct(string $message = 'Forbidden', array $headers = [])
    {
        parent::__construct($message, 403, $headers);
    }
}

/**
 * 422 Validation Exception
 */
class ValidationException extends HttpException
{
    /**
     * Validation errors
     * @var array
     */
    protected array $errors = [];

    public function __construct(string $message = 'Validation failed', array $errors = [], array $headers = [])
    {
        parent::__construct($message, 422, $headers);
        $this->errors = $errors;
    }

    /**
     * Get validation errors
     * 
     * @return array
     */
    public function getErrors(): array
    {
        return $this->errors;
    }
}

/**
 * 405 Method Not Allowed Exception
 */
class MethodNotAllowedException extends HttpException
{
    public function __construct(string $message = 'Method Not Allowed', array $headers = [])
    {
        parent::__construct($message, 405, $headers);
    }
}

/**
 * 500 Internal Server Error Exception
 */
class ServerErrorException extends HttpException
{
    public function __construct(string $message = 'Internal Server Error', array $headers = [])
    {
        parent::__construct($message, 500, $headers);
    }
}

/**
 * 503 Service Unavailable Exception
 */
class ServiceUnavailableException extends HttpException
{
    public function __construct(string $message = 'Service Unavailable', array $headers = [])
    {
        parent::__construct($message, 503, $headers);
    }
}
