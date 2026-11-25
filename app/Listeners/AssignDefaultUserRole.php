<?php

namespace App\Listeners;

use App\Http\Controllers\UserController;
use App\Models\User;
use Illuminate\Auth\Events\Verified;

class AssignDefaultUserRole
{
    public function handle(Verified $event): void
    {
        $user = $event->user;
        if (! $user instanceof User) {
            return;
        }

        app(UserController::class)->assignRoleIfNotExists($user, 'user');
    }
}
