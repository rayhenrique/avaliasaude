<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\SystemReleaseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SystemRelease extends Model
{
    /** @use HasFactory<SystemReleaseFactory> */
    use HasFactory;

    protected $fillable = [
        'version',
        'title',
        'summary',
        'changes',
        'github_tag_url',
        'is_published',
        'published_at',
        'created_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'changes' => 'array',
            'is_published' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return HasMany<UserReleaseRead, $this> */
    public function reads(): HasMany
    {
        return $this->hasMany(UserReleaseRead::class);
    }
}
