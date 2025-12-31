<?php

namespace Ahmed\Http;

use App\Controllers\HomeController;

class RequestHandler
{


    public function __construct(protected array $routes) {}
    public function handle(Request $request): Response
    {

        // dispathch Request 
        // find the requested route and handle it (by controller or closure)
        foreach ($this->routes as $route => $handler) {
            if ($request->getPath() == trim($route, '/')) {
                $controller = new $handler[0];
                // $controller->{$handler[1]}();
                $method = $handler[1];
                return $controller->$method();
            }
        }

        // Return a default 404 response if no route matches
        return new Response('Not Found', 404);
    }
    public function route($path, $controller, $method) {}
}
