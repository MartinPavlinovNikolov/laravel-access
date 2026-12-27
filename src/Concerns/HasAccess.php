<?php

namespace LaravelAccess\Concerns;

use Illuminate\Support\Collection;
use LaravelAccess\AccessManager;
use LaravelAccess\Models\Role;

trait HasAccess
{
    public function accessRoles(): Collection
    {
        return app(AccessManager::class)->rolesFor($this);
    }

    public function assignRole(Role|string $role, mixed $teamId = false): static
    {
        app(AccessManager::class)->assignRole($this, $role, $teamId);

        return $this;
    }

    public function removeRole(Role|string $role, mixed $teamId = false): static
    {
        app(AccessManager::class)->removeRole($this, $role, $teamId);

        return $this;
    }

    /**
     * @param  list<Role|string|int>  $roles
     */
    public function syncRoles(array $roles, mixed $teamId = false): static
    {
        app(AccessManager::class)->syncRoles($this, $roles, $teamId);

        return $this;
    }

    public function hasRole(Role|string $role): bool
    {
        $slug = $role instanceof Role ? $role->slug : $role;

        return $this->accessRoles()->contains(fn (Role $assigned) => $assigned->slug === $slug);
    }

    public function canPerform(string $permission, string $action): bool
    {
        return app(AccessManager::class)->check($this, $permission, $action);
    }

    public function isSuperAdmin(): bool
    {
        return app(AccessManager::class)->isSuperAdmin($this);
    }

    /**
     * @return list<string>
     */
    public function accessAbilities(): array
    {
        return app(AccessManager::class)->abilitiesFor($this);
    }
}
