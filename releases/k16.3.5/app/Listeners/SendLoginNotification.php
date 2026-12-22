<?php

namespace App\Listeners;

use App\Mail\LoginNotificationMailer;
use App\Support\KaikonLoginTrace;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Log;

class SendLoginNotification
{
    public function handle(Login $event): void
    {
        $authenticatedEmail = $event->user?->email;
        $adminEmail = config('kaikon.Email');
        $recipients = array_values(array_unique(array_filter([
            is_string($adminEmail) ? $adminEmail : null,
            is_string($authenticatedEmail) ? $authenticatedEmail : null,
        ], fn ($value) => is_string($value) && $value !== '')));

        if ($recipients === []) {
            $skipCtx = ['kaikon.Email' => $adminEmail, 'login_email' => $authenticatedEmail];
            KaikonLoginTrace::append('login.notification.skip_no_recipients', $skipCtx);
            Log::warning('[kaikondb] login notification skipped: no recipients', $skipCtx);

            return;
        }

        LoginNotificationMailer::sendTo($recipients);
    }
}
