<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\UserAccountService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * User management (admin only). Route middleware `can:user.manage` guards every action.
 * Account rules that need the whole set of admins live in UserAccountService.
 */
class UserController extends Controller
{
    public function __construct(private readonly UserAccountService $accounts) {}

    public function index(Request $request): View
    {
        return view('users.index', [
            'users' => User::query()->with('roleModel')->orderBy('name')->get(),
            'currentUserId' => $request->user()->id,
        ]);
    }

    public function create(): View
    {
        return view('users.form', ['user' => null, 'roles' => $this->roles()]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $this->accounts->create([
            ...$request->accountData(),
            'password' => $request->validated('password'),
        ]);

        return redirect()->route('users.index')->with('status', 'Pengguna berhasil ditambahkan.');
    }

    public function edit(User $user): View
    {
        return view('users.form', ['user' => $user, 'roles' => $this->roles()]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $this->accounts->update($request->user(), $user, $request->accountData());

        return redirect()->route('users.index')->with('status', 'Pengguna berhasil diperbarui.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->accounts->delete($request->user(), $user);

        return redirect()->route('users.index')->with('status', 'Pengguna berhasil dihapus.');
    }

    /**
     * @return Collection<int, Role>
     */
    private function roles(): Collection
    {
        return Role::query()->orderBy('name')->get(['slug', 'name']);
    }
}
