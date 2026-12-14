<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $targetUser = $this->route('user');
        return $this->user() && $this->user()->can('update', $targetUser);
    }

    public function rules(): array
    {
        /** @var User $targetUser */
        $targetUser = $this->route('user');
        $userId = $targetUser ? $targetUser->id : null;

        return [
            'name'           => ['required', 'string', 'max:255'],
            'nic'            => [
                'required',
                'string',
                'max:20',
                Rule::unique('users', 'nic')->ignore($userId),
                'regex:/^([0-9]{9}[vVxX]|[0-9]{12})$/',
            ],
            'email'          => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($userId),
            ],
            'mobile_number'  => [
                'required',
                'string',
                'max:30',
                Rule::unique('users', 'mobile_number')->ignore($userId),
            ],
            'designation'    => ['nullable', 'string', 'max:100'],
            'user_level'     => ['required', 'in:npc_treasury,provincial_institution'],
            'institution_id' => [
                'required_if:user_level,provincial_institution',
                'nullable',
                'exists:institutions,id',
            ],
            'role'           => ['required', 'string', 'exists:roles,name'],
            'password'       => ['nullable', 'string', 'min:8', 'confirmed'],
            'is_active'      => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'              => 'Full Name is required.',
            'nic.required'               => 'NIC Number is required.',
            'nic.unique'                 => 'This National Identity Card (NIC) number is already registered in the system.',
            'nic.regex'                  => 'The NIC format must be either 9 digits followed by V/X or new 12 digits.',
            'email.required'             => 'Official Email Address is required.',
            'email.unique'               => 'This email address is already in use by another user.',
            'mobile_number.required'     => 'Official Mobile Number is required.',
            'mobile_number.unique'       => 'This mobile phone number is already registered with another user.',
            'user_level.required'        => 'Please select a User Level.',
            'institution_id.required_if' => 'Please select an institution when User Level is Provincial Institution.',
            'role.required'              => 'Please assign a system role to this user.',
            'password.min'               => 'Password must contain at least 8 characters.',
            'password.confirmed'         => 'Password confirmation does not match.',
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            /** @var User $actor */
            $actor = Auth::user();
            /** @var User $targetUser */
            $targetUser = $this->route('user');

            if (!$actor || !$targetUser) {
                return;
            }

            $requestedRole = $this->input('role');
            $currentRole = $targetUser->roles->first()?->name;

            // 1. Prevent users from self-privilege escalation (Requirement 9)
            if ($actor->id === $targetUser->id && $requestedRole !== $currentRole) {
                $ranks = User::roleRanks();
                $actorRank = $ranks[$currentRole] ?? 0;
                $targetNewRank = $ranks[$requestedRole] ?? 0;

                if ($targetNewRank > $actorRank || !$actor->isSuperAdmin()) {
                    $validator->errors()->add('role', 'You are not permitted to change or escalate your own system privileges.');
                }
            }

            // 2. Enforce role assignment hierarchy
            if ($requestedRole) {
                $allowedRoles = User::assignableRolesFor($actor);
                if (!in_array($requestedRole, $allowedRoles, true) && $requestedRole !== $currentRole) {
                    $validator->errors()->add('role', "You do not have authorization to assign the role '{$requestedRole}'.");
                }
            }

            // 3. Strict Institutional Isolation: non-treasury users can only manage their assigned institution
            if ($actor->isRestrictedToInstitution()) {
                if ($this->input('user_level') !== 'provincial_institution') {
                    $validator->errors()->add('user_level', 'Institution administrators can only manage Provincial Institution users.');
                }

                if ((int)$targetUser->institution_id !== (int)$actor->institution_id) {
                    $validator->errors()->add('institution_id', 'A user from one institution must never edit another institution\'s records.');
                }

                $reqInst = (int) $this->input('institution_id');
                if ($reqInst !== (int) $actor->institution_id) {
                    $validator->errors()->add('institution_id', 'You may only assign users belonging to your assigned institution.');
                }
            }
        });
    }
}
