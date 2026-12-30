<?php

namespace App\Http\Middleware;

use App\Services\StaffAccess as Access;
use Closure;
use Illuminate\Http\Request;

class StaffAccess
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->is('api/*')) {
            // No admin session here: a link from the shop system, or an API token
            return Access::hasToken($request) ? $next($request) : app(AdminApiAuth::class)->handle($request, $next);
        }

        return Access::allowed($request) ? $next($request) : redirect()->route('admin.login');
    }
}
