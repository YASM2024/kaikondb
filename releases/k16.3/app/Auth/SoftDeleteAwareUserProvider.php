<?php

namespace App\Auth;

use App\Models\User;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable;

class SoftDeleteAwareUserProvider extends EloquentUserProvider
{
    public function retrieveById($identifier)
    {
        return $this->eligible(parent::retrieveById($identifier));
    }

    public function retrieveByToken($identifier, #[\SensitiveParameter] $token)
    {
        return $this->eligible(parent::retrieveByToken($identifier, $token));
    }

    public function retrieveByCredentials(#[\SensitiveParameter] array $credentials)
    {
        $query = $this->createModel()->newQuery();

        // deleted_atがNULLのユーザーのみ対象
        $query->whereNull('deleted_at');

        foreach ($credentials as $key => $value) {
            if (!str_contains($key, 'password')) {
                $query->where($key, $value);
            }
        }

        return $this->eligible($query->first());
    }

    private function eligible(?Authenticatable $user): ?Authenticatable
    {
        if (! $user instanceof User || ! $user->canAuthenticate()) {
            return null;
        }

        return $user;
    }
}
