<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Enums\SecurityEvent;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells the owner of an account that something changed in it. It says only
 * what happened, never which device or token, whose names the client chose.
 * Encrypted on the queue, since it may carry the address it goes to.
 */
final class SecurityAlert extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    /**
     * @param  string|null  $email  The address to send it to, when it is not the user's current one by the time it is sent.
     */
    public function __construct(public readonly SecurityEvent $event, public readonly ?string $email = null)
    {
        //
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return list<string>
     */
    public function via(): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(): MailMessage
    {
        return new MailMessage()
            ->subject(__($this->event->subject()))
            ->line(__($this->event->description()))
            ->line(__('If this was you, no further action is required.'))
            ->line(__('If it was not you, reset your password right away: it signs out every device.'));
    }
}
