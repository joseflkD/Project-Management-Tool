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
