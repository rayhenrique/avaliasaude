<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\SystemRelease;
use App\Rules\MaxBytes;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SystemReleaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        $release = $this->route('release');

        return $release === null ? $this->user()->can('create', SystemRelease::class) : $this->user()->can('update', $release);
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $release = $this->route('release');
        $presence = $release === null ? [] : ['sometimes'];

        return [
            'version' => [...$presence, 'required', 'string', 'max:30', Rule::unique(SystemRelease::class)->ignore($release)],
            'title' => [...$presence, 'required', 'string', 'max:160'],
            'summary' => [...$presence, 'required', 'string', new MaxBytes(65_535)],
            'github_tag_url' => ['sometimes', 'nullable', 'url:https,http', 'max:255'],
            'changes' => [...$presence, 'required', 'array', 'list', 'min:1'],
            'changes.*' => ['required', 'array:type,text'],
            'changes.*.type' => ['required', Rule::in(['new', 'improved', 'fixed'])],
            'changes.*.text' => ['required', 'string'],
        ];
    }
}
