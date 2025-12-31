<?php

use Ahmed\Http\Request;
use Ahmed\Http\RequestHandler;

// autoload
require __DIR__ . '/../autoload.php';

// Handle Request (RequestHandler - Kerenl)
// Input: Request, Output: Respons

$requestHandler = new RequestHandler(include __DIR__ . '/../config/routes.php');
$response = $requestHandler->handle(new Request);
$response->send();