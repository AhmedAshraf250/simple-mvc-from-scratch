<?php

namespace App\Controllers;

use Ahmed\Http\Response;
use Ahmed\Routing\Router;

class HomeController
{
    public function index(Router $router)
    {
        //($router->getRoutes());
        // dd($router->getRoutes());
        dump($router->toArray());
        return Response::json($router->toArray());
        // dd(Response::json($router->getRoutes()));
    }
    public function test()
    {
        dd(request(), route('users.show', ['id' => 42]));
    }
    public function hello()
    {
        return new Response('Hello World !');
    }
}
