<?php

namespace App\Notifications;

use App\Models\PoolChangeLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Anti-hijack alert: tells the owner that a pool URL changed, and from which IP. */
class PoolChanged extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public PoolChangeLog $log) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Pool changed on miner '.$this->log->miner_name)
            ->line('The pool URL of your miner "'.$this->log->miner_name.'" was changed.')
            ->line('Old: '.$this->log->old_pool_url)
            ->line('New: '.$this->log->new_pool_url)
            ->line('From IP: '.$this->log->ip_address)
            ->line('If this was not you, change your password immediately and contact support.');
    }
}
