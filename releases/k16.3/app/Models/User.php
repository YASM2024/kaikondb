<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Auth\Notifications\VerifyEmail;

use App\Notifications\VerifyEmailQueued;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;
    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'is_active',
        'login_failed'
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public static function registerMember(array $attributes): self
    {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($attributes) {
            $user = self::create($attributes);
            $user->ensureMemberRole();

            return $user;
        });
    }

    public function ensureMemberRole(): void
    {
        if (! $this->roles()->whereIn('code', Role::RANKS)->exists()) {
            $this->roles()->syncWithoutDetaching([Role::basic()->getKey()]);
            $this->unsetRelation('roles');
        }
    }

    public function roles(){
        return $this->belongsToMany(\App\Models\Role::class);
    }

    public function profile(){
        return $this->hasOne(\App\Models\Profile::class);
    }

    public function user_login_logs(){
        return $this->hasMany(\App\Models\UserLoginLog::class);
    }
    
    public function last_login(){
        return $this->user_login_logs()->where('status','=','success')->latest('login_at')->value('login_at');
    }
    
    public const LOGIN_FAILED_LIMIT = 5;

    /**
     * 管理画面の「有効」と同じ条件。null や 0 は無効。
     */
    public function isActiveAccount(): bool
    {
        return (int) $this->is_active === 1;
    }

    public function isLoginLocked(): bool
    {
        return (int) $this->login_failed >= self::LOGIN_FAILED_LIMIT;
    }

    public function canAuthenticate(): bool
    {
        return $this->isActiveAccount() && ! $this->isLoginLocked();
    }

    public function isAdmin()
    {
        return $this->roles->pluck('name')->contains('Administrator');
    }

    public function isModerator()
    {
        return $this->roles->pluck('name')->contains('Moderator');
    }

    public function isDeveloper()
    {
        // Legacy initial administrators also carry a Developer row.
        return ! $this->isAdmin() && $this->roles->contains('name', 'Developer');
    }

    public function canManageContent(): bool
    {
        return $this->isAdmin() || $this->isDeveloper();
    }

    public function canModerate(): bool
    {
        return $this->canManageContent() || $this->isModerator();
    }

    public function usesTags(): bool
    {
        return $this->isModerator() && ! $this->canManageContent();
    }

    public function hasTag(?int $tag_id = null)
    {
        if ($tag_id === null) {
            return false;
        }

        return $this->usesTags() && $this->tags->pluck('id')->contains($tag_id);
    }

    /**
     * @return list<int>
     */
    public function getTagIds(): array
    {
        if ($this->relationLoaded('tags')) {
            return $this->tags->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
        }

        return $this->tags()->pluck('tags.id')->map(fn ($id) => (int) $id)->values()->all();
    }

    public function sharesTagsWithLiterature(Literature $literature): bool
    {
        if ($this->canManageContent()) {
            return true;
        }

        if (!$this->isModerator()) {
            return false;
        }

        $userTagIds = $this->getTagIds();
        if ($userTagIds === []) {
            return false;
        }

        return count(array_intersect($userTagIds, $literature->getTagIds())) > 0;
    }
    
    public function tags()
    {
        return $this->belongsToMany(\App\Models\Tag::class, 'tag_user', 'user_id', 'tag_id')
            ->withTimestamps();
    }


    public function sendEmailVerificationNotification()
    {
        if ((int) config('kaikon.FEATURES.jobs.email_queue', 0) === 1) {
            $this->notify(new VerifyEmailQueued());
            return;
        }

        $this->notify(new VerifyEmail());
    }
}
