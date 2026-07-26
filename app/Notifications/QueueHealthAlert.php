<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class QueueHealthAlert extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $failedCount,
        public int $threshold,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail']; // Add 'slack' if configured
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Queue Health Alert: Failed Jobs Exceeded Threshold')
            ->line("Failed jobs count: {$this->failedCount}")
            ->line("Threshold: {$this->threshold}")
            ->action('View Failed Jobs', url('/admin/ops-health'))
            ->line('Please investigate and resolve failed jobs.');
    }
}