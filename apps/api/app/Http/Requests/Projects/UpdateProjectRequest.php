<?php

namespace App\Http\Requests\Projects;

/**
 * Same rules as creating, but every field is optional (PATCH).
 */
class UpdateProjectRequest extends StoreProjectRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = parent::rules();
        $rules['name'] = ['sometimes', 'required', 'string', 'max:255'];
        $rules['key'] = ['sometimes', 'required', ...array_slice($rules['key'], 1)];

        return $rules;
    }
}
