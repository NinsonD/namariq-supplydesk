<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class Access
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        abort_unless($user, 403);

        if (! $user->active || ($user->role === 'BRANCH_USER' && ! $user->branch?->is_active)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/login')->withErrors(['email' => 'This account is inactive. Contact the administrator.']);
        }

        abort_if($roles !== [] && ! in_array($user->role, $roles, true), 403);

        return $next($request);
    }
}
