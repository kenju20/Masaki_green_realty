<?php

namespace App\Notifications;

use App\Models\AgentApplication;
use App\Notifications\Concerns\RetriesEmail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email to an agent applicant at each status change (B4). Sent to the address on the
 * application. Real sending starts with SMTP in B11; locally it goes to the log.
 *
 * Events: submitted, under_review, more_info_needed (with update link),
 * rejected (with reason), approved (with set-password link).
 */
class AgentApplicationUpdate extends Notification implements ShouldQueue
{
    use RetriesEmail;

    public function __construct(
        public AgentApplication $application,
        public string $event,
        public ?string $link = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $a = $this->application;
        $mail = (new MailMessage)->greeting('Hello '.$a->name.',');

        return match ($this->event) {
            'submitted' => $mail->subject('We received your agent application')
                ->line('Thank you for applying to become an agent with Masaki Green Realty. Our team will review your application and let you know the outcome by email.'),
            'under_review' => $mail->subject('Your agent application is under review')
                ->line('Our team is now reviewing your application. We will email you when there is an update.'),
            'more_info_needed' => $mail->subject('More information needed for your agent application')
                ->line('Our team needs a little more information before deciding on your application:')
                ->line($a->admin_note)
                ->action('Update my application', $this->link)
                ->line('This private link works once and expires in '.AgentApplication::UPDATE_LINK_DAYS.' days.'),
            'rejected' => $mail->subject('Your agent application')
                ->line('Thank you for your interest in working with Masaki Green Realty. After review, we are unable to approve your application.')
                ->line('Reason: '.$a->admin_note),
            'approved' => $mail->subject('Welcome to Masaki Green Realty: your agent account')
                ->line('Your application has been approved. Set your password to sign in to the agent area.')
                ->action('Set my password', $this->link)
                ->line('If the link has expired, use "Forgot your password?" on '.route('agent.login').'.'),
        };
    }
}
