<?php

namespace LaravelAccess\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LaravelAccess\Support\TeamKey;

class Role extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'team_id' => 'integer',
            'is_super_admin' => 'boolean',
            'is_system' => 'boolean',
        ];
    }

    public function getTable(): string
    {
        return config('access.tables.roles', 'access_roles');
    }

    protected static function booted(): void
    {
        static::saving(function (Role $role): void {
            $role->team_key = TeamKey::from($role->team_id);
        });
    }

    public function grants(): HasMany
    {
        return $this->hasMany(RoleGrant::class, 'role_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(UserRole::class, 'role_id');
    }

    public static function findBySlug(string $slug, int|string|null $teamId = null): ?self
    {
        return static::query()
            ->where('slug', $slug)
            ->where('team_key', TeamKey::from($teamId))
            ->first();
    }
}
