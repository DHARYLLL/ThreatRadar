<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasPermission
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();

        $requiredPermissions = [];
        foreach ($permissions as $entry) {
            foreach (preg_split('/[|,]/', $entry) ?: [] as $item) {
                $trimmed = trim($item);
                if ($trimmed !== '') {
                    $requiredPermissions[] = $trimmed;
                }
            }
        }

        if (! $user || ($requiredPermissions !== [] && ! $user->hasAnyPermission($requiredPermissions))) {
            abort(403, 'You do not have permission to access this resource.');
        }

        return $next($request);
    }
}
