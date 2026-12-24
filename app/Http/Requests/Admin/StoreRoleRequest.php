<?php

namespace App\Http\Requests\Admin;

use App\Enums\AccessLevel;
use App\Models\Permission;
use App\Models\Staff;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreRoleRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('manage-roles') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['required', 'array'],
            'permissions.*' => ['array:name,access_level'],
            'permissions.*.name' => ['required', 'string', 'exists:permissions,name', 'distinct:strict'],
            'permissions.*.access_level' => ['required', 'integer', Rule::enum(AccessLevel::class)],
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

                $expectedPermissionNames = Permission::select('name')->distinct()->pluck('name')->sort()->values()->all();
                $submittedPermissionNames = [];

                foreach ($this->input('permissions') as $permissionData) {
                    $submittedPermissionNames[] = $permissionData['name'];
                }

                sort($submittedPermissionNames);

                if ($expectedPermissionNames !== $submittedPermissionNames) {
                    $validator->errors()->add(
                        'permissions',
                        'Provide an access level for every permission.',
                    );

                    return;
                }

                $actor = $this->user();

                abort_unless($actor instanceof Staff, 403);

                foreach ($this->input('permissions') as $index => $permissionData) {
                    $permissionVariantExists = Permission::where('name', $permissionData['name'])
                        ->where('access_level', $permissionData['access_level'])
                        ->exists();

                    if (! $permissionVariantExists) {
                        $validator->errors()->add(
                            "permissions.{$index}.access_level",
                            'The selected access level is unavailable for this permission.',
                        );

                        continue;
                    }

                    if (! $actor->canGrantPermissionLevels([
                        $permissionData['name'] => (int) $permissionData['access_level'],
                    ])) {
                        $validator->errors()->add(
                            "permissions.{$index}.access_level",
                            'You cannot grant an access level higher than your own.',
                        );
                    }
                }
            },
        ];
    }
}
