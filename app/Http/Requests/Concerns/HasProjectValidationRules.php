<?php

namespace App\Http\Requests\Concerns;

use App\Enums\ProjectStack;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

trait HasProjectValidationRules
{
    protected function prepareSubdomainForValidation(): void
    {
        if ($this->has('subdomain')) {
            $this->merge([
                'subdomain' => strtolower(trim((string) $this->input('subdomain'))),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function baseProjectRules(?int $ignoreProjectId = null, bool $zipRequiredOnZipSource = true): array
    {
        $reserved = config('hosting.reserved_subdomains', []);
        $maxZipKb = (int) config('hosting.max_zip_size_kb', 51200);

        $uniqueSubdomain = Rule::unique('projects', 'subdomain')->whereNull('deleted_at');
        if ($ignoreProjectId !== null) {
            $uniqueSubdomain->ignore($ignoreProjectId);
        }

        return [
            'group_name' => ['required', 'string', 'max:120'],
            'team_members' => ['nullable', 'string', 'max:500'],
            'project_title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:2000'],
            'subdomain' => [
                'required',
                'string',
                'min:3',
                'max:40',
                'regex:/^[a-z0-9](?:[a-z0-9-]{1,38}[a-z0-9])?$/',
                Rule::notIn($reserved),
                $uniqueSubdomain,
            ],
            'stack' => ['required', new Enum(ProjectStack::class)],
            'php_version' => ['nullable', Rule::in(['81', '82', '83', '84'])],
            'needs_database' => ['nullable', 'boolean'],
            'source_type' => ['required', Rule::in(['zip', 'git'])],
            'zip_file' => [
                $zipRequiredOnZipSource ? 'required_if:source_type,zip' : 'nullable',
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
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function projectMessages(): array
    {
        return [
            'subdomain.regex' => 'Subdomain hanya boleh huruf kecil, angka, dan tanda hubung (-) di tengah (3-40 karakter).',
            'subdomain.unique' => 'Nama subdomain ini sudah digunakan atau sedang diajukan kelompok lain.',
            'subdomain.not_in' => 'Nama subdomain ini dicadangkan oleh sistem.',
            'git_url.regex' => 'Format URL Git harus diawali https:// atau git@.',
        ];
    }
}
