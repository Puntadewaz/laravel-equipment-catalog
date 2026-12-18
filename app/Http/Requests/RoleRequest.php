<?php

namespace App\Http\Requests;

use App\Enums\Ability;
use App\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Create and update share these rules. Access is enforced by the `can:role.manage` route middleware.
 * Permissions can only be chosen from the fixed Ability list; new ones cannot be created here.
 */
class RoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['name' => trim((string) $this->input('name'))]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        /** @var Role|null $role */
        $role = $this->route('role');

        $unique = Rule::unique('roles', 'name');
        if ($role !== null) {
            $unique->ignore($role->id);
        }

        return [
            'name' => ['required', 'string', 'max:50', $unique],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::enum(Ability::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.unique' => 'Nama role sudah dipakai.',
        ];
    }

    /**
     * @return list<string>
     */
    public function permissionNames(): array
    {
        return array_values(array_unique($this->validated('permissions') ?? []));
    }
}
