<?php

namespace App\Controllers;

use Ahmed\Http\Response;
class HomeController
{
    public function index()
    {
        return new Response('Welcome to Home Page');
    }

    public function hello()
    {
        return new Response('Hello World !');
    }
}