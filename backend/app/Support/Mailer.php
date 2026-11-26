<?php

namespace App\Support;

use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification as Notifier;
use Throwable;

/**
 * Sends an email without breaking the visitor's or staff member's action (B11, DEC-105).
 * Emails go out straight away for now; B12 moves them to the queue when cron is available.
 * A failure (e.g. the mail server is down) is logged and the saved data stays saved.
 */
class Mailer
{
    /** @param object|string $to a user (notifiable) or an email address */
    public static function send(object|string $to, Notification $notification): bool
    {
        try {
            is_string($to)
                ? Notifier::route('mail', $to)->notify($notification)
                : $to->notify($notification);

            return true;
        } catch (Throwable $e) {
            Log::error('Email not sent: '.class_basename($notification), ['error' => $e->getMessage()]);

            return false;
        }
    }
}
