<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail as BaseVerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use LogicException;

/**
 * The verification email sent to the address a user asked to change to, which
 * becomes theirs only once its link is opened. Encrypted on the queue, since
 * it carries that address.
 */
final class VerifyNewEmail extends BaseVerifyEmail implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(public readonly string $email)
    {
        //
    }

    /**
     * Get the verification URL of the new address, in the same format as the current one's.
     */
    protected function verificationUrl(mixed $notifiable): string
    {
        if (! $notifiable instanceof User) {
            throw new LogicException('Only users can change their email address.');
        }

        $recipient = clone $notifiable;
        $recipient->email = $this->email;

        return parent::verificationUrl($recipient);
    }
}
