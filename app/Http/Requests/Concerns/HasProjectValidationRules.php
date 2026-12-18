<?php

namespace App\Http\Requests\Concerns;

use App\Enums\ProjectStack;
use App\Models\Plan;
use App\Models\Project;
use App\Services\Hosting\ArchiveSecurityValidator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Validator;
use Throwable;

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

    protected function prepareProjectNameForValidation(): void
    {
        if ($this->user()?->isMahasiswa()) {
            if ($this->has('project_name')) {
                $this->merge(['project_title' => $this->input('project_name')]);
            } elseif ($this->has('project_title')) {
                $this->merge(['project_name' => $this->input('project_title')]);
            }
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

        $isStudent = $this->user()?->isMahasiswa() ?? false;

        return [
            'group_name' => $isStudent ? ['required', 'string', 'max:120'] : ['exclude'],
            'team_members' => $isStudent ? ['required', 'string', 'max:500'] : ['exclude'],
            'project_title' => $isStudent ? ['required', 'string', 'max:180'] : ['exclude'],
            'project_name' => ['required', 'string', 'max:180'],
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
            'php_version' => ['nullable', Rule::in(array_keys((array) config('stacks.php_versions', [])))],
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
                'regex:/^https:\/\/[a-zA-Z0-9._~:\/@-]+$/',
            ],
            'git_branch' => ['nullable', 'string', 'max:80', 'regex:/^[a-zA-Z0-9][a-zA-Z0-9._\/-]*$/'],
            'start_command' => ['nullable', 'string', 'max:255', 'regex:/^[a-zA-Z0-9._:$=\/\s-]+$/'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    protected function stackValidationCallbacks(?Project $project = null): array
    {
        return [
            function (Validator $validator) use ($project): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                if ($project) {
                    $allowedStacks = $project->allowed_stacks
                        ?: (array) config('stacks.student_defaults.allowed_stacks', []);
                    $allowedPhpVersions = $project->allowed_php_versions
                        ?: (array) config('stacks.student_defaults.allowed_php_versions', []);
                    $allowDatabase = (bool) $project->allow_database;
                } elseif ($this->user()?->isMahasiswa() || $this->user()?->isAdmin()) {
                    $allowedStacks = (array) config('stacks.student_defaults.allowed_stacks', []);
                    $allowedPhpVersions = (array) config('stacks.student_defaults.allowed_php_versions', []);
                    $allowDatabase = (bool) config('stacks.student_defaults.allow_database', true);
                } else {
                    $plan = Plan::active()->whereKey($this->integer('plan_id'))->first();
                    $allowedStacks = $plan?->allowed_stacks ?? [];
                    $allowedPhpVersions = $plan?->allowed_php_versions ?? [];
                    $allowDatabase = (bool) ($plan?->allow_database ?? false);
                }

                $stack = (string) $this->input('stack');
                if (! in_array($stack, $allowedStacks, true)) {
                    $validator->errors()->add('stack', 'Stack ini tidak didukung oleh paket atau akun Anda.');
                }

                $stackConfig = (array) config("stacks.stacks.{$stack}", []);
                if (($stackConfig['requires_php_version'] ?? false) && blank($this->input('php_version'))) {
                    $validator->errors()->add('php_version', 'Versi PHP wajib dipilih untuk stack ini.');
                } elseif (($stackConfig['requires_php_version'] ?? false)
                    && ! in_array((string) $this->input('php_version'), $allowedPhpVersions, true)) {
                    $validator->errors()->add('php_version', 'Versi PHP ini tidak tersedia untuk paket atau akun Anda.');
                }

                if ($this->boolean('needs_database') && ! $allowDatabase) {
                    $validator->errors()->add('needs_database', 'Paket atau akun Anda tidak mengizinkan Database MySQL.');
                }
            },
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    protected function archiveValidationCallbacks(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $archiveValidator = app(ArchiveSecurityValidator::class);

                if ($this->input('source_type') === 'git' && filled($this->input('git_url'))) {
                    try {
                        $archiveValidator->validateGitUrl((string) $this->input('git_url'));
                    } catch (Throwable $e) {
                        $validator->errors()->add('git_url', $e->getMessage());
                    }
                }

                if ($this->input('source_type') === 'zip' && $this->hasFile('zip_file')) {
                    $file = $this->file('zip_file');
                    if ($file && $file->isValid()) {
                        try {
                            $archiveValidator->validateZipFile($file->getRealPath());
                        } catch (Throwable $e) {
                            $validator->errors()->add('zip_file', $e->getMessage());
                        }
                    }
                }
            },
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
            'git_url.regex' => 'Format URL Git harus menggunakan https:// yang valid.',
            'git_branch.regex' => 'Nama branch Git tidak valid.',
            'start_command.regex' => 'Start command hanya boleh berisi huruf, angka, spasi, dan karakter perintah aman (._:$=/-).',
        ];
    }
}
