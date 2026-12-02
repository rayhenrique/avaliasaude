<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\User;
use App\Rules\MaxBytes;
use Illuminate\Foundation\Http\FormRequest;

class UserPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var User $user */
        $user = $this->route('user');

        return $this->user()->can('resetPassword', $user);
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'password' => ['required', 'string', 'min:8', 'not_regex:/\x00/', new MaxBytes(72), 'confirmed'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'password.required' => 'Informe a nova senha.',
            'password.min' => 'Use uma senha com pelo menos oito caracteres.',
            'password.confirmed' => 'As senhas precisam ser iguais.',
        ];
    }
}
