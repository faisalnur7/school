<?php
namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Services\LeaveService;
use Illuminate\Http\Request;

class LeaveController extends Controller
{
    public function __construct(private LeaveService $service) {}

    public const LEAVE_TYPES = ['casual', 'sick', 'annual', 'maternity', 'other'];

    public function index(Request $request)
    {
        $status = in_array($request->input('status'), ['pending', 'approved', 'rejected'], true) ? $request->input('status') : 'all';
        $employeeId = $request->filled('employee_id') ? (int) $request->input('employee_id') : null;
        $leaveType = in_array($request->input('leave_type'), self::LEAVE_TYPES, true) ? $request->input('leave_type') : null;

        $filtered = LeaveRequest::query()
            ->when($employeeId, fn ($q) => $q->where('employee_id', $employeeId))
            ->when($leaveType, fn ($q) => $q->where('leave_type', $leaveType));

        $counts = (clone $filtered)->toBase()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending")
            ->selectRaw("SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved")
            ->selectRaw("SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected")
            ->selectRaw("COALESCE(SUM(CASE WHEN status = 'pending' THEN total_days ELSE 0 END), 0) as pending_days")
            ->first();

        $tabCounts = [
            'all' => (int) $counts->total,
            'pending' => (int) $counts->pending,
            'approved' => (int) $counts->approved,
            'rejected' => (int) $counts->rejected,
        ];
        $pendingDays = (int) $counts->pending_days;

        $today = now()->toDateString();
        $onLeaveToday = (clone $filtered)
            ->where('status', 'approved')
            ->whereDate('date_from', '<=', $today)
            ->whereDate('date_to', '>=', $today)
            ->distinct()
            ->count('employee_id');

        $requests = $filtered
            ->with(['employee.designation', 'approver'])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            // Pending requests first: they are the ones waiting for someone.
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->latest('date_from')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $employees = Employee::active()->with('designation')->orderBy('name')->get();
        $hasFilters = $employeeId || $leaveType;
        $leaveTypes = self::LEAVE_TYPES;

        return view('hr.leave.index', compact(
            'requests', 'employees', 'tabCounts', 'pendingDays', 'onLeaveToday', 'status', 'hasFilters', 'leaveTypes'
        ));
    }

    public function create()
    {
        $employees = Employee::active()->with('leaveBalances')->orderBy('name')->get();
        return view('hr.leave.create', compact('employees'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'leave_type'  => 'required|in:casual,sick,annual,maternity,other',
            'date_from'   => 'required|date',
            'date_to'     => 'required|date|after_or_equal:date_from',
            'reason'      => 'required|string',
        ]);

        try {
            $this->service->submit($data);
            return redirect()->route('hr.leave.index')->with('success', 'Leave request submitted.');
        } catch (\Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function approve(int $id, Request $request)
    {
        $approverId = (int) $request->validate([
            'approver_id' => ['required', \Illuminate\Validation\Rule::exists('employees', 'id')->where('status', 'active')],
        ])['approver_id'];
        try {
            $this->service->approve($id, $approverId);
            return back()->with('success', 'Leave approved.');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function reject(int $id, Request $request)
    {
        $data = $request->validate([
            'approver_id'      => ['required', \Illuminate\Validation\Rule::exists('employees', 'id')->where('status', 'active')],
            'rejection_reason' => 'required|string|max:1000',
        ]);
        try {
            $this->service->reject($id, (int) $data['approver_id'], $data['rejection_reason']);
            return back()->with('success', 'Leave rejected.');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function balances(Request $request)
    {
        $search = trim((string) $request->input('q', ''));
        $type = in_array($request->input('employee_type'), ['teacher', 'staff'], true) ? $request->input('employee_type') : 'all';

        $filtered = Employee::active()
            ->when($search !== '', fn ($q) => $q->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")->orWhere('employee_id', 'like', "%{$search}%");
            }));

        $counts = (clone $filtered)->toBase()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN employee_type = 'teacher' THEN 1 ELSE 0 END) as teacher")
            ->selectRaw("SUM(CASE WHEN employee_type = 'staff' THEN 1 ELSE 0 END) as staff")
            ->first();
        $tabCounts = ['all' => (int) $counts->total, 'teacher' => (int) $counts->teacher, 'staff' => (int) $counts->staff];

        $withoutBalance = (clone $filtered)->doesntHave('leaveBalances')->count();

        $employees = $filtered
            ->with(['leaveBalances', 'designation'])
            ->when($type !== 'all', fn ($q) => $q->where('employee_type', $type))
            ->orderBy('name')
            ->paginate(30)
            ->withQueryString();

        $leaveTypes = self::LEAVE_TYPES;

        return view('hr.leave.balances', compact('employees', 'tabCounts', 'withoutBalance', 'type', 'search', 'leaveTypes'));
    }

    public function setBalance(Request $request)
    {
        $data = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'leave_type'  => 'required|in:' . implode(',', self::LEAVE_TYPES),
            'total_leave' => 'required|integer|min:0|max:365',
        ]);

        $balance = LeaveBalance::firstOrNew(['employee_id' => $data['employee_id'], 'leave_type' => $data['leave_type']]);
        $used = (int) $balance->used_leave;

        // Days already taken stay taken: the remaining balance is the new total less
        // what has been used. Setting it to the full total gave those days back.
        if ($data['total_leave'] < $used) {
            return back()->with('error', "Total can't be less than the {$used} " . ucfirst($data['leave_type']) . ' days already used.');
        }

        $balance->fill([
            'total_leave' => $data['total_leave'],
            'used_leave' => $used,
            'remaining_leave' => $data['total_leave'] - $used,
        ])->save();

        return back()->with('success', 'Leave balance updated.');
    }
}
