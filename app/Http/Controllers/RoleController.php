<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    use AuthorizesRequests;

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return view('admin.role.index', [
            'roles' => Role::paginate(10),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        $this->authorize('role.create');

        return view('admin.role.create', [
            'permissions' => Permission::query()
                ->where('guard_name', config('auth.defaults.guard'))
                ->orderBy('name')
                ->get(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorize('role.create');

        $guardName = config('auth.defaults.guard');
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('roles', 'name')->where('guard_name', $guardName),
            ],
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => [
                'required',
                'string',
                Rule::exists('permissions', 'name')->where('guard_name', $guardName),
            ],
        ]);

        $validated['permissions'] = $this->normalizePermissions($validated['permissions'] ?? []);

        $role = DB::transaction(function () use ($guardName, $validated): Role {
            $role = Role::create([
                'name' => $validated['name'],
                'guard_name' => $guardName,
            ]);
            $role->syncPermissions($validated['permissions'] ?? []);

            return $role;
        });

        return to_route('roles.show', $role)
            ->with('status', __('Role created successfully.'));
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $role = Role::findOrFail($id);

        return view('admin.role.show', compact('role'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Role $role): View
    {
        $this->authorize('update', $role);

        return view('admin.role.edit', [
            'role' => $role,
            'permissions' => Permission::query()
                ->where('guard_name', $role->guard_name)
                ->orderBy('name')
                ->get(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Role $role): RedirectResponse
    {
        $this->authorize('update', $role);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('roles', 'name')
                    ->where('guard_name', $role->guard_name)
                    ->ignore($role),
            ],
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => [
                'required',
                'string',
                Rule::exists('permissions', 'name')->where('guard_name', $role->guard_name),
            ],
        ]);

        $validated['permissions'] = $this->normalizePermissions($validated['permissions'] ?? []);

        DB::transaction(function () use ($role, $validated): void {
            $role->update(['name' => $validated['name']]);
            $role->syncPermissions($validated['permissions'] ?? []);
        });

        return to_route('roles.show', $role)
            ->with('status', __('Role updated successfully.'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Role $role): RedirectResponse
    {
        $this->authorize('delete', $role);

        $role->delete();

        return to_route('roles.index')
            ->with('status', __('Role deleted successfully.'));
    }

    private function normalizePermissions(array $permissions): array
    {
        foreach ($permissions as $permission) {

            if (!preg_match('/^(.+)\.(create|update|delete)$/', $permission, $matches)) {
                continue;
            }

            $viewPermission = $matches[1] . '.view';

            $permissions[] = $viewPermission;
        }

        return array_values(array_unique($permissions));
    }
}
