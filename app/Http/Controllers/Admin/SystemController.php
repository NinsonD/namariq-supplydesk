<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SystemController extends Controller
{
    public function settings(): Response
    {
        return Inertia::render('Admin/SystemSettings', [
            'recipient_ids' => Setting::getValue('notification_recipient_ids', []),
            'staff' => User::query()->whereIn('role', ['HR_ADMIN', 'SUPER_ADMIN'])
                ->where('active', true)->orderBy('name')->get(['id', 'name', 'email', 'role']),
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'recipient_ids' => ['present', 'array', 'max:500'],
            'recipient_ids.*' => ['required', 'integer', 'distinct', Rule::exists('users', 'id')->where(
                fn ($query) => $query->where('active', true)->whereIn('role', ['HR_ADMIN', 'SUPER_ADMIN'])
            )],
        ]);

        DB::transaction(function () use ($validated) {
            $setting = Setting::firstOrCreate(['key' => 'notification_recipient_ids'], ['value' => []]);
            $setting = Setting::query()->lockForUpdate()->findOrFail($setting->id);
            $before = $setting->value;
            $setting->update(['value' => array_map('intval', $validated['recipient_ids'])]);
            AuditLog::record('settings.updated', $setting, ['recipient_ids' => $before], $validated);
        });

        return back()->with('success', 'Notification recipients saved.');
    }

    public function audit(Request $request): Response
    {
        $search = $request->validate(['search' => ['nullable', 'string', 'max:100']])['search'] ?? '';
        $query = AuditLog::query()->with('user:id,name');

        if ($search !== '') {
            $query->where(function ($query) use ($search) {
                $query->whereLike('action', '%'.$search.'%')
                    ->orWhereLike('entity_type', '%'.$search.'%')
                    ->orWhereHas('user', fn ($user) => $user->whereLike('name', '%'.$search.'%'));
            });
        }

        return Inertia::render('Admin/AuditLogs', [
            'records' => $query->latest('id')->paginate(25)->withQueryString(),
            'filters' => ['search' => $search],
        ]);
    }
}
