<?php

namespace App\Http\Middleware;

use App\Services\RoleSession;
use Closure;
use Illuminate\Http\Request;

class EnsureSessionUser
{
    public function handle(Request $request, Closure $next)
    {
        $profile = RoleSession::current();
        if (!$profile) {
            if ($request->session()->has('user')) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                if ($request->routeIs('notifications.*')) {
                    return response()->json(['error' => 'Unauthenticated'], 401);
                }
            }

            return redirect()->route('login');
        }

        $password = RoleSession::passwordField($request->session()->get('usertype'));
        unset($profile->{$password}, $profile->google_id);
        $request->attributes->set('role_profile', $profile);

        return $next($request);
    }
}
