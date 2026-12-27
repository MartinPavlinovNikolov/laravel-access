<?php

namespace LaravelAccess\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Permission extends Model
{
    protected $guarded = [];

    public function getTable(): string
    {
        return config('access.tables.permissions', 'access_permissions');
    }

    public function actions(): BelongsToMany
    {
        return $this->belongsToMany(
            config('access.models.action'),
            config('access.tables.permission_action'),
            'permission_id',
            'action_id',
        );
    }

    public function grants(): HasMany
    {
        return $this->hasMany(RoleGrant::class, 'permission_id');
    }

    public static function findBySlug(string $slug): ?self
    {
        return static::query()->where('slug', $slug)->first();
    }
}
