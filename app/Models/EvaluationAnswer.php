<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvaluationAnswer extends Model
{
    protected $fillable = [
        'evaluation_id',
        'evaluation_questionnaire_id',
        'template_question_id',
        'question_text_snapshot',
        'question_order_snapshot',
        'score',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'score' => 'integer',
            'question_order_snapshot' => 'integer',
        ];
    }

    /** @return BelongsTo<Evaluation, $this> */
    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(Evaluation::class);
    }

    /** @return BelongsTo<TemplateQuestion, $this> */
    public function templateQuestion(): BelongsTo
    {
        return $this->belongsTo(TemplateQuestion::class);
    }

    /** @return BelongsTo<EvaluationQuestionnaire, $this> */
    public function evaluationQuestionnaire(): BelongsTo
    {
        return $this->belongsTo(EvaluationQuestionnaire::class);
    }
}
