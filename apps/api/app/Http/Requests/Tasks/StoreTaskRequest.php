<?php

namespace App\Http\Requests\Tasks;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Enums\TaskType;
use App\Models\Label;
use App\Models\Project;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the controller checks the policy
    }

    /**
     * The project the task belongs (or will belong) to.
     */
    protected function project(): Project
    {
        return $this->route('project');
    }

    protected function prepareForValidation(): void
    {
        foreach (['title', 'description'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => trim($this->input($field)) ?: null]);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'type' => ['sometimes', Rule::enum(TaskType::class)],
            'status' => ['sometimes', Rule::enum(TaskStatus::class)],
            'priority' => ['sometimes', Rule::enum(TaskPriority::class)],
            'story_points' => ['nullable', 'integer', 'min:0', 'max:100'],
            'assignee_id' => ['nullable', 'integer', Rule::exists('project_user', 'user_id')->where(fn (Builder $q) => $q
                ->where('project_id', $this->project()->id)
                ->where(fn (Builder $q) => $this->assignable($q)))],
            'due_date' => ['nullable', 'date'],
            // The project's own labels, replacing the task's current ones
            'label_ids' => ['sometimes', 'array', 'max:'.Label::MAX_PER_TASK],
            'label_ids.*' => ['integer', 'distinct', Rule::exists('labels', 'id')->where('project_id', $this->project()->id)],
        ];
    }

    /**
     * People who can do the task: on the project, not only as a viewer, and
     * able to log in. Whoever has it already can keep it.
     */
    private function assignable(Builder $query): void
    {
        $query
            ->where(fn (Builder $q) => $q
                ->where('role', '!=', 'viewer')
                ->whereNotIn('user_id', fn (Builder $users) => $users->select('id')->from('users')->whereNotNull('deactivated_at')))
            ->orWhere('user_id', $this->currentAssignee() ?? 0);
    }

    protected function currentAssignee(): ?int
    {
        return null;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'assignee_id.exists' => 'The assignee must be a member of this project who can change its tasks.',
            'label_ids.max' => 'A task can have up to '.Label::MAX_PER_TASK.' labels.',
            'label_ids.*.exists' => 'One of the labels isn\'t in this project.',
        ];
    }
}
