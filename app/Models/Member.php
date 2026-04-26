<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Member extends Model
{
    protected $fillable = [
        'member_id', 'name', 'phone', 'email', 'avatar_url',
        'level', 'status', 'points', 'joined_date',
    ];

    protected $casts = [
        'joined_date' => 'date',
        'points' => 'integer',
    ];

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function pointsLogs(): HasMany
    {
        return $this->hasMany(MemberPointsLog::class);
    }

    /**
     * Recalculate level based on accumulated points.
     */
    public function recalculateLevel(): void
    {
        $this->level = match(true) {
            $this->points >= 2000 => 'GOLD',
            $this->points >= 500  => 'SILVER',
            default               => 'BRONZE',
        };
        $this->save();
    }

    /**
     * Generate next member ID (e.g. MBR-0001).
     */
    public static function generateMemberId(): string
    {
        $last = static::orderBy('id', 'desc')->first();
        $nextNum = $last ? ((int) substr($last->member_id, 4)) + 1 : 1;
        return 'MBR-' . str_pad($nextNum, 4, '0', STR_PAD_LEFT);
    }
}
