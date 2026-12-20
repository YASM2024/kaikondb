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

    public const RANKS = ['999', '900', '010', '001'];

    public static function basic(): self
    {
        return self::firstOrCreate(['code' => '001'], ['name' => 'User']);
    }

    public static function normalizeRanks(array $codes): array
    {
        $rank = array_values(array_intersect(self::RANKS, $codes))[0] ?? '001';

        return [$rank, ...array_diff($codes, self::RANKS)];
    }
}
