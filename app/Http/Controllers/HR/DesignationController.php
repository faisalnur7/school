<?php
namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDesignationRequest;
use App\Models\Designation;
use Illuminate\Http\Request;

class DesignationController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->input('q', ''));
        $type = in_array($request->input('employee_type'), ['teacher', 'staff'], true) ? $request->input('employee_type') : 'all';

        $filtered = Designation::query()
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

        $designations = $filtered
            ->when($type !== 'all', fn ($q) => $q->where('employee_type', $type))
            ->withCount([
                'employees',
                'employees as active_employees_count' => fn ($q) => $q->where('status', 'active'),
            ])
            ->orderBy('employee_type')
            ->orderBy('hierarchy_level')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('hr.designations.index', compact('designations', 'tabCounts', 'inactiveCount', 'type', 'search'));
    }

    public function create() { return view('hr.designations.create'); }

    public function store(StoreDesignationRequest $request)
    {
        Designation::create($request->validated());
        return redirect()->route('hr.designations.index')->with('success', 'Designation created.');
    }

    public function edit(Designation $designation)
    {
        return view('hr.designations.edit', compact('designation'));
    }

    public function update(StoreDesignationRequest $request, Designation $designation)
    {
        $designation->update($request->validated());
        return redirect()->route('hr.designations.index')->with('success', 'Designation updated.');
    }

    public function destroy(Designation $designation)
    {
        if ($designation->employees()->exists()) {
            return back()->with('error', 'Cannot delete — employees are linked to this designation.');
        }
        $designation->delete();
        return redirect()->route('hr.designations.index')->with('success', 'Designation deleted.');
    }

    public function toggleStatus(Designation $designation)
    {
        $designation->update(['status' => $designation->status === 'active' ? 'inactive' : 'active']);
        if (request()->wantsJson()) return response()->json(['status' => $designation->status]);
        return back();
    }
}
