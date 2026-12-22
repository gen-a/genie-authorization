# genie/authorization

Laravel authorization package providing role-based access control (RBAC) for the host application's user model.


## Laravel Gate integration

Database permissions are available as fallback Laravel Gate abilities using the
permission `slug`:

```php
$user->can('articles.publish');
Gate::forUser($user)->authorize('articles.publish');
```

The package resolves a permission slug only when Laravel's normal Gate and
Policy authorization has not already returned a decision. Explicit Gate
abilities and Policies therefore take precedence. Unknown permission slugs are
left to Laravel's normal Gate behavior.

## Middleware

The package registers three router middleware aliases automatically:

```php
Route::middleware('role:admin|editor')->group(function () {
    // User must have at least one of these roles.
});

Route::middleware('permission:articles.publish|reports.export')->group(function () {
    // User must have at least one of these permissions.
});

Route::middleware('role_or_permission:admin|editor,articles.publish|reports.export')->group(function () {
    // User must have at least one listed role OR one listed permission.
});
```

Unauthenticated requests receive HTTP 401. Authenticated users who do not meet
an authorization requirement receive HTTP 403. The middleware checks the
`hasRole()` and `hasPermission()` methods supplied by the package trait.

## Requirements

- PHP 8.3+
- Laravel 13.x

## Installation

```bash
composer require genie/authorization
php artisan vendor:publish --tag=authorization-config
php artisan migrate
```

The package service provider is registered automatically through Laravel package discovery. Its migrations are loaded automatically; publishing them is optional.

## User model integration

The package does not provide its own `User` model. Add the trait to the host application's user model:

```php
use Genie\\Authorization\\Concerns\\HasRolesAndPermissions;

class User extends Authenticatable
{
    use HasRolesAndPermissions;
}
```

Configure `authorization.user.model` with the host application's User model. This setting is used by the inverse `Role::users()` and `Permission::users()` relationships. The default user table is `users`, with an unsigned big integer `id` primary key. For UUID or ULID user keys, configure `authorization.user.key_type` before running the package migrations.

## Configuration

The published file is `config/authorization.php`.

```php
'user' => [
    'model' => App\\Models\\User::class,
    'table' => 'users',
    'primary_key' => 'id',
    'key_type' => 'bigint', // bigint, uuid, or ulid
],
```

Table names can also be customized in the `tables` section.

## Basic usage

```php
$user->assignRole('editor');
$user->givePermissionTo('reports.export');

$user->hasRole('editor');
$user->hasPermission('reports.export');

$user->removeRole('editor');
$user->revokePermissionTo('reports.export');

// Replace the complete set of assigned roles or direct permissions.
$user->syncRoles('admin', 'editor');
$user->syncPermissions('reports.export', 'articles.publish');

// Inspect direct, inherited, or combined permissions.
$user->directPermissions();
$user->permissionsViaRoles();
$user->allPermissions();

// Manage role-permission and permission-role assignments.
$role->assignPermissions('articles.publish');
$role->removePermissions('reports.export');
$role->syncPermissions('articles.publish', 'reports.export');

$permission->assignRoles('admin');
$permission->removeRoles('editor');
$permission->syncRoles('admin', 'editor');
```

Permissions granted directly to a user and permissions inherited through their roles are both included in `hasPermission()` and `allPermissions()`. Use `directPermissions()` and `permissionsViaRoles()` to inspect each source separately. `syncRoles()` and `syncPermissions()` replace the complete corresponding assignment set; calling either method without arguments clears that set. Assignment methods accept existing model instances or existing slugs and throw `InvalidArgumentException` when an unknown slug is supplied.

Roles and permissions must exist before they can be assigned. The package does not automatically create or assign a default role when a user is registered.

## Resource ownership and Laravel Policies

Ownership is resolved through an Eloquent relationship defined by the resource
model. The relationship should return one owner model, typically through
`belongsTo()` or `morphTo()`:

```php
// App\Models\Article
public function user(): BelongsTo
{
    return $this->belongsTo(User::class);
}

// App\Models\Project
public function owner(): BelongsTo
{
    return $this->belongsTo(User::class, 'owner_id');
}
```

Use the relationship name explicitly when checking ownership:

```php
$user->owns($article, 'user');
$user->owns($project, 'owner');
```

The helper compares the related owner model with the current user using
Eloquent model identity. A missing owner returns `false`. A missing method or
non-Eloquent relationship raises `InvalidArgumentException`, helping catch
incorrect relationship names during development.

The package does not register application-specific Policies automatically.
Use the helper from the host application's Policy and combine it with RBAC as
needed:

```php
public function update(User $user, Article $article): bool
{
    return $user->owns($article, 'user')
        || $user->hasPermission('articles.update');
}
```

Then use Laravel's standard authorization APIs, such as
`$user->can('update', $article)` or `Gate::authorize('update', $article)`.

## Development

```bash
composer install
composer test
composer analyse
composer format
```

The test suite uses MySQL. Configure `DB_HOST`, `DB_PORT`, `DB_DATABASE`,
`DB_USERNAME`, and `DB_PASSWORD` in the process environment before running the
tests. `phpunit.xml` contains only local test database defaults and does not
store a database password. Do not commit real credentials.

## Development status

The package includes the core RBAC layer, Laravel Gate integration, role/permission middleware, relationship-based ownership checks, authorization relationship events, an optional administration API, an optional authenticated-user rights API, and cache-backed effective permission resolution.

The test suite covers role and permission assignment, middleware access outcomes, user-rights API responses, cache isolation between users, cache invalidation after bulk synchronization and role deletion, and UUID/ULID user-key support in the user pivot migrations. Run `composer test` and `composer analyse` before releasing changes.

## License

MIT License. See [LICENSE](LICENSE).

## Optional administration API

The package includes an optional JSON API for managing roles, permissions, and
user assignments. It is disabled by default. Enable it in the host application's
`config/authorization.php`:

```php
'admin_api' => [
    'enabled' => true,
    'prefix' => 'authorization',
    'middleware' => ['api', 'auth', 'permission:authorization.manage'],
],
```

The middleware must restrict these endpoints to trusted administrators. The
recommended default requires an authenticated user with the
`authorization.manage` permission. Create and assign that permission through a
trusted deployment process before enabling the API; do not expose the endpoints
without an appropriate authorization middleware.

Endpoints (all JSON):

- `GET|POST /authorization/roles`
- `GET|PUT|PATCH|DELETE /authorization/roles/{role}`
- `PUT /authorization/roles/{role}/permissions` with `{"permissions":["slug"]}`
- `GET|POST /authorization/permissions`
- `GET|PUT|PATCH|DELETE /authorization/permissions/{permission}`
- `GET /authorization/users/{user}/access`
- `PUT /authorization/users/{user}/roles` with `{"roles":["slug"]}`
- `PUT /authorization/users/{user}/permissions` with `{"permissions":["slug"]}`

Role and permission create/update payloads accept `name` and `slug`. User
identifiers are resolved using `authorization.user.model` and
`authorization.user.primary_key`. Relationship changes use the package's
existing model methods and therefore dispatch `AuthorizationRelationChanged`
events.


## Authenticated user rights API

The optional endpoint is independent of the administration API and is disabled
by default. Enable it in `config/authorization.php`:

```php
'user_api' => [
    'enabled' => true,
    'prefix' => 'auth',
    'middleware' => ['api', 'auth'],
],
```

The endpoint is `GET /auth/user` by default. It returns the authenticated user,
assigned roles, direct permissions, and effective permissions (direct plus
role-inherited). Effective permissions are deduplicated by model key.

Both APIs serialize the host application's user model using Eloquent's normal
JSON serialization. Ensure sensitive attributes (such as password hashes,
remember tokens, API tokens, and private profile fields) are listed in the
model's `$hidden` property or otherwise excluded from serialization.


## Authorization cache

Effective user permissions returned by `allPermissions()` are cached using the
configured Laravel cache store. `hasPermission()` uses the same cached permission
set. The cache is enabled by default and can be configured in
`config/authorization.php`:

```php
'cache' => [
    'enabled' => true,
    'ttl' => 3600,
],
```

The package invalidates cached authorization data when user-role, user-permission,
or role-permission relationships change, and when a Role or Permission model is
saved or deleted. Invalidation uses a shared cache version, so it does not depend
on cache tags and also covers users affected indirectly by a role-permission change.

Changes made by writing directly to pivot tables or through query-builder updates
bypass the package relationship methods and model events. Invalidate cached data
after such out-of-band changes with:

```php
\\Genie\\Authorization\\Support\\AuthorizationCache::invalidate();
```
