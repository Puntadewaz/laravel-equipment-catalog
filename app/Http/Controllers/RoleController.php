<?php

namespace App\Http\Controllers;

use App\Enums\Ability;
use App\Http\Requests\RoleRequest;
use App\Models\Role;
use App\Services\RoleService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

/**
 * Role management. Route middleware `can:role.manage` guards every action.
 * Rules that need the whole set of roles and admins live in RoleService and AdminAccessGuard.
 */
class RoleController extends Controller
{
    public function __construct(private readonly RoleService $roles) {}

    public function index(): View
    {
        return view('roles.index', [
            'roles' => Role::query()
                ->withCount(['users', 'permissions'])
                ->orderByDesc('is_system')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function create(): View
    {
        return view('roles.form', [
            'role' => null,
            'groups' => $this->abilityGroups(),
            'granted' => [],
        ]);
    }

    public function store(RoleRequest $request): RedirectResponse
    {
        $this->roles->create($request->validated('name'), $request->permissionNames());

        return redirect()->route('roles.index')->with('status', 'Role berhasil ditambahkan.');
    }

    public function edit(Role $role): View
    {
        return view('roles.form', [
            'role' => $role,
            'groups' => $this->abilityGroups(),
            'granted' => $role->permissions->pluck('name')->all(),
        ]);
    }

    public function update(RoleRequest $request, Role $role): RedirectResponse
    {
        $this->roles->update($role, $request->validated('name'), $request->permissionNames());

        return redirect()->route('roles.index')->with('status', 'Role berhasil diperbarui.');
    }

    public function destroy(Role $role): RedirectResponse
    {
        try {
            $this->roles->delete($role);
        } catch (ValidationException $e) {
            return redirect()->route('roles.index')->with('error', $e->errors()['role'][0] ?? 'Role tidak bisa dihapus.');
        }

        return redirect()->route('roles.index')->with('status', 'Role berhasil dihapus.');
    }

    /**
     * @return array<string, list<Ability>>
     */
    private function abilityGroups(): array
    {
        $groups = [];

        foreach (Ability::cases() as $ability) {
            $groups[$ability->group()][] = $ability;
        }

        return $groups;
    }
}
