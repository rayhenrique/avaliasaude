<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\QuestionnaireType;
use Database\Factories\EvaluationTemplateFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class EvaluationTemplate extends Model
{
    /** @use HasFactory<EvaluationTemplateFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'title',
        'job_title_id',
        'department_id',
        'is_active',
        'created_by',
    ];

    protected $hidden = ['active_job_scope', 'active_department_scope'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function questionnaireType(): QuestionnaireType
    {
        return $this->job_title_id === null && $this->department_id === null
            ? QuestionnaireType::Standard
            : QuestionnaireType::Complementary;
    }

    /** @return HasMany<TemplateQuestion, $this> */
    public function activeQuestions(): HasMany
    {
        return $this->questions()->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    /** @return BelongsTo<JobTitle, $this> */
    public function jobTitle(): BelongsTo
    {
        return $this->belongsTo(JobTitle::class);
    }

    /** @return BelongsTo<Department, $this> */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /** @return BelongsTo<User, $this> */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return HasMany<TemplateQuestion, $this> */
    public function questions(): HasMany
    {
        return $this->hasMany(TemplateQuestion::class);
    }

    /** @return HasMany<Evaluation, $this> */
    public function evaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class);
    }
}
