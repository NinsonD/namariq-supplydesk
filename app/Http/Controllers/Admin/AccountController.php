<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ManageAccountRequest;
use App\Jobs\SendAccountResetLink;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AccountController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->validate(['search' => ['nullable', 'string', 'max:100']])['search'] ?? '';
        $accounts = User::query()->with('branch:id,code,name');

        if ($search !== '') {
            $accounts->where(fn ($query) => $query->whereLike('name', '%'.$search.'%')->orWhereLike('email', '%'.$search.'%'));
        }

        return Inertia::render('Admin/Master', [
            'kind' => 'users',
            'records' => $accounts->orderBy('name')->orderBy('id')->paginate(20)->withQueryString(),
            'branches' => Branch::orderBy('name')->get(['id', 'name', 'code', 'is_active']),
            'filters' => ['search' => $search],
            'roles' => ManageAccountRequest::ROLES,
            'canManage' => true,
        ]);
    }

    public function store(ManageAccountRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request) {
            $data = $request->validated();
            $account = new User;
            $account->forceFill([...$data, 'password' => Str::random(64)])->save();
            AuditLog::record('account.created', $account, after: $data);

            if ($account->active) {
                $this->queueReset($account);
            }
        });

        return back()->with('success', 'Account created. Active accounts receive an activation link.');
    }

    public function update(ManageAccountRequest $request, User $account): RedirectResponse
    {
        DB::transaction(function () use ($request, $account) {
            $administrators = User::query()->where('role', 'SUPER_ADMIN')->where('active', true)
                ->orderBy('id')->lockForUpdate()->get(['id'])->modelKeys();
            abort_unless(in_array($request->user()->id, $administrators, true), 403);

            $record = User::query()->lockForUpdate()->findOrFail($account->id);
            $data = $request->validated();
            $data['branch_id'] = $data['branch_id'] ?? null;
            $ownAccount = $record->is($request->user());

            if ($ownAccount && ($data['role'] !== 'SUPER_ADMIN' || ! $data['active'])) {
                throw ValidationException::withMessages(['active' => 'You cannot deactivate or demote your own administrator account.']);
            }

            $before = $record->only(array_keys($data));
            $original = clone $record;
            $record->forceFill($data);
            $emailChanged = $record->isDirty('email');
            $needsResetLink = $record->active && ($emailChanged || $record->isDirty('active'));

            if ($record->isDirty(['role', 'active', 'branch_id', 'email'])) {
                Password::deleteToken($original);
                $record->setRememberToken(Str::random(60));
                $sessions = DB::table('sessions')->where('user_id', $record->id);

                if ($ownAccount && ! $record->isDirty('email')) {
                    $sessions->where('id', '!=', $request->session()->getId());
                }

                $sessions->delete();
            }

            if ($record->isDirty(['role', 'branch_id', 'email'])) {
                $record->notifications()->delete();
            }

            if ($emailChanged) {
                $record->password = Str::random(64);
            }

            $record->save();
            AuditLog::record('account.updated', $record, $before, $data);

            if ($needsResetLink) {
                $this->queueReset($record);
            }
        });

        return back()->with('success', 'Account updated.');
    }

    public function reset(User $account): RedirectResponse
    {
        DB::transaction(function () use ($account) {
            $record = User::query()->lockForUpdate()->findOrFail($account->id);
            abort_unless($record->active, 409, 'Activate the account before sending a reset link.');
            $this->queueReset($record);
            AuditLog::record('account.reset_requested', $record);
        });

        return back()->with('success', 'Password reset link queued.');
    }

    private function queueReset(User $account): void
    {
        SendAccountResetLink::dispatch($account->id, Password::createToken($account))->afterCommit();
    }
}
