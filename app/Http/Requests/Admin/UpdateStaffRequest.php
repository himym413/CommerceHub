<?php

namespace App\Http\Requests\Admin;

use App\Models\Role;
use App\Models\Staff;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        $staff = $this->route('staff');

        return $staff instanceof Staff
            && ($this->user()?->can('update-staff', $staff) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => [
                'bail',
                'required',
                'string',
                'email',
                'max:255',
                'unique:users,email',
                Rule::unique('staff', 'email')->ignore($this->route('staff')),
            ],
            'role_id' => [
                'bail',
                'required',
                'integer',
                'exists:roles,id',
            ],
        ];
    }

    /** @return array<callable(Validator): void> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                /** @var Staff $staff */
                $staff = $this->route('staff');

                $actor = $this->user();
                $roleId = (int) $this->input('role_id');

                if ($actor->id === $staff->id && $roleId !== $staff->role_id) {
                    $validator->errors()->add(
                        'role_id',
                        'You are not allowed to change your own role.',
                    );

                    return;
                }

                $role = Role::with('permissions')->find($roleId);

                if (! $role || ! $actor->can('assign-role', $role)) {
                    $validator->errors()->add(
                        'role_id',
                        'You are not allowed to assign this role.',
                    );
                }
            },
        ];
    }
}
