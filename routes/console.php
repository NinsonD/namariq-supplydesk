<?php

use App\Models\Branch;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

Artisan::command('supplydesk:user {email} {--name=} {--role=SUPER_ADMIN} {--branch=}', function () {
    $role = $this->option('role');
    if (! app()->environment('local', 'testing') && $role !== 'SUPER_ADMIN') {
        $this->error('Create operational accounts through the administration portal.');

        return 1;
    }

    $email = strtolower(trim($this->argument('email')));
    $name = $this->option('name') ?: $this->ask('Account name');
    $branch = $this->option('branch') ? Branch::where('code', $this->option('branch'))->first() : null;
    if (($role === 'BRANCH_USER') !== ($branch !== null)) {
        $this->error('Branch users must be assigned a valid branch code; staff cannot be assigned a branch.');

        return 1;
    }

    $password = $this->secret('Password (12 characters minimum)');
    $confirmation = $this->secret('Confirm password');
    $validator = Validator::make(compact('name', 'email', 'role', 'password') + ['password_confirmation' => $confirmation], [
        'name' => 'required|string|max:255',
        'email' => 'required|email|max:255|unique:users',
        'role' => 'required|in:SUPER_ADMIN,HR_ADMIN,BRANCH_USER',
        'password' => ['required', 'confirmed', 'max:72', Password::min(12)],
    ]);
    if ($validator->fails()) {
        $this->error($validator->errors()->first());

        return 1;
    }

    return Cache::lock('supplydesk:init-user', 15)->block(5, function () use ($name, $email, $role, $password, $branch) {
        if ((! app()->environment('local', 'testing') && User::where('role', 'SUPER_ADMIN')->exists())
            || User::where('email', $email)->exists() || ($branch && User::where('branch_id', $branch->id)->exists())) {
            $this->error('An account already exists. Use account administration.');

            return 1;
        }
        User::create(['name' => $name, 'email' => $email, 'role' => $role, 'password' => $password, 'branch_id' => $branch?->id]);
        $this->info('Account created.');

        return 0;
    });
})->purpose('Securely initialize the first super administrator or a local test account');

Schedule::command('queue:work database --stop-when-empty --max-time=45 --timeout=30 --tries=3 --backoff=60')
    ->everyMinute()
    ->withoutOverlapping(10);
