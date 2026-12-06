<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function __construct(
        protected AuditService $auditService
    ) {}

    public function index(): View
    {
        $roles = Role::withCount(['users', 'permissions'])->orderBy('id')->get();

        return view('admin.roles.index', compact('roles'));
    }

    public function edit(Role $role): View
    {
        $role->load('permissions');
        $permissionsByModule = Permission::orderBy('module')->orderBy('id')->get()->groupBy('module');
        $assignedIds = $role->permissions->pluck('id')->all();

        return view('admin.roles.edit', compact('role', 'permissionsByModule', 'assignedIds'));
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $validated = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['exists:permissions,id'],
        ]);

        $requestedIds = $validated['permissions'] ?? [];

        // Guardrail: System Administrator must not receive transaction approval permissions automatically
        if ($role->slug === Role::SYSTEM_ADMIN && ! empty($requestedIds)) {
            $approvalPerms = Permission::whereIn('id', $requestedIds)
                ->where('group_tag', 'approval_scope')
                ->pluck('name')
                ->all();

            if (! empty($approvalPerms)) {
                return back()->withErrors([
                    'permissions' => 'Separation of duties policy: System Administrator cannot be granted transaction approval permissions ('.implode(', ', $approvalPerms).').',
                ]);
            }
        }

        $oldIds = $role->permissions()->pluck('permissions.id')->all();
        $role->permissions()->sync($requestedIds);

        $this->auditService->log('role.permissions_updated', $role, ['permission_ids' => $oldIds], ['permission_ids' => $requestedIds]);

        return redirect()->route('admin.roles.index')
            ->with('status', "Permissions updated for role: {$role->name}.");
    }
}
