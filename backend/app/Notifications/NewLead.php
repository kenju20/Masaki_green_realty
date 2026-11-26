<?php

namespace App\Notifications;

use App\Models\Enquiry;
use App\Notifications\Concerns\RetriesEmail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** New enquiry, to the mailbox picked by the visitor or the listing (B10/B11, DEC-049, DEC-080). Reply goes to the visitor. */
class NewLead extends Notification implements ShouldQueue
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
        $about = $e->property ? $e->property->reference.' · '.$e->property->title() : $e->type_label;
        $mail = (new MailMessage)
            ->subject(__('New enquiry: :about', ['about' => $about]))
            ->greeting(__('New enquiry from :name', ['name' => $e->name]))
            ->line('**'.__('About').':** '.$about)
            ->line('**'.__('Email').':** '.($e->email ?? '—'))
            ->line('**'.__('Phone').':** '.($e->phone ?? '—'))
            ->line('**'.__('Listing agent').':** '.($e->property ? ($e->agent?->name ?? __('Company listing')) : '—'))
            ->line('**'.__('Message').':**')
            ->line($e->message)
            ->action(__('Open in Enquiries'), route('admin.enquiries.show', $e))
            ->line(__('Reply to this email to answer the visitor directly.'))
            ->salutation(' ');
        if ($e->email) {
            $mail->replyTo($e->email, $e->name);
        }

        return $mail;
    }
}
