<?php

namespace LaravelAccess\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use LaravelAccess\AccessManager;
use Symfony\Component\HttpFoundation\Response;

class CheckAccess
{
    public function __construct(protected AccessManager $access) {}

    public function handle(Request $request, Closure $next, string $ability): Response
    {
        $user = $request->user();

        if (! $user || ! str_contains($ability, '.')) {
            abort(403);
        }

        [$permission, $action] = explode('.', $ability, 2);

        if (! $this->access->check($user, $permission, $action)) {
            abort(403);
        }

        return $next($request);
    }
}
