<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ApprovalStatus;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** Profile and approval fields are assigned explicitly by authorized application code. */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'approval_status' => ApprovalStatus::class,
            'approved_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function hasApprovedAccess(): bool
    {
        return $this->is_active && $this->approval_status === ApprovalStatus::Approved;
    }

    /** @return BelongsTo<Department, $this> */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /** @return BelongsToMany<Department, $this> */
    public function coordinatorDepartments(): BelongsToMany
    {
        return $this->belongsToMany(Department::class, 'coordinator_department')
            ->withPivot('assigned_by')->withTimestamps();
    }

    /** @return Builder<Department> */
    public function coordinatorDepartmentIds(): Builder
    {
        return $this->coordinatorDepartments()->getQuery()
            ->where('departments.is_active', true)
            ->select('departments.id');
    }

    /** @return BelongsTo<User, $this> */
    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /** @return HasMany<User, $this> */
    public function approvedUsers(): HasMany
    {
        return $this->hasMany(User::class, 'approved_by');
    }

    /** @return HasMany<Employee, $this> */
    public function createdEmployees(): HasMany
    {
        return $this->hasMany(Employee::class, 'created_by');
    }

    /** @return HasMany<EvaluationTemplate, $this> */
    public function createdEvaluationTemplates(): HasMany
    {
        return $this->hasMany(EvaluationTemplate::class, 'created_by');
    }

    /** @return HasMany<EvaluationCycle, $this> */
    public function createdEvaluationCycles(): HasMany
    {
        return $this->hasMany(EvaluationCycle::class, 'created_by');
    }

    /** @return HasMany<Evaluation, $this> */
    public function evaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class, 'evaluator_id');
    }

    /** @return HasMany<SystemRelease, $this> */
    public function createdSystemReleases(): HasMany
    {
        return $this->hasMany(SystemRelease::class, 'created_by');
    }

    /** @return HasMany<UserReleaseRead, $this> */
    public function releaseReads(): HasMany
    {
        return $this->hasMany(UserReleaseRead::class);
    }

    /** @return HasMany<HelpArticle, $this> */
    public function createdHelpArticles(): HasMany
    {
        return $this->hasMany(HelpArticle::class, 'created_by');
    }
}
