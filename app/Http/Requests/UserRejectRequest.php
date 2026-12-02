<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class UserRejectRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var User $user */
        $user = $this->route('user') ?? $this->route('coordinator');

        return $this->user()->can('reject', $user);
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['rejection_reason' => ['nullable', 'string', 'max:255']];
    }
}
