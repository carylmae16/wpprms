<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\OrganizationalUnit;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function __construct(
        protected AuditService $auditService
    ) {}

    public function index(Request $request): View
    {
        $query = Employee::with(['organizationalUnit', 'user.role']);

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('employee_no', 'like', "%{$search}%")
                    ->orWhere('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('position', 'like', "%{$search}%");
            });
        }

        if ($unitId = $request->integer('organizational_unit_id')) {
            $query->where('organizational_unit_id', $unitId);
        }

        $employees = $query->orderBy('last_name')->paginate(15)->withQueryString();
        $units = OrganizationalUnit::where('is_active', true)->orderBy('name')->get();

        return view('admin.employees.index', compact('employees', 'units'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'organizational_unit_id' => ['required', 'exists:organizational_units,id'],
            'employee_no' => ['required', 'string', 'max:50', 'unique:employees,employee_no'],
            'first_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'position' => ['nullable', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:255', 'unique:employees,email'],
            'employment_status' => ['required', 'in:active,resigned,retired,transferred'],
        ]);

        $employee = Employee::create($validated + ['is_active' => $validated['employment_status'] === 'active']);

        $this->auditService->log('employee.created', $employee, null, $employee->only(['employee_no', 'first_name', 'last_name', 'organizational_unit_id']));

        return redirect()->route('admin.employees.index')
            ->with('status', "Employee record for {$employee->full_name} added.");
    }

    public function update(Request $request, Employee $employee): RedirectResponse
    {
        $validated = $request->validate([
            'organizational_unit_id' => ['required', 'exists:organizational_units,id'],
            'employee_no' => ['required', 'string', 'max:50', Rule::unique('employees', 'employee_no')->ignore($employee->id)],
            'first_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'position' => ['nullable', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('employees', 'email')->ignore($employee->id)],
            'employment_status' => ['required', 'in:active,resigned,retired,transferred'],
            'is_active' => ['boolean'],
        ]);

        $old = $employee->only(['organizational_unit_id', 'employee_no', 'first_name', 'last_name', 'position', 'employment_status', 'is_active']);
        $employee->update($validated + ['is_active' => $request->boolean('is_active', false)]);

        $this->auditService->log('employee.updated', $employee, $old, $employee->fresh()->only(['organizational_unit_id', 'employee_no', 'first_name', 'last_name', 'position', 'employment_status', 'is_active']));

        return redirect()->route('admin.employees.index')
            ->with('status', "Employee record for {$employee->full_name} updated.");
    }
}
