<?php

namespace App\Listeners;

use App\Models\User;
use Illuminate\Auth\Events\Login;

class ResetLoginFailureCount
{
    public function handle(Login $event): void
    {
        $user = $event->user;
        if (! $user instanceof User || (int) $user->login_failed <= 0) {
            return;
        }

        $user->forceFill(['login_failed' => 0])->save();
    }
}
