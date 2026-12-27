<?php

namespace LaravelAccess\Support;

class TeamKey
{
    public static function from(int|string|null $teamId): string
    {
        return $teamId === null || $teamId === '' ? '' : (string) $teamId;
    }
}
