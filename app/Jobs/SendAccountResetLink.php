<?php

namespace App\Jobs;

use App\Models\User;
use App\Notifications\AccountPasswordLink;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Password;

class SendAccountResetLink implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(private int $accountId, private string $token) {}

    public function handle(): void
    {
        $account = User::find($this->accountId);

        if ($account?->active
            && ($account->role !== 'BRANCH_USER' || $account->branch?->is_active)
            && Password::tokenExists($account, $this->token)) {
            $account->notifyNow(new AccountPasswordLink($this->token));
        }
    }
}
