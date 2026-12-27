<?php

namespace LaravelAccess\Exceptions;

use RuntimeException;

class AccessException extends RuntimeException
{
    public static function message(string $message): self
    {
        return new self($message);
    }
}
