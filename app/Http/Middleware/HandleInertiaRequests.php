<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'appName' => config('app.name'),
            'auth' => [
                'user' => function () use ($request) {
                    $user = $request->user();

                    return $user ? [
                        ...$user->only('id', 'name', 'email', 'role'),
                        'branch' => $user->branch?->only('id', 'code', 'name'),
                        'notifications_count' => $user->unreadNotifications()->count(),
                    ] : null;
                },
            ],
            'notificationPreview' => fn () => $request->user()?->notifications()->limit(5)->get() ?? [],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ];
    }
}
