<?php

/**
 * Router Script for PHP Built-in Server
 * 
 * This ensures all requests are routed through index.php
 * while allowing static files to be served directly.
 * 
 * Usage: php -S localhost:8000 router.php
 */

$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

// Serve static files directly
if ($uri !== '/' && file_exists(__DIR__ . '/public' . $uri)) {
    return false;
}

// Route everything else through index.php
require_once __DIR__ . '/public/index.php';
