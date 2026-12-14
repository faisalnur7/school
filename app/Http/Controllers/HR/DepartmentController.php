<?php
namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDepartmentRequest;
use App\Models\Department;
use Illuminate\Http\Request;

class DepartmentController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->input('q', ''));
        $type = in_array($request->input('employee_type'), ['teacher', 'staff'], true) ? $request->input('employee_type') : 'all';

        $filtered = Department::query()
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"));

        $counts = (clone $filtered)->toBase()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN employee_type = 'teacher' THEN 1 ELSE 0 END) as teacher")
            ->selectRaw("SUM(CASE WHEN employee_type = 'staff' THEN 1 ELSE 0 END) as staff")
            ->selectRaw("SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END) as inactive")
            ->first();

        $tabCounts = [
            'all' => (int) $counts->total,
            'teacher' => (int) $counts->teacher,
            'staff' => (int) $counts->staff,
        ];
        $inactiveCount = (int) $counts->inactive;

        $departments = $filtered
            ->when($type !== 'all', fn ($q) => $q->where('employee_type', $type))
            ->withCount([
                'employees',
                'employees as active_employees_count' => fn ($q) => $q->where('status', 'active'),
            ])
            ->orderBy('employee_type')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('hr.departments.index', compact('departments', 'tabCounts', 'inactiveCount', 'type', 'search'));
    }

    public function create()
    {
        return view('hr.departments.create');
    }

    public function store(StoreDepartmentRequest $request)
    {
        Department::create($request->validated());

        return redirect()->route('hr.departments.index')->with('success', 'Department created.');
    }

    public function edit(Department $department)
    {
        return view('hr.departments.edit', compact('department'));
    }

    public function update(StoreDepartmentRequest $request, Department $department)
    {
        $department->update($request->validated());

        return redirect()->route('hr.departments.index')->with('success', 'Department updated.');
    }

    public function destroy(Department $department)
    {
        if ($department->employees()->exists()) {
            return back()->with('error', 'Cannot delete — employees are linked to this department.');
        }

        $department->delete();

        return redirect()->route('hr.departments.index')->with('success', 'Department deleted.');
    }
}