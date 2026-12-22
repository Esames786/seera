<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * In-app only HR date reminder (probation end, non-renewal notice, work permit and visa
 * expiry). Published once per employee, rule and target date with a deterministic ID.
 */
class HrDateNotification extends Notification
{
    public function via(object $notifiable): array
    {
        return ['database'];
    }
}
