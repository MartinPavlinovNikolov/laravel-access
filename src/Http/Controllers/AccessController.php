<?php

namespace LaravelAccess\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use LaravelAccess\Exceptions\AccessException;

abstract class AccessController extends Controller
{
    protected function error(AccessException $exception, int $status = 422): JsonResponse
    {
        return response()->json([
            'message' => $exception->getMessage(),
        ], $status);
    }
}
