<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasProjectValidationRules;
use App\Models\Plan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreProjectRequest extends FormRequest
{
    use HasProjectValidationRules;

    public const LIMIT_MESSAGE = 'Kuota pengajuan hosting Anda sudah tercapai.';

    public function authorize(): bool
    {
        return $this->user()?->canSubmitHosting() === true;
    }

    protected function prepareForValidation(): void
    {
        $this->prepareSubdomainForValidation();
        $this->prepareProjectNameForValidation();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = $this->baseProjectRules(null, true);

        if ($this->user()?->isMahasiswa()) {
            $rules['plan_id'] = ['prohibited'];
            $rules['price'] = ['prohibited'];
        } elseif ($this->user()?->isUmum()) {
            $rules['plan_id'] = ['required', 'integer', 'exists:plans,id'];
            $rules['price'] = ['prohibited'];
        }

        return $rules;
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->user()?->hasReachedProjectLimit()) {
                    $limit = $this->user()->isMahasiswa()
                        ? (int) config('hosting.student_max_projects', 1)
                        : (int) config('hosting.max_requests_per_account', 1);
                    $message = $this->user()->isMahasiswa()
                        ? "Kuota mahasiswa sudah tercapai: maksimal {$limit} proyek."
                        : self::LIMIT_MESSAGE;
                    $validator->errors()->add('project_limit', $message);
                }
                if ($this->user()?->isMahasiswa() && $this->hasFile('zip_file')) {
                    $storageMb = (int) config('hosting.student_storage_mb', 500);
                    $fileMb = (int) ceil($this->file('zip_file')->getSize() / 1024 / 1024);
                    if ($fileMb > $storageMb) {
                        $validator->errors()->add(
                            'zip_file',
                            "Ukuran file melebihi kuota storage mahasiswa ({$storageMb} MB)."
                        );
                    }
                }
                if ($this->user()?->isUmum()) {
                    $planId = $this->integer('plan_id');
                    $plan = $planId ? Plan::find($planId) : null;
                    if (! $plan || ! $plan->is_active) {
                        $validator->errors()->add('plan_id', 'Pilih paket yang Tampil dan tersedia.');
                    }
                }
            },
            ...$this->stackValidationCallbacks(),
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
