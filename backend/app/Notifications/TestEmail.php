<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Super admin "Send a test email" (B11, DEC-105): checks the SMTP settings in .env without SSH. */
class TestEmail extends Notification
{
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Test email from the :company website', ['company' => config('company.name')]))
            ->greeting(__('It works!'))
            ->line(__('This test email was sent from :url at :time. Website emails (enquiries, applications, listings, password resets) are being delivered.', [
                'url' => config('app.url'), 'time' => now()->timezone(config('app.timezone'))->format('j M Y, H:i'),
            ]));
    }
}
