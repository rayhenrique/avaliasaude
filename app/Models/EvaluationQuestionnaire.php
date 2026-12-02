<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\QuestionnaireType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EvaluationQuestionnaire extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'evaluation_template_id', 'title_snapshot', 'type', 'position', 'average_score',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => QuestionnaireType::class,
            'average_score' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Evaluation, $this> */
    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(Evaluation::class);
    }

    /** @return BelongsTo<EvaluationTemplate, $this> */
    public function evaluationTemplate(): BelongsTo
    {
        return $this->belongsTo(EvaluationTemplate::class)->withTrashed();
    }

    /** @return HasMany<EvaluationAnswer, $this> */
    public function answers(): HasMany
    {
        return $this->hasMany(EvaluationAnswer::class)->orderBy('question_order_snapshot')->orderBy('id');
    }
}
