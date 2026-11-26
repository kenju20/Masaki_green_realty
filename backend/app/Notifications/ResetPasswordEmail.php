<?php

namespace App\Notifications;

use App\Notifications\Concerns\RetriesEmail;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Contracts\Queue\ShouldQueue;

/** Password reset through the queue, so a mail-server problem never shows an error page (B12, fixes K-005). */
class ResetPasswordEmail extends ResetPassword implements ShouldQueue
{
    use RetriesEmail;
}
