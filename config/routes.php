<?php

use App\Controllers\HomeController;


return [
    '/' => [HomeController::class, 'index'],
    '/hello' => [HomeController::class, 'hello'],

];