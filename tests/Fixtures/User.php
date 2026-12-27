<?php

namespace LaravelAccess\Tests\Fixtures;

use Illuminate\Foundation\Auth\User as Authenticatable;
use LaravelAccess\Concerns\HasAccess;

class User extends Authenticatable
{
    use HasAccess;

    protected $guarded = [];

    protected $table = 'users';
}
