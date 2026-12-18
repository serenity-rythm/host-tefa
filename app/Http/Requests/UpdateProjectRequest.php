<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasProjectValidationRules;
use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateProjectRequest extends FormRequest
{
    use HasProjectValidationRules;

    public function authorize(): bool
    {
        /** @var Project|null $project */
        $project = $this->route('project');

        return $project !== null
            && $this->user() !== null
            && $project->user_id === $this->user()->id
            && $project->isEditableByStudent();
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
        /** @var Project $project */
        $project = $this->route('project');
        $zipRequired = $this->input('source_type') === 'zip' && empty($project->zip_path);

        return $this->baseProjectRules($project->id, $zipRequired);
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        /** @var Project $project */
        $project = $this->route('project');

        return [
            ...$this->stackValidationCallbacks($project),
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
