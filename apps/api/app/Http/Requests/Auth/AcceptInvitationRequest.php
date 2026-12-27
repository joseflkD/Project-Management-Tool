<?php

namespace App\Http\Requests\Auth;

class AcceptInvitationRequest extends ResetPasswordRequest
{
    public function rules(): array
    {
        return ['name' => ['required', 'string', 'max:255'], ...parent::rules()];
    }
}
