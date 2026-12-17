<?php

namespace App\Listeners;

use App\Models\User;
use Illuminate\Auth\Events\Attempting;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * 無効、または失敗回数超過のアカウントをログインさせない。
 * 試行回数のキーは Breeze の LoginRequest::throttleKey() と揃える。
 */
class RejectIneligibleLogin
{
    public function handle(Attempting $event): void
    {
        if ($event->guard !== 'web') {
            return;
        }

        $email = $event->credentials['email'] ?? null;
        if (! is_string($email) || $email === '') {
            return;
        }

        $user = User::query()->where('email', $email)->first();
        if (! $user || $user->canAuthenticate()) {
            return;
        }

        RateLimiter::hit($this->throttleKey($email));

        $password = $event->credentials['password'] ?? '';
        $message = is_string($password) && Hash::check($password, (string) $user->password)
            ? __('auth.inactive')
            : trans('auth.failed');

        throw ValidationException::withMessages([
            'email' => $message,
        ]);
    }

    private function throttleKey(string $email): string
    {
        return Str::transliterate(Str::lower($email).'|'.request()->ip());
    }
}
