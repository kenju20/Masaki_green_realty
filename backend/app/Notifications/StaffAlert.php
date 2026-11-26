<?php

namespace App\Notifications;

use App\Models\AgentApplication;
use App\Models\Property;
use App\Notifications\Concerns\RetriesEmail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Alerts to admin@ for items waiting for review (B11; BACKEND_CHECKLIST §10):
 * new or updated agent applications, listings submitted or changed after publishing.
 */
class StaffAlert extends Notification implements ShouldQueue
{
    use RetriesEmail;

    public function __construct(public object $subject, public string $event) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)->salutation(' ');
        $s = $this->subject;

        if ($s instanceof AgentApplication) {
            $updated = $this->event === 'application_updated';

            return $mail->subject($updated ? __('Agent application updated: :name', ['name' => $s->name]) : __('New agent application: :name', ['name' => $s->name]))
                ->greeting($updated ? __('An applicant has updated their application') : __('New agent application'))
                ->line('**'.__('Name').':** '.$s->name)
                ->line('**'.__('Specialty').':** '.($s->specialty ?: '—'))
                ->line('**'.__('Areas').':** '.($s->areas ?: '—'))
                ->action(__('Review the application'), route('admin.agents.application', $s));
        }

        /** @var Property $s */
        $changed = $this->event === 'listing_changed';

        return $mail->subject(__($changed ? 'Live listing changed, waiting for approval: :ref' : 'Listing waiting for approval: :ref', ['ref' => $s->reference]))
            ->greeting($changed ? __('A published listing was changed') : __('A listing is waiting for approval'))
            ->line('**'.__('Listing').':** '.$s->reference.' · '.$s->title())
            ->line('**'.__('Agent').':** '.($s->agent?->name ?? '—'))
            ->line($changed ? __('It is hidden from the website until the changes are approved.') : __('It will appear on the website once approved.'))
            ->action(__('Review the listing'), route('admin.listings.edit', $s));
    }
}
