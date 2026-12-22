<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Host application user model
    |--------------------------------------------------------------------------
    |
    | Authorization does not provide its own User model. The host application's
    | authenticatable model uses the HasRolesAndPermissions trait.
    |
    */
    'user' => [
        'model' => null,
        'table' => 'users',
        'primary_key' => 'id',
        'key_type' => 'bigint', // bigint, uuid, or ulid
    ],

    /*
    |--------------------------------------------------------------------------
    | Database tables
    |--------------------------------------------------------------------------
    */
    'tables' => [
        'roles' => 'authorization_roles',
        'permissions' => 'authorization_permissions',
        'user_roles' => 'authorization_user_roles',
        'user_permissions' => 'authorization_user_permissions',
        'role_permissions' => 'authorization_role_permissions',
    ],

    /*
    |--------------------------------------------------------------------------
    | Optional administration API
    |--------------------------------------------------------------------------
    |
    | Disabled by default. Enable it in the host application and configure
    | middleware that restricts these endpoints to trusted administrators.
    |
    */
    'admin_api' => [
        'enabled' => false,
        'prefix' => 'authorization',
        'middleware' => ['api', 'auth', 'permission:authorization.manage'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Authenticated user rights endpoint
    |--------------------------------------------------------------------------
    |
    | Exposes the authenticated user together with assigned roles, direct
    | permissions, and effective permissions inherited through roles.
    |
    */
    'user_api' => [
        'enabled' => false,
        'prefix' => 'auth',
        'middleware' => ['api', 'auth'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Authorization cache
    |--------------------------------------------------------------------------
    */
    'cache' => [
        'enabled' => true,
        'ttl' => 3600,
    ],
];
