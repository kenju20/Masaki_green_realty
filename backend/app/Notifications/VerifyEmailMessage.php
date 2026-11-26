<?php

namespace App\Notifications;

use App\Notifications\Concerns\RetriesEmail;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Contracts\Queue\ShouldQueue;

/** Email verification through the queue (B12, fixes K-005). The link is made when the email is sent. */
class VerifyEmailMessage extends VerifyEmail implements ShouldQueue
{
    use RetriesEmail;
}
