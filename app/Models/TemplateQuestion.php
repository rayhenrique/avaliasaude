<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\TemplateQuestionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TemplateQuestion extends Model
{
    /** @use HasFactory<TemplateQuestionFactory> */
    use HasFactory;

    protected $fillable = [
        'evaluation_template_id',
        'question_text',
        'helper_text',
        'sort_order',
        'is_active',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<EvaluationTemplate, $this> */
    public function evaluationTemplate(): BelongsTo
    {
        return $this->belongsTo(EvaluationTemplate::class);
    }

    /** @return HasMany<EvaluationAnswer, $this> */
    public function answers(): HasMany
    {
        return $this->hasMany(EvaluationAnswer::class);
    }
}
