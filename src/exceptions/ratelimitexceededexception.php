<?php

namespace angelopol\quotes\Exceptions;

use RuntimeException;

class ratelimitexceededexception extends RuntimeException
{
    protected int $wait;

    public function __construct(int $w, string $msg = 'rate limit exceeded')
    {
        $this->wait = $w;
        parent::__construct($msg, 429);
    }

    public function wait()
    {
        return $this->wait;
    }
}