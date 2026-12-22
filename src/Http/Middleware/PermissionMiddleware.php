<?php

declare(strict_types=1);

namespace Genie\Authorization\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PermissionMiddleware
{
    /**
     * Allow access when the authenticated user has at least one listed permission.
     * Multiple permissions are separated by a pipe: permission:articles.read|articles.edit.
     *
     * @param Closure(Request): Response $next
     */
    public function handle(Request $request, Closure $next, string $permissions): Response
    {
        $user = $request->user();

        abort_unless($user !== null, 401);
        abort_unless(method_exists($user, 'hasPermission'), 403);

        $slugs = $this->parse($permissions);
        foreach ($slugs as $slug) {
            if ((bool) call_user_func([$user, 'hasPermission'], $slug)) {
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
