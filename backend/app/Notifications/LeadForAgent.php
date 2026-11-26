<?php

namespace App\Notifications;

use App\Models\Enquiry;
use App\Notifications\Concerns\RetriesEmail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Copy of a lead for the agent (B11). Never contains the visitor's phone or email (DEC-104):
 * the office follows up with them.
 */
class LeadForAgent extends Notification implements ShouldQueue
{
    use RetriesEmail;

    public function __construct(public Enquiry $enquiry, public bool $assigned = false) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $e = $this->enquiry;
        $about = $e->property ? $e->property->reference.' · '.$e->property->title() : $e->type_label;

        return (new MailMessage)
            ->subject($this->assigned ? __('A lead was assigned to you: :about', ['about' => $about]) : __('New enquiry on your listing :ref', ['ref' => $e->property?->reference]))
            ->greeting(__('Hello :name,', ['name' => $notifiable->name]))
            ->line($this->assigned ? __('The office has assigned this lead to you.') : __('A visitor has sent an enquiry about your listing.'))
            ->line('**'.__('From').':** '.$e->name)
            ->line('**'.__('About').':** '.$about)
            ->line('**'.__('Message').':**')
            ->line($e->message)
            ->action(__('Open in My leads'), route('agent.enquiries.show', $e))
            ->line(__("The visitor's phone and email are kept by the office. Add a note on the lead if you need them to follow up."));
    }
}
