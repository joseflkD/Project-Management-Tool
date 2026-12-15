<?php

namespace App\Http\Requests\Projects;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class AddMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the controller checks the policy
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => strtolower(trim($this->input('email')))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
        ];
    }

    /**
     * The person must already have an account and not be on the project.
     *
     * @return array<int, \Closure>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $user = $this->member();
                /** @var Project $project */
                $project = $this->route('project');

                if (! $user) {
                    $validator->errors()->add('email', 'No Tasklane account uses this email. Ask them to sign up first, then add them.');
                } elseif ($project->hasMember($user)) {
                    $validator->errors()->add('email', "{$user->name} is already on this project.");
                }
            },
        ];
    }

    public function member(): ?User
    {
        return User::where('email', $this->input('email'))->first();
    }
}
