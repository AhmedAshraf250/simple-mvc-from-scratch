<?php

namespace Ahmed\Http;
class Response
{
    // protected $body;
    // protected $statusCode;

    public function __construct(protected string $body, protected int $statusCode = 200)
    {
        // $this->body = $body;
        // $this->statusCode = $statusCode;
    }

    public function send()
    {
        echo $this->body;
    }

}