<?php

use LaravelAccess\Models\Action;
use LaravelAccess\Models\Permission;
use LaravelAccess\Models\Role;

return [

    /*
    |--------------------------------------------------------------------------
    | Teams
    |--------------------------------------------------------------------------
    |
    | When enabled, role assignments are scoped to the current team resolved
    | by the host application. When disabled, every assignment uses a null team.
    |
    */

    'teams' => true,

    /*
    |--------------------------------------------------------------------------
    | Table names
    |--------------------------------------------------------------------------
    */

    'tables' => [
        'permissions' => 'access_permissions',
        'actions' => 'access_actions',
        'permission_action' => 'access_permission_action',
        'roles' => 'access_roles',
        'role_grants' => 'access_role_grants',
        'user_roles' => 'access_user_roles',
    ],

    /*
    |--------------------------------------------------------------------------
    | Models
    |--------------------------------------------------------------------------
    */

    'models' => [
        'permission' => Permission::class,
        'action' => Action::class,
        'role' => Role::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Super admin and management ability
    |--------------------------------------------------------------------------
    */

    'super_admin_role' => 'super-admin',

    'manage' => [
        'permission' => 'access',
        'action' => 'manage',
    ],

    /*
    |--------------------------------------------------------------------------
    | Cache
    |--------------------------------------------------------------------------
    */

    'cache' => [
        'enabled' => true,
        'store' => null,
        'expiration_time' => 60 * 24,
        'key' => 'laravel-access',
    ],

    /*
    |--------------------------------------------------------------------------
    | JSON API
    |--------------------------------------------------------------------------
    */

    'api' => [
        'enabled' => true,
        'prefix' => 'api/access',
        'middleware' => ['api', 'auth'],
    ],

];
