<?php

namespace LaravelAccess\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use LaravelAccess\AccessManager;
use LaravelAccess\Exceptions\AccessException;
use LaravelAccess\Http\Requests\StoreCatalogRequest;
use LaravelAccess\Http\Requests\UpdateCatalogRequest;
use LaravelAccess\Http\Resources\ActionResource;
use LaravelAccess\Models\Action;

class ActionController extends AccessController
{
    public function __construct(protected AccessManager $access) {}

    public function index(): AnonymousResourceCollection
    {
        return ActionResource::collection(
            $this->access->actionClass()::query()->orderBy('slug')->get()
        );
    }

    public function store(StoreCatalogRequest $request): JsonResponse
    {
        $action = $this->access->createAction($request->validated());

        return (new ActionResource($action))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Action $action): ActionResource
    {
        return new ActionResource($action);
    }

    public function update(UpdateCatalogRequest $request, Action $action): ActionResource|JsonResponse
    {
        try {
            $action = $this->access->updateAction($action, $request->validated());
        } catch (AccessException $exception) {
            return $this->error($exception);
        }

        return new ActionResource($action);
    }

    public function destroy(Action $action): JsonResponse
    {
        try {
            $this->access->deleteAction($action);
        } catch (AccessException $exception) {
            return $this->error($exception);
        }

        return response()->json(status: 204);
    }
}
