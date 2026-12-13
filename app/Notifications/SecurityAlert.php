<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Enums\SecurityEvent;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells the owner of an account that something changed in it. It says only
 * what happened, never which device or token, whose names the client chose.
 * Encrypted on the queue, since it may carry the address it goes to. Sent
 * only to a verified address.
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
     * Determine if the alert is sent: only to an address its owner proved is
     * theirs, or anyone could register someone else's address and flood that
     * inbox with alerts by signing in again and again.
     */
    public function shouldSend(object $notifiable): bool
    {
        return $notifiable instanceof MustVerifyEmail && $notifiable->hasVerifiedEmail();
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
            ->line(__($this->event->advice()));
    }
}
