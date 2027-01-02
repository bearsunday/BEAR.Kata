<?php

declare(strict_types=1);

namespace BEAR\Kata\Provide\Error;

use BEAR\Resource\ResourceObject;

final class AppErrorPage extends ResourceObject
{
    /**
     * @param array<string, mixed>  $body
     * @param array<string, string> $headers
     */
    public function __construct(int $code, array $body, array $headers = [])
    {
        $this->code = $code;
        $this->headers = ['Content-Type' => 'application/json; charset=utf-8'] + $headers;
        $this->body = ['code' => $code] + $body;
    }
}
