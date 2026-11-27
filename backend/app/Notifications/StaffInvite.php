<?php

namespace App\Notifications;

use App\Notifications\Concerns\RetriesEmail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Invitation to a new Admin or Super admin, with a set-password link (B15, DEC-117). */
class StaffInvite extends Notification implements ShouldQueue
{
    use RetriesEmail;

    public function __construct(public string $role, public string $link) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $role = $this->role === 'super_admin' ? 'Super admin' : 'Admin';

        return (new MailMessage)->salutation(' ')
            ->subject('Your Masaki Green Realty admin account')
            ->greeting('Hello '.$notifiable->name)
            ->line("An account has been created for you in the Masaki Green Realty admin area, as {$role}.")
            ->line('Set your password to sign in. The link works for '.config('auth.passwords.users.expire').' minutes.')
            ->action('Set my password', $this->link)
            ->line('If the link has expired, use "Forgot your password?" on '.route('admin.login').'.');
    }
}
