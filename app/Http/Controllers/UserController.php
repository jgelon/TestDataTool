<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    use AuthorizesRequests;

    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        $this->authorize('user.read');

        return view('admin.user.index', [
            'users' => User::query()->with('roles')->orderBy('name')->paginate(10),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request): View
    {
        $this->authorize('user.create');

        return view('admin.user.create', [
            'roles' => $this->assignableRoles($request->user()),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorize('user.create');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique('users', 'email'),
            ],
            'password' => ['required', 'confirmed', Password::defaults()],
            'roles' => ['sometimes', 'array'],
            'roles.*' => [
                'required',
                'string',
                Rule::in($this->assignableRoles($request->user())->pluck('name')->all()),
            ],
        ]);

        $user = DB::transaction(function () use ($validated): User {
            // An administrator vouches for the address, so the account is usable straight away.
            $user = (new User)->forceFill([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'email_verified_at' => now(),
            ]);
            $user->save();
            $user->syncRoles($validated['roles'] ?? []);

            return $user;
        });

        return to_route('users.show', $user)
            ->with('status', __('User created successfully.'));
    }

    /**
     * Display the specified resource.
     */
    public function show(User $user): View
    {
        $this->authorize('user.read');

        return view('admin.user.show', [
            'user' => $user->load('roles'),
            'permissions' => $user->getAllPermissions()->pluck('name')->sort()->values(),
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Request $request, User $user): View
    {
        $this->authorize('update', $user);

        return view('admin.user.edit', [
            'user' => $user->load('roles'),
            'roles' => $this->assignableRoles($request->user()),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user),
            ],
            'password' => ['nullable', 'confirmed', Password::defaults()],
            'roles' => ['sometimes', 'array'],
            'roles.*' => [
                'required',
                'string',
                Rule::in($this->assignableRoles($request->user())->pluck('name')->all()),
            ],
        ]);

        DB::transaction(function () use ($request, $user, $validated): void {
            $user->fill([
                'name' => $validated['name'],
                'email' => $validated['email'],
            ]);

            if (filled($validated['password'] ?? null)) {
                $user->password = $validated['password'];
            }

            $user->save();

            // Changing your own roles could lock you out of the administration.
            if (! $user->is($request->user())) {
                $user->syncRoles($validated['roles'] ?? []);
            }
        });

        return to_route('users.show', $user)
            ->with('status', __('User updated successfully.'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(User $user): RedirectResponse
    {
        $this->authorize('delete', $user);

        $user->delete();

        return to_route('users.index')
            ->with('status', __('User deleted successfully.'));
    }

    /**
     * The roles the signed-in user may hand out. Only a Super-Admin may grant Super-Admin.
     *
     * @return Collection<int, Role>
     */
    private function assignableRoles(User $actor): Collection
    {
        return Role::query()
            ->where('guard_name', config('auth.defaults.guard'))
            ->when(
                ! $actor->hasRole('Super-Admin'),
                fn ($query) => $query->where('name', '!=', 'Super-Admin'),
            )
            ->orderBy('name')
            ->get();
    }
}
