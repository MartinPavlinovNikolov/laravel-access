<?php

namespace LaravelAccess\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use LaravelAccess\AccessManager;
use Symfony\Component\HttpFoundation\Response;

class EnsureCanManageAccess
{
    public function __construct(protected AccessManager $access) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $this->access->canManage($user)) {
            abort(403);
        }

        return $next($request);
    }
}
