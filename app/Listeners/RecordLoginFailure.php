<?php

namespace App\Listeners;

use App\Models\User;
use Illuminate\Auth\Events\Failed;

class RecordLoginFailure
{
    public function handle(Failed $event): void
    {
        $user = $event->user;
        if (! $user instanceof User || ! $user->isActiveAccount()) {
            return;
        }

        User::query()
            ->whereKey($user->id)
            ->where('is_active', 1)
            ->where('login_failed', '<', User::LOGIN_FAILED_LIMIT)
            ->increment('login_failed');
    }
}
