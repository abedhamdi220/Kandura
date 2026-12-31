<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminPermissionOrSuperAdmin
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $admin = $request->user('admin');

        abort_unless(
            $admin && ($admin->is_super_admin || $admin->can($permission)),
            403
        );

        return $next($request);
    }
}
