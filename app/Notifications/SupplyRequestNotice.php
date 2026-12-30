<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SupplyRequestNotice extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        private readonly array $details,
        private readonly string $recipientEmail,
        private readonly ?int $recipientBranchId,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toArray(object $notifiable): array
    {
        return $this->details;
    }

    public function shouldSend(User $notifiable, string $channel): bool
    {
        if (! $notifiable->active || $notifiable->email !== $this->recipientEmail) {
            return false;
        }

        return $this->recipientBranchId === null ? $notifiable->isStaff() : (
            $notifiable->role === 'BRANCH_USER' &&
            (int) $notifiable->branch_id === $this->recipientBranchId &&
            $notifiable->branch?->is_active
        );
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->details['title'].' — '.$this->details['reference'])
            ->view('emails.supply-request', [
                'details' => $this->details,
                'link' => url($this->details['link']),
            ]);
    }
}
