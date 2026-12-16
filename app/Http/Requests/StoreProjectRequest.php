<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasProjectValidationRules;
use Illuminate\Foundation\Http\FormRequest;

class StoreProjectRequest extends FormRequest
{
    use HasProjectValidationRules;

    public const LIMIT_MESSAGE = 'Satu akun hanya dapat memiliki satu pengajuan hosting. Hubungi admin bila perlu mengganti atau menghapus pengajuan Anda.';

    public function authorize(): bool
    {
        return $this->user()?->canSubmitHosting() === true;
    }

    protected function prepareForValidation(): void
    {
        $this->prepareSubdomainForValidation();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->baseProjectRules(null, true);
    }

    /**
     * @return array<int, callable(\Illuminate\Validation\Validator): void>
     */
    public function after(): array
    {
        return [
            function (\Illuminate\Validation\Validator $validator): void {
                if ($this->user()?->hasReachedProjectLimit()) {
                    $validator->errors()->add('project_limit', self::LIMIT_MESSAGE);
                }
            },
            ...$this->archiveValidationCallbacks(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->projectMessages();
    }
}
