<?php

namespace Ahmed\Http;
class Request
{

    public function post($name = null, $defualt = null)
    {
        if ($name === null) {
            return $_POST;
        }
        return $_POST[$name] ?? $defualt;

    }

    public function query($name = null, $defualt = null)
    {
        if ($name === null) {
            return $_GET;
        }
        return $_GET[$name] ?? $defualt;
    }
    public function cookie($name = null, $defualt = null)
    {
        if ($name === null) {
            return $_COOKIE;
        }
        return $_COOKIE[$name] ?? $defualt;
    }
    public function server($name = null, $defualt = null)
    {
        if ($name === null) {
            return $_SERVER;
        }
        return $_SERVER[$name] ?? $defualt;
    }

    public function all()
    {
        return array_merge($this->post(), $this->query(), $this->cookie(), $this->server());
    }

    public function getPath()
    {

        // $path = $this->server('REQUEST_URI', '/');
        // $position = strpos($path, '?');
        // if ($position === false) {
        //     return $path;
        // }
        // return substr($path, 0, $position);



        $uri = $this->server('REQUEST_URI');
        // http://localhost:8000/hello?name=ahmed


        // $path = explode('?', $uri)[0];
        // معناها خد أول عنصر من الـ array الناتجة وخزّنه في $path
        [$path] = explode('?', $uri);


        return trim($path, '/');
    }

}