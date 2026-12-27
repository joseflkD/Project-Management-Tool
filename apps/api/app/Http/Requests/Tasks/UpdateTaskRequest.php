<?php

namespace App\Http\Requests\Tasks;

use App\Models\Project;

/**
 * Same rules as creating, but every field is optional (PATCH).
 */
class UpdateTaskRequest extends StoreTaskRequest
{
    protected function project(): Project
    {
        return $this->route('task')->project;
    }

    protected function currentAssignee(): ?int
    {
        return $this->route('task')->assignee_id;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = parent::rules();
        $rules['title'] = ['sometimes', ...$rules['title']];

        return $rules;
    }
}
