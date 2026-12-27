<?php

namespace LaravelAccess\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use LaravelAccess\AccessManager;
use Symfony\Component\HttpFoundation\Response;

class SetAccessTeam
{
    public function __construct(protected AccessManager $access) {}

    public function handle(Request $request, Closure $next, ?string $attribute = null): Response
    {
        if ($attribute !== null) {
            $this->access->setTeamId($request->route($attribute) ?? $request->input($attribute));
        }

        return $next($request);
    }
}
