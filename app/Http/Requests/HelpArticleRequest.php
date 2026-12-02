<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\HelpArticleTargetRole;
use App\Enums\UserRole;
use App\Models\HelpArticle;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class HelpArticleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $article = $this->route('article');
        if ($this->input('target_role') === HelpArticleTargetRole::Gestao->value && $this->user()->role !== UserRole::Superadmin) {
            return false;
        }

        return $article === null ? $this->user()->can('create', HelpArticle::class) : $this->user()->can('update', $article);
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $article = $this->route('article');
        $presence = $article === null ? [] : ['sometimes'];

        return [
            'title' => [...$presence, 'required', 'string', 'max:160'],
            'slug' => [...$presence, 'required', 'alpha_dash:ascii', 'max:180', Rule::unique(HelpArticle::class)->ignore($article)],
            'category' => [...$presence, 'required', 'string', 'max:80'],
            'target_role' => ['sometimes', 'required', Rule::enum(HelpArticleTargetRole::class)],
            'content' => [...$presence, 'required', 'string'],
            'sort_order' => ['sometimes', 'integer', 'between:1,65535'],
            'is_published' => ['sometimes', 'boolean'],
        ];
    }
}
