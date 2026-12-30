<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Inertia\Inertia;
use Inertia\Response;

class AccountResetController extends Controller
{
    public function show(Request $request, string $token): Response
    {
        return Inertia::render('ResetPassword', [
            'token' => $token,
            'email' => is_string($request->query('email')) ? $request->query('email') : '',
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'token' => ['required', 'string', 'max:128'],
            'password' => ['required', 'confirmed', 'string', 'max:72', PasswordRule::min(12)],
        ]);
        $credentials['email'] = strtolower($credentials['email']);

        $result = DB::transaction(function () use ($credentials) {
            $account = User::query()->where('email', $credentials['email'])->lockForUpdate()->first();

            if (! $account?->active || ($account->role === 'BRANCH_USER' && ! $account->branch?->is_active)) {
                return Password::INVALID_TOKEN;
            }

            return Password::reset($credentials, function (User $user, string $password) {
                $user->forceFill(['password' => $password])->setRememberToken(Str::random(60));
                $user->save();
                DB::table('sessions')->where('user_id', $user->id)->delete();
                AuditLog::record('account.reset_completed', $user);
            });
        });

        return $result === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('success', 'Password updated. Sign in with your new password.')
            : back()->withErrors(['email' => 'This reset link is invalid or expired. Ask an administrator for a new link.']);
    }
}
