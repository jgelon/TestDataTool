<?php

namespace App\Http\Controllers;

use App\Actions\Audit\RecordAudit;
use App\Models\AuditLog;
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

    public function __construct(private readonly RecordAudit $recordAudit) {}

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        $this->authorize('user.read');

        $sorts = ['name' => 'name', 'last_login' => 'last_login_at', 'created' => 'created_at'];

        $validated = $request->validate([
            'sort' => ['nullable', Rule::in(array_keys($sorts))],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
        ]);

        $sort = $validated['sort'] ?? 'name';
        $direction = $validated['direction'] ?? 'asc';

        $query = User::query()->with('roles');

        if ($sort === 'last_login') {
            // People who never signed in go last, whichever way the list is sorted.
            $query->orderByRaw('last_login_at is null');
        }

        return view('admin.user.index', [
            'users' => $query
                ->orderBy($sorts[$sort], $direction)
                ->orderBy('name')
                ->orderBy('id')
                ->paginate(10)
                ->withQueryString(),
            'sort' => $sort,
            'direction' => $direction,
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

            $this->recordAudit->handle('user.created', $user, ['roles' => $validated['roles'] ?? []]);

            return $user;
        });

        return to_route('users.show', $user)
            ->with('status', __('User created successfully.'));
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, User $user): View
    {
        $this->authorize('user.read');

        return view('admin.user.show', [
            'user' => $user->load('roles'),
            'permissions' => $user->getAllPermissions()->pluck('name')->sort()->values(),
            'activity' => $request->user()->can('audit.read')
                ? AuditLog::query()->involving($user)->latest('created_at')->latest('id')->limit(10)->get()
                : null,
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

            $passwordChanged = filled($validated['password'] ?? null);

            if ($passwordChanged) {
                $user->password = $validated['password'];
            }

            $changes = collect($user->getDirty())
                ->except(['password', 'updated_at'])
                ->map(fn (mixed $new, string $field): string => $user->getOriginal($field).' → '.$new)
                ->all();

            $user->save();

            if ($changes !== [] || $passwordChanged) {
                $this->recordAudit->handle('user.updated', $user, array_filter([
                    'changes' => $changes,
                    'password_changed' => $passwordChanged,
                ]));
            }

            // Changing your own roles could lock you out of the administration.
            if (! $user->is($request->user())) {
                $before = $user->roles()->pluck('name')->all();
                $user->syncRoles($validated['roles'] ?? []);
                $after = $user->roles()->pluck('name')->all();

                $added = array_values(array_diff($after, $before));
                $removed = array_values(array_diff($before, $after));

                if ($added !== [] || $removed !== []) {
                    $this->recordAudit->handle('user.roles_changed', $user, ['added' => $added, 'removed' => $removed]);
                }
            }
        });

        // The signed-in user is a second copy of this account. Without the new password it
        // would take this session for one from before the change, and end it.
        if ($user->is($request->user())) {
            $request->user()->refresh();
        }

        return to_route('users.show', $user)
            ->with('status', __('User updated successfully.'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(User $user): RedirectResponse
    {
        $this->authorize('delete', $user);

        $this->recordAudit->handle('user.deleted', $user, ['roles' => $user->roles()->pluck('name')->all()]);

        $user->delete();

        return to_route('users.index')
            ->with('status', __('User deleted successfully.'));
    }

    /**
     * The roles the signed-in user may hand out: those that allow nothing they may not do
     * themselves. Only a Super-Admin may grant Super-Admin.
     *
     * @return Collection<int, Role>
     */
    private function assignableRoles(User $actor): Collection
    {
        $roles = Role::query()
            ->with('permissions')
            ->where('guard_name', config('auth.defaults.guard'))
            ->orderBy('name')
            ->get();

        if ($actor->hasRole('Super-Admin')) {
            return $roles;
        }

        $held = $actor->getAllPermissions()->pluck('name');

        return $roles->filter(
            fn (Role $role): bool => $role->name !== 'Super-Admin'
                && $role->permissions->pluck('name')->diff($held)->isEmpty(),
        )->values();
    }
}
