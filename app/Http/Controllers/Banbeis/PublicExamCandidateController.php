<?php

namespace App\Http\Controllers\Banbeis;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\PublicExamCandidate;
use App\Models\SchoolClass;
use App\Models\StudentAcademicInformation;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Enter, per session, exam and class, who registered for and sat a public exam, and the result. */
class PublicExamCandidateController extends Controller
{
    public function index(Request $request)
    {
        $sessions = AcademicSession::orderByDesc('id')->get();
        $classes = SchoolClass::where('status', 1)->orderBy('order')->orderBy('id')->get(['id', 'name_en', 'name_bn']);
        $session = $sessions->firstWhere('id', $request->integer('academic_session_id'))
            ?? $sessions->first(fn (AcademicSession $s) => $s->year() === (int) now()->year)
            ?? $sessions->first();
        $exam = in_array($request->query('exam'), PublicExamCandidate::EXAMS, true) ? $request->query('exam') : 'SSC';
        $class = $classes->firstWhere('id', $request->integer('school_class_id'));

        $enrolments = $session && $class ? $this->enrolments($session->id, $class->id, $exam) : collect();
        $candidates = $enrolments->isNotEmpty()
            ? PublicExamCandidate::where('academic_session_id', $session->id)->where('exam', $exam)
                ->whereIn('student_id', $enrolments->pluck('student_id'))->get()->keyBy('student_id')
            : collect();

        return view('pages.banbeis.public-exams.index', compact('sessions', 'classes', 'session', 'exam', 'class', 'enrolments', 'candidates'));
    }

    public function save(Request $request)
    {
        $data = $request->validate([
            'academic_session_id' => ['required', 'integer', 'exists:academic_sessions,id'],
            'exam' => ['required', Rule::in(PublicExamCandidate::EXAMS)],
            'school_class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'rows' => ['array'],
            'rows.*.is_registered' => ['nullable', 'boolean'],
            'rows.*.has_appeared' => ['nullable', 'boolean'],
            'rows.*.registration_no' => ['nullable', 'string', 'max:50'],
            'rows.*.exam_roll' => ['nullable', 'string', 'max:50'],
            'rows.*.result_status' => ['nullable', Rule::in(PublicExamCandidate::RESULT_STATUSES)],
            'rows.*.gpa' => ['nullable', 'numeric', 'min:0', 'max:5'],
        ]);

        $rows = collect($data['rows'] ?? []);
        $enrolments = $this->enrolments($data['academic_session_id'], $data['school_class_id'], $data['exam'])->keyBy('student_id');

        $errors = [];
        if ($rows->keys()->contains(fn ($studentId) => ! $enrolments->has((int) $studentId))) {
            $errors['rows'] = __('Some students are not in this class and session.');
        }
        foreach ($rows as $studentId => $row) {
            $appeared = ! empty($row['has_appeared']);
            $result = $row['result_status'] ?? null;
            if ($result === 'passed' && ! $appeared) {
                $errors["rows.{$studentId}.result_status"] = __('A student can only pass after appearing in the exam.');
            } elseif (! $appeared && $result !== null && $result !== 'absent') {
                $errors["rows.{$studentId}.result_status"] = __('A student who did not appear can only be absent or have no result.');
            }
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        DB::transaction(function () use ($rows, $data, $enrolments) {
            foreach ($rows as $studentId => $row) {
                $keys = ['student_id' => (int) $studentId, 'academic_session_id' => $data['academic_session_id'], 'exam' => $data['exam']];
                $values = [
                    'group_id' => $enrolments[(int) $studentId]->group_id,
                    'is_registered' => ! empty($row['is_registered']),
                    'has_appeared' => ! empty($row['has_appeared']),
                    'registration_no' => filled($row['registration_no'] ?? null) ? trim($row['registration_no']) : null,
                    'exam_roll' => filled($row['exam_roll'] ?? null) ? trim($row['exam_roll']) : null,
                    'result_status' => $row['result_status'] ?? null,
                    'gpa' => ($row['result_status'] ?? null) === 'passed' && filled($row['gpa'] ?? null) ? $row['gpa'] : null,
                ];
                $empty = ! $values['is_registered'] && ! $values['has_appeared'] && ! $values['registration_no'] && ! $values['exam_roll'] && ! $values['result_status'];

                if ($empty) {
                    PublicExamCandidate::where($keys)->delete();
                } else {
                    PublicExamCandidate::updateOrCreate($keys, $values);
                }
            }
        });

        return redirect()->route('banbeis.public-exams.index', [
            'academic_session_id' => $data['academic_session_id'], 'exam' => $data['exam'], 'school_class_id' => $data['school_class_id'],
        ])->with('success', __('Public exam candidates saved.'));
    }

    /**
     * The class's active students in the session, plus anyone already entered for this exam who has
     * since left (they still count in Report 11, so they stay editable), by section and roll.
     */
    private function enrolments(int $sessionId, int $classId, string $exam): Collection
    {
        $entered = PublicExamCandidate::where('academic_session_id', $sessionId)->where('exam', $exam)->select('student_id');

        return StudentAcademicInformation::query()
            ->where('academic_session_id', $sessionId)
            ->where('school_class_id', $classId)
            ->where(fn ($query) => $query->where('academic_status', 'active')->orWhereIn('student_id', $entered))
            ->with(['student:id,student_cid,full_name_en,full_name_bn,gender', 'section:id,name_en,name_bn', 'group:id,name_en,name_bn'])
            ->get()
            ->sortBy([fn ($a, $b) => strcmp((string) $a->section?->name_en, (string) $b->section?->name_en), fn ($a, $b) => (int) $a->roll <=> (int) $b->roll])
            ->values();
    }
}
