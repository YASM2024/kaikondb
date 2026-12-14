<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    use HasFactory;
    public const SYSTEM_CODES = ['001', '010', '900', '999'];
    public const SYSTEM_NAMES = ['User', 'Moderator', 'Developer', 'Administrator'];

    public function isSystemRole(): bool
    {
        return in_array($this->code, self::SYSTEM_CODES, true)
            || in_array($this->name, self::SYSTEM_NAMES, true);
    }

    protected $table = 'roles';
    protected $guarded = ['id',]; 

    public function scopeAssignable(\Illuminate\Database\Eloquent\Builder $query): void
    {
        $query->where('code', '!=', '999')->where('name', '!=', 'Administrator');
    }
    
}
