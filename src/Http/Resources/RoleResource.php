<?php

namespace LaravelAccess\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RoleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->name,
            'description' => $this->description,
            'team_id' => $this->team_id,
            'is_super_admin' => $this->is_super_admin,
            'is_system' => $this->is_system,
            'grants' => $this->whenLoaded('grants', function () {
                return $this->grants->map(fn ($grant) => [
                    'permission' => $grant->permission?->slug,
                    'action' => $grant->action?->slug,
                ])->values();
            }),
        ];
    }
}
