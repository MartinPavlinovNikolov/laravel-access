<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tables = config('access.tables');

        Schema::create($tables['permissions'], function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create($tables['actions'], function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create($tables['permission_action'], function (Blueprint $table) use ($tables) {
            $table->id();
            $table->foreignId('permission_id')->constrained($tables['permissions'])->cascadeOnDelete();
            $table->foreignId('action_id')->constrained($tables['actions'])->cascadeOnDelete();
            $table->unique(['permission_id', 'action_id']);
        });

        Schema::create($tables['roles'], function (Blueprint $table) {
            $table->id();
            $table->string('slug');
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedBigInteger('team_id')->nullable()->index();
            $table->string('team_key')->default('');
            $table->boolean('is_super_admin')->default(false);
            $table->boolean('is_system')->default(false);
            $table->timestamps();
            $table->unique(['slug', 'team_key']);
        });

        Schema::create($tables['role_grants'], function (Blueprint $table) use ($tables) {
            $table->id();
            $table->foreignId('role_id')->constrained($tables['roles'])->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained($tables['permissions'])->cascadeOnDelete();
            $table->foreignId('action_id')->constrained($tables['actions'])->cascadeOnDelete();
            $table->unique(['role_id', 'permission_id', 'action_id']);
        });

        Schema::create($tables['user_roles'], function (Blueprint $table) use ($tables) {
            $table->id();
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->foreignId('role_id')->constrained($tables['roles'])->cascadeOnDelete();
            $table->unsignedBigInteger('team_id')->nullable()->index();
            $table->string('team_key')->default('');
            $table->timestamps();
            $table->unique(['model_type', 'model_id', 'role_id', 'team_key'], 'access_user_roles_unique');
            $table->index(['model_type', 'model_id']);
        });

        $now = now();
        $managePermission = config('access.manage.permission', 'access');
        $manageAction = config('access.manage.action', 'manage');
        $superAdminRole = config('access.super_admin_role', 'super-admin');

        $permissionId = DB::table($tables['permissions'])->insertGetId([
            'slug' => $managePermission,
            'name' => 'Access',
            'description' => 'Manage roles, permissions, and actions.',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $actionId = DB::table($tables['actions'])->insertGetId([
            'slug' => $manageAction,
            'name' => 'Manage',
            'description' => 'Create and assign access catalog entries.',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table($tables['permission_action'])->insert([
            'permission_id' => $permissionId,
            'action_id' => $actionId,
        ]);

        DB::table($tables['roles'])->insert([
            'slug' => $superAdminRole,
            'name' => 'Super Admin',
            'description' => 'Bypasses every access check.',
            'team_id' => null,
            'team_key' => '',
            'is_super_admin' => true,
            'is_system' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        $tables = config('access.tables');

        Schema::dropIfExists($tables['user_roles']);
        Schema::dropIfExists($tables['role_grants']);
        Schema::dropIfExists($tables['roles']);
        Schema::dropIfExists($tables['permission_action']);
        Schema::dropIfExists($tables['actions']);
        Schema::dropIfExists($tables['permissions']);
    }
};
