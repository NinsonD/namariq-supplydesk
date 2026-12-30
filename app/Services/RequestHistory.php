<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\MaterialRequest;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\SupplyRequestNotice;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Throwable;

class RequestHistory
{
    public function nextReference(string $prefix): string
    {
        $name = $prefix.'-'.now('Asia/Dubai')->year;
        DB::table('reference_sequences')->insertOrIgnore(['name' => $name, 'value' => 0]);
        DB::table('reference_sequences')->where('name', $name)->increment('value');
        $number = DB::table('reference_sequences')->where('name', $name)->value('value');

        return sprintf('%s-%05d', $name, $number);
    }

    public function record(MaterialRequest $request, User $actor, string $status, string $action, ?string $remarks = null): void
    {
        $previous = $request->status;
        $request->status = $status;
        if ($status === 'COMPLETED') {
            $request->completed_at = now();
        }
        $request->save();
        $request->logs()->create([
            'user_id' => $actor->id,
            'action' => $action,
            'previous_status' => $action === 'draft_created' ? null : $previous,
            'new_status' => $status,
            'remarks' => $remarks,
        ]);
        AuditLog::record('request.'.$action, $request, ['status' => $previous], [
            'status' => $status,
            'reference' => $request->reference,
            'remarks' => $remarks,
        ]);
    }

    public function notify(MaterialRequest $request, string $title, string $message, bool $staff): void
    {
        $details = [
            'title' => $title,
            'message' => $message,
            'link' => ($staff ? '/admin' : '').'/requests/'.$request->id,
            'status' => $request->status,
            'reference' => $request->reference,
            'branch' => $request->branch_snapshot['name'] ?? $request->branch->name,
        ];

        DB::afterCommit(function () use ($request, $staff, $details): void {
            try {
                $recipients = User::query()->where('active', true);
                if ($staff) {
                    $recipients->whereIn('role', ['HR_ADMIN', 'SUPER_ADMIN']);
                    $configured = Setting::getValue('notification_recipient_ids', []);
                    if (is_array($configured) && $configured !== []) {
                        $selected = (clone $recipients)->whereIn('id', $configured);
                        if ($selected->exists()) {
                            $recipients = $selected;
                        }
                    }
                } else {
                    $recipients->where('role', 'BRANCH_USER')->where('branch_id', $request->branch_id);
                }

                foreach ($recipients->pluck('id') as $userId) {
                    try {
                        DB::transaction(function () use ($request, $staff, $details, $userId): void {
                            $user = User::query()->lockForUpdate()->find($userId);
                            if ($user === null) {
                                return;
                            }
                            $notice = new SupplyRequestNotice($details, $user->email, $staff ? null : (int) $request->branch_id);
                            if ($notice->shouldSend($user, 'database')) {
                                Notification::sendNow($user, $notice, ['database']);
                                $user->notify($notice->afterCommit());
                            }
                        }, 5);
                    } catch (Throwable $exception) {
                        report($exception);
                    }
                }
            } catch (Throwable $exception) {
                report($exception);
            }
        });
    }
}
