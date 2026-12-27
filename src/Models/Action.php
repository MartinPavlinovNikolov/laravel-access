<?php

namespace LaravelAccess\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Action extends Model
{
    protected $guarded = [];

    protected $table = 'access_actions';

    public function getTable(): string
    {
        return config('access.tables.actions', 'access_actions');
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(
            config('access.models.permission'),
            config('access.tables.permission_action'),
            'action_id',
            'permission_id',
        );
    }

    public function grants(): HasMany
    {
        return $this->hasMany(RoleGrant::class, 'action_id');
    }

    public static function findBySlug(string $slug): ?self
    {
        return static::query()->where('slug', $slug)->first();
    }
}
