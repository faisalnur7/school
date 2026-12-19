<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Models\Employee;
use App\Models\SchoolClass;
use App\Models\TeacherSectionAssignment;
use App\Models\User;
use Illuminate\Http\Request;

class TeacherSectionAssignmentController extends Controller
{
    public function index(Request $request)
    {
        $sessions = AcademicSession::orderByDesc('id')->get();
        $classes = SchoolClass::where('status', 1)->orderBy('id')->get();
        $teachers = $this->teacherUsers();

        $currentSessionId = AcademicSession::current()?->id;
        $sessionFilter = $request->query('session_id', $currentSessionId ? (string) $currentSessionId : '');
        $classId = (int) $request->query('class_id') ?: null;
        $search = trim((string) $request->query('search', ''));
        $hasFilters = $search !== '' || $classId || ($request->has('session_id') && $request->query('session_id') !== (string) $currentSessionId);

        $filtered = TeacherSectionAssignment::query()
            ->when($sessionFilter !== '', fn ($q) => $q->where('session_id', (int) $sessionFilter))
            ->when($classId, fn ($q) => $q->where('class_id', $classId))
            ->when($search !== '', fn ($q) => $q->whereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")));

        $counts = [
            'assignments' => (clone $filtered)->count(),
            'teachers' => (clone $filtered)->distinct('user_id')->count('user_id'),
            'sections' => (clone $filtered)->distinct('section_id')->count('section_id'),
        ];

        $assignments = (clone $filtered)
            ->with([
                'user:id,name,email',
                'session:id,name_en,name_bn',
                'schoolClass:id,name_en,name_bn',
                'section:id,name_en,name_bn',
            ])
            ->orderBy('class_id')
            ->orderBy('section_id')
            ->orderBy('id')
            ->paginate(30)
            ->withQueryString();

        return view('pages.teacher-section-assignments.index', compact(
            'sessions',
            'classes',
            'teachers',
            'assignments',
            'counts',
            'sessionFilter',
            'classId',
            'search',
            'hasFilters',
            'currentSessionId'
        ));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'session_id' => ['required', 'exists:academic_sessions,id'],
            'class_id' => ['required', 'exists:school_classes,id'],
            'section_id' => ['required', 'exists:sections,id'],
        ]);

        $assignment = TeacherSectionAssignment::query()->updateOrCreate(
            [
                'user_id' => (int) $data['user_id'],
                'session_id' => (int) $data['session_id'],
            ],
            [
                'class_id' => (int) $data['class_id'],
                'section_id' => (int) $data['section_id'],
            ]
        );

        $message = $assignment->wasRecentlyCreated
            ? 'Teacher assigned to section successfully.'
            : 'Teacher assignment updated successfully.';

        return back()->with('success', $message);
    }

    public function destroy(TeacherSectionAssignment $teacherSectionAssignment)
    {
        $teacherSectionAssignment->delete();
        return back()->with('success', 'Assignment removed.');
    }

    private function teacherUsers()
    {
        $teacherUserIds = Employee::query()
            ->where('employee_type', 'teacher')
            ->whereNotNull('user_id')
            ->pluck('user_id')
            ->unique()
            ->values();

        $query = User::query()->select(['id', 'name', 'email'])->orderBy('name');

        if ($teacherUserIds->isNotEmpty()) {
            $query->whereIn('id', $teacherUserIds);
        }

        return $query->get();
    }
}
