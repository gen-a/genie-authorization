<?php

declare(strict_types=1);

namespace Genie\Authorization\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Allow access when the authenticated user has at least one listed role.
     * Multiple roles are separated by a pipe: role:editor|admin.
     *
     * @param Closure(Request): Response $next
     */
    public function handle(Request $request, Closure $next, string $roles): Response
    {
        $user = $request->user();

        abort_unless($user !== null, 401);
        abort_unless(method_exists($user, 'hasRole'), 403);

        $slugs = $this->parse($roles);
        abort_unless($slugs !== [] && (bool) call_user_func([$user, 'hasRole'], ...$slugs), 403);

        return $next($request);
    }

    /** @return array<int, string> */
    private function parse(string $values): array
    {
        return array_values(array_filter(array_map('trim', explode('|', $values))));
    }
}
