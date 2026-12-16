<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:160',
                Rule::unique(User::class)->ignore($this->user()->id),
                // Mahasiswa yang mengganti email wajib memakai email kampus.
                function (string $attribute, mixed $value, \Closure $fail) {
                    $user = $this->user();
                    if ($user->isStudent() && strtolower((string) $value) !== strtolower($user->email) && ! \App\Rules\CampusEmail::passes((string) $value)) {
                        $fail('Gunakan email kampus (@'.implode(', @', \App\Rules\CampusEmail::domains()).').');
                    }
                },
            ],
            'nim_or_nidn' => ['nullable', 'string', 'max:40'],
            'phone' => ['nullable', 'string', 'max:30'],
            'group_default' => ['nullable', 'string', 'max:120'],
        ];
    }
}
