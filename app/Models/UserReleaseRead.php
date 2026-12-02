<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserReleaseRead extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'system_release_id',
        'read_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<SystemRelease, $this> */
    public function systemRelease(): BelongsTo
    {
        return $this->belongsTo(SystemRelease::class);
    }
}
