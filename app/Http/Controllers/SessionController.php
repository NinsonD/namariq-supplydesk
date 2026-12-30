<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class SessionController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate(['email' => ['required', 'email', 'max:255'], 'password' => ['required', 'string', 'max:1024']]);
        $credentials['email'] = Str::lower(trim($credentials['email']));
        $key = 'login:'.hash('sha256', $credentials['email'].'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => 'Too many sign-in attempts. Try again in '.RateLimiter::availableIn($key).' seconds.']);
        }

        if (! Auth::attemptWhen($credentials, fn (User $user) => $user->active && ($user->isStaff() || $user->branch?->is_active))) {
            RateLimiter::hit($key, 60);

            throw ValidationException::withMessages(['email' => 'The email or password is incorrect, or the account is inactive.']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        AuditLog::record('user.login', $request->user());

        return redirect()->intended($request->user()->isStaff() ? '/admin/dashboard' : '/dashboard');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }

    public function password(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', 'max:72', Password::min(12)],
        ]);
        $user = $request->user();
        DB::transaction(function () use ($request, $data, $user) {
            $locked = User::query()->lockForUpdate()->findOrFail($user->id);
            if (! Hash::check($data['current_password'], $locked->password)) {
                throw ValidationException::withMessages(['current_password' => 'The current password has changed.']);
            }

            $locked->update(['password' => $data['password'], 'remember_token' => null]);
            if (config('session.driver') === 'database') {
                DB::connection(config('session.connection'))->table(config('session.table'))
                    ->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();
            }
            AuditLog::record('user.password_changed', $locked);
        });
        $request->session()->regenerate(true);

        return back()->with('success', 'Password updated.');
    }
}
