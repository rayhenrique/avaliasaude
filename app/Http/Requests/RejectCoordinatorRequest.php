<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class RejectCoordinatorRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var User $coordinator */
        $coordinator = $this->route('coordinator');

        return $this->user()->can('reject', $coordinator);
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['rejection_reason' => ['nullable', 'string', 'max:255']];
    }
}
