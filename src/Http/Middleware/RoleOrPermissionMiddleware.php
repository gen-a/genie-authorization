<?php

declare(strict_types=1);

namespace Genie\Authorization\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleOrPermissionMiddleware
{
    /**
     * Allow access when the user has any listed role OR any listed permission.
     * Example: role_or_permission:admin|editor,articles.publish|reports.export.
     *
     * @param Closure(Request): Response $next
     */
    public function handle(
        Request $request,
        Closure $next,
        string $roles,
        string $permissions
    ): Response {
        $user = $request->user();

        abort_unless($user !== null, 401);
        abort_unless(
            method_exists($user, 'hasRole') && method_exists($user, 'hasPermission'),
            403
        );

        foreach ($this->parse($roles) as $role) {
            if ((bool) call_user_func([$user, 'hasRole'], $role)) {
                return $next($request);
            }
        }

        foreach ($this->parse($permissions) as $permission) {
            if ((bool) call_user_func([$user, 'hasPermission'], $permission)) {
                return $next($request);
            }
        }

        abort(403);
    }

    /** @return array<int, string> */
    private function parse(string $values): array
    {
        return array_values(array_filter(array_map('trim', explode('|', $values))));
    }
}
