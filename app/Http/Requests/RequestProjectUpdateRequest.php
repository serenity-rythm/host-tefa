<?php

namespace App\Http\Requests;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Pengajuan upload ulang kode untuk situs yang sudah aktif.
 * Hanya pemilik proyek yang boleh mengajukan, dan hasilnya selalu menunggu persetujuan admin.
 */
class RequestProjectUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Project|null $project */
        $project = $this->route('project');

        return $project !== null
            && $this->user() !== null
            && $project->user_id === $this->user()->id
            && $project->canRequestUpdate();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $maxZipKb = (int) config('hosting.max_zip_size_kb', 51200);

        return [
            'source_type' => ['required', Rule::in(['zip', 'git'])],
            'zip_file' => [
                'required_if:source_type,zip',
                'nullable',
                'file',
                'mimes:zip',
                "max:{$maxZipKb}",
            ],
            'git_url' => [
                'required_if:source_type,git',
                'nullable',
                'string',
                'max:500',
                'regex:/^(https:\/\/|git@)[a-zA-Z0-9._~:\/@-]+$/',
            ],
            'git_branch' => ['nullable', 'string', 'max:80', 'regex:/^[a-zA-Z0-9._\/-]+$/'],
            'start_command' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'zip_file.required_if' => 'Pilih file .zip terbaru yang ingin diunggah.',
            'git_url.required_if' => 'URL repository Git wajib diisi.',
            'git_url.regex' => 'Format URL Git harus diawali https:// atau git@.',
        ];
    }
}
