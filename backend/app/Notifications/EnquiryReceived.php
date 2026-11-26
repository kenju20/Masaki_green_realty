<?php

namespace App\Notifications;

use App\Models\Enquiry;
use App\Notifications\Concerns\RetriesEmail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** "We've received your enquiry" to the visitor, if they gave an email (B11, DEC-105). */
class EnquiryReceived extends Notification implements ShouldQueue
{
    use RetriesEmail;

    public function __construct(public Enquiry $enquiry) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $e = $this->enquiry;
        $mail = (new MailMessage)
            ->subject(__("We've received your enquiry"))
            ->greeting(__('Hello :name,', ['name' => $e->name]))
            ->line(__('Thank you for contacting :company. Our team will get back to you soon.', ['company' => config('company.name')]));
        if ($e->property) {
            $mail->line('**'.__('Property').':** '.$e->property->title().' ('.__('Ref').' '.$e->property->reference.')');
        }

        return $mail
            ->line('**'.__('Your message').':**')
            ->line($e->message)
            ->line(__('If you need us sooner, call or WhatsApp us on :phone.', ['phone' => config('company.phone')]))
            ->line(__('You received this email because you sent an enquiry on our website. Please do not share passwords or payment details by email.'));
    }
}
