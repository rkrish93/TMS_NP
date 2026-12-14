<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && $this->user()->can('create', User::class);
    }

    public function rules(): array
    {
        return [
            'name'           => ['required', 'string', 'max:255'],
            'nic'            => [
                'required',
                'string',
                'max:20',
                'unique:users,nic',
                'regex:/^([0-9]{9}[vVxX]|[0-9]{12})$/',
            ],
            'email'          => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'mobile_number'  => ['required', 'string', 'max:30', 'unique:users,mobile_number'],
            'designation'    => ['nullable', 'string', 'max:100'],
            'user_level'     => ['required', 'in:npc_treasury,provincial_institution'],
            'institution_id' => [
                'required_if:user_level,provincial_institution',
                'nullable',
                'exists:institutions,id',
            ],
            'role'           => ['required', 'string', 'exists:roles,name'],
            'password'       => ['required', 'string', 'min:8', 'confirmed'],
            'is_active'      => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'                   => 'Full Name is required.',
            'nic.required'                    => 'NIC Number is required.',
            'nic.unique'                      => 'This National Identity Card (NIC) number is already registered in the system.',
            'nic.regex'                       => 'The NIC format must be either 9 digits followed by V/X (e.g., 198512345V) or new 12 digits (e.g., 198512345678).',
            'email.required'                  => 'Official Email Address is required.',
            'email.unique'                    => 'This email address is already in use by another user.',
            'mobile_number.required'          => 'Official Mobile Number is required.',
            'mobile_number.unique'            => 'This mobile phone number is already registered with another user.',
            'user_level.required'             => 'Please select a User Level (NPC Treasury or Provincial Institution).',
            'institution_id.required_if'      => 'Please select an institution when User Level is Provincial Institution.',
            'role.required'                   => 'Please assign a system role to this user.',
            'password.required'               => 'Password is required.',
            'password.min'                    => 'Password must contain at least 8 characters.',
            'password.confirmed'              => 'Password confirmation does not match.',
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            /** @var User $actor */
            $actor = Auth::user();
            if (!$actor) {
                return;
            }

            $requestedRole = $this->input('role');
            $allowedRoles = User::assignableRolesFor($actor);

            // 1. Enforce that actor can only assign allowed roles based on hierarchy
            if ($requestedRole && !in_array($requestedRole, $allowedRoles, true)) {
                $validator->errors()->add('role', "You do not have authorization to assign the role '{$requestedRole}'.");
            }

            // 2. Strict Institutional Isolation: non-treasury users can only register for their assigned institution
            if ($actor->isRestrictedToInstitution()) {
                if ($this->input('user_level') !== 'provincial_institution') {
                    $validator->errors()->add('user_level', 'Institution users can only register Provincial Institution users.');
                }

                $reqInst = (int) $this->input('institution_id');
                if ($reqInst !== (int) $actor->institution_id) {
                    $validator->errors()->add('institution_id', 'A user from one institution must never create records for another institution.');
                }
            }
        });
    }
}
