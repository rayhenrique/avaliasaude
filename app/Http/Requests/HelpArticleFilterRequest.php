<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\HelpArticleTargetRole;
use App\Models\HelpArticle;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class HelpArticleFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can($this->routeIs('manage.help-articles.index') ? 'create' : 'viewAny', HelpArticle::class);
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'category' => ['sometimes', 'string', 'max:80'],
            'search' => ['sometimes', 'string', 'max:120'],
            'target_role' => ['sometimes', Rule::enum(HelpArticleTargetRole::class)],
        ];
    }
}
