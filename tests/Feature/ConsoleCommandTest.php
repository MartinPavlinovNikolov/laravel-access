<?php

namespace LaravelAccess\Tests\Feature;

use LaravelAccess\Models\Action;
use LaravelAccess\Models\Permission;
use LaravelAccess\Tests\TestCase;

class ConsoleCommandTest extends TestCase
{
    public function test_assign_super_admin_by_email(): void
    {
        $user = $this->createUser(['email' => 'boss@example.com']);

        $this->artisan('access:assign-super-admin', ['user' => 'boss@example.com'])
            ->expectsOutputToContain('Assigned super-admin to boss@example.com.')
            ->assertSuccessful();

        $this->assertTrue($user->fresh()->isSuperAdmin());
        $this->assertTrue($user->fresh()->hasRole('super-admin'));
    }

    public function test_assign_super_admin_fails_for_a_missing_user(): void
    {
        $this->artisan('access:assign-super-admin', ['user' => 'missing@example.com'])
            ->expectsOutputToContain('User not found.')
            ->assertFailed();
    }

    public function test_doctor_reports_unused_catalog_entries(): void
    {
        Permission::query()->create([
            'slug' => 'orphan-permission',
            'name' => 'Orphan Permission',
        ]);
        Action::query()->create([
            'slug' => 'orphan-action',
            'name' => 'Orphan Action',
        ]);
        $this->createRole('unused-role');

        $this->artisan('access:doctor')
            ->expectsOutputToContain('orphan-permission')
            ->expectsOutputToContain('orphan-action')
            ->expectsOutputToContain('unused-role')
            ->assertSuccessful();
    }
}
