<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(
        protected AuditService $auditService
    ) {}

    public function index(Request $request): View
    {
        $query = User::with(['role', 'employee.organizationalUnit']);

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($roleId = $request->integer('role_id')) {
            $query->where('role_id', $roleId);
        }

        $users = $query->orderBy('name')->paginate(15)->withQueryString();
        $roles = Role::orderBy('id')->get();

        return view('admin.users.index', compact('users', 'roles'));
    }

    public function create(): View
    {
        $roles = Role::orderBy('id')->get();
        // Only employees without an existing user account to prevent duplicate accounts
        $availableEmployees = Employee::with('organizationalUnit')
            ->whereDoesntHave('user')
            ->where('is_active', true)
            ->orderBy('last_name')
            ->get();

        return view('admin.users.create', compact('roles', 'availableEmployees'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'employee_id' => ['nullable', 'exists:employees,id', 'unique:users,employee_id'],
            'role_id' => ['required', 'exists:roles,id'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'is_active' => ['boolean'],
        ]);

        $user = User::create([
            'employee_id' => $validated['employee_id'] ?? null,
            'role_id' => $validated['role_id'],
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->auditService->log('user.created', $user, null, [
            'email' => $user->email,
            'role_id' => $user->role_id,
            'employee_id' => $user->employee_id,
        ]);

        return redirect()->route('admin.users.index')
            ->with('status', "User account for {$user->name} created successfully.");
    }

    public function edit(User $user): View
    {
        $user->load(['role.permissions', 'employee', 'customPermissions']);
        $roles = Role::orderBy('id')->get();

        $availableEmployees = Employee::with('organizationalUnit')
            ->where(function ($q) use ($user) {
                $q->whereDoesntHave('user')
                    ->orWhere('id', $user->employee_id);
            })
            ->orderBy('last_name')
            ->get();

        $permissionsByModule = Permission::orderBy('module')->orderBy('id')->get()->groupBy('module');
        $rolePermissionIds = $user->role ? $user->role->permissions->pluck('id')->all() : [];
        $userOverrides = $user->customPermissions->mapWithKeys(fn ($p) => [$p->id => (bool) $p->pivot->is_granted])->all();

        return view('admin.users.edit', compact(
            'user',
            'roles',
            'availableEmployees',
            'permissionsByModule',
            'rolePermissionIds',
            'userOverrides'
        ));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'employee_id' => ['nullable', 'exists:employees,id', Rule::unique('users', 'employee_id')->ignore($user->id)],
            'role_id' => ['required', 'exists:roles,id'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'is_active' => ['boolean'],
            'overrides' => ['nullable', 'array'],
            'overrides.*' => ['in:inherit,grant,revoke'],
        ]);

        $oldValues = $user->only(['employee_id', 'role_id', 'name', 'email', 'is_active']);

        DB::transaction(function () use ($request, $user, $validated) {
            $updateData = [
                'employee_id' => $validated['employee_id'] ?? null,
                'role_id' => $validated['role_id'],
                'name' => $validated['name'],
                'email' => $validated['email'],
                'is_active' => $request->boolean('is_active', false),
            ];

            if (! empty($validated['password'])) {
                $updateData['password'] = $validated['password'];
            }

            $user->update($updateData);

            // Sync user-specific permission overrides (inherit = remove override, grant/revoke = save override)
            if ($request->has('overrides')) {
                $syncData = [];
                foreach ($validated['overrides'] as $permissionId => $mode) {
                    if ($mode === 'grant') {
                        $syncData[$permissionId] = [
                            'is_granted' => true,
                            'granted_by_user_id' => $request->user()->id,
                        ];
                    } elseif ($mode === 'revoke') {
                        $syncData[$permissionId] = [
                            'is_granted' => false,
                            'granted_by_user_id' => $request->user()->id,
                        ];
                    }
                }
                $user->customPermissions()->sync($syncData);
            }
        });

        $this->auditService->log('user.updated', $user, $oldValues, $user->fresh()->only(['employee_id', 'role_id', 'name', 'email', 'is_active']));

        return redirect()->route('admin.users.index')
            ->with('status', "User account for {$user->name} updated.");
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['status' => 'You cannot deactivate your own active account.']);
        }

        $oldStatus = $user->is_active;
        $user->update(['is_active' => ! $user->is_active]);

        $this->auditService->log(
            $user->is_active ? 'user.activated' : 'user.deactivated',
            $user,
            ['is_active' => $oldStatus],
            ['is_active' => $user->is_active]
        );

        return back()->with('status', $user->is_active ? 'User account activated.' : 'User account deactivated.');
    }
}
