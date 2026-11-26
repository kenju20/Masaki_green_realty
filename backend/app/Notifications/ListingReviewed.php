<?php

namespace App\Notifications;

use App\Models\Property;
use App\Notifications\Concerns\RetriesEmail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** To the listing's agent when an admin approves it or sends it back (B11; fixes K-011). */
class ListingReviewed extends Notification implements ShouldQueue
{
    use RetriesEmail;

    public function __construct(public Property $listing, public bool $approved) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $p = $this->listing;
        $mail = (new MailMessage)->greeting(__('Hello :name,', ['name' => $notifiable->name]));

        if ($this->approved) {
            return $mail->subject(__('Your listing :ref is live', ['ref' => $p->reference]))
                ->line(__(':ref · :title has been approved and is now on the website.', ['ref' => $p->reference, 'title' => $p->title()]))
                ->action(__('View on the website'), rtrim(config('app.url'), '/').'/property/'.$p->slug);
        }

        return $mail->subject(__('Changes needed on your listing :ref', ['ref' => $p->reference]))
            ->line(__(':ref · :title was sent back with this comment:', ['ref' => $p->reference, 'title' => $p->title()]))
            ->line($p->review_comment)
            ->action(__('Edit the listing'), route('agent.listings.edit', $p))
            ->line(__('Send it for approval again when it is ready.'));
    }
}
