<?php

namespace App\Notifications;

use App\Models\NewsletterSubscriber;
use App\Notifications\Concerns\RetriesEmail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

/** "Confirm your subscription" (F24, DEC-109). The link works for 7 days. */
class NewsletterConfirm extends Notification implements ShouldQueue
{
    use RetriesEmail;

    public function __construct(public NewsletterSubscriber $subscriber) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $link = URL::temporarySignedRoute('newsletter.confirm', now()->addDays(7), ['subscriber' => $this->subscriber->id]);

        return (new MailMessage)
            ->subject(__('Please confirm your subscription'))
            ->greeting(__('One more step'))
            ->line(__('Thank you for signing up for news and property updates from :company. Please confirm that this is your email address.', ['company' => config('company.name')]))
            ->action(__('Confirm my subscription'), $link)
            ->line(__('The link works for 7 days. If you didn\'t sign up, ignore this email and you won\'t hear from us.'))
            ->line(__('You can unsubscribe at any time: :url', ['url' => $this->subscriber->unsubscribeUrl()]));
    }
}
