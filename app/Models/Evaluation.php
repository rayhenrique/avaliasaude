<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\EvaluationClassification;
use App\Enums\UserRole;
use Database\Factories\EvaluationFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Evaluation extends Model
{
    /** @use HasFactory<EvaluationFactory> */
    use HasFactory;

    protected $fillable = [
        'evaluation_cycle_id',
        'employee_id',
        'evaluator_id',
        'department_id',
        'job_title_id',
        'evaluation_template_id',
        'average_score',
        'classification',
        'notes',
        'submitted_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'average_score' => 'decimal:2',
            'classification' => EvaluationClassification::class,
            'submitted_at' => 'datetime',
        ];
    }

    /** @param Builder<Evaluation> $query */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        if ($user->role === UserRole::Coordenador) {
            $departments = $user->coordinatorDepartmentIds();
            $query->whereIn('evaluations.department_id', $departments)
                ->whereHas('employee', fn (Builder $employee) => $employee
                    ->whereIn('employees.department_id', $departments));
        }
    }

    /** @return BelongsTo<EvaluationCycle, $this> */
    public function evaluationCycle(): BelongsTo
    {
        return $this->belongsTo(EvaluationCycle::class);
    }

    /** @return BelongsTo<Employee, $this> */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class)->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function evaluator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluator_id');
    }

    /**
     * Historical department recorded when the evaluation was submitted.
     *
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class)->withTrashed();
    }

    /**
     * Historical job title recorded when the evaluation was submitted.
     *
     * @return BelongsTo<JobTitle, $this>
     */
    public function jobTitle(): BelongsTo
    {
        return $this->belongsTo(JobTitle::class)->withTrashed();
    }

    /** @return BelongsTo<EvaluationTemplate, $this> */
    public function evaluationTemplate(): BelongsTo
    {
        return $this->belongsTo(EvaluationTemplate::class)->withTrashed();
    }

    /** @return HasMany<EvaluationAnswer, $this> */
    public function answers(): HasMany
    {
        return $this->hasMany(EvaluationAnswer::class);
    }

    /** @return HasMany<EvaluationQuestionnaire, $this> */
    public function questionnaires(): HasMany
    {
        return $this->hasMany(EvaluationQuestionnaire::class)->orderBy('position');
    }
}
