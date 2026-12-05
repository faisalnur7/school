<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\AcademicSession;
use App\Models\AdmissionAdmitCard;
use App\Models\AdmissionApplication;
use App\Models\AdmissionApplicationDraft;
use App\Models\AdmissionConversion;
use App\Models\AdmissionExam;
use App\Models\AdmissionExamClassSetting;
use App\Models\Account;
use App\Models\HandCash;
use App\Models\Income;
use App\Models\IncomeCategory;
use App\Models\SchoolClass;
use App\Models\Transaction;
use App\Models\Division;
use App\Models\FeeSet;
use App\Models\Group;
use App\Models\Profession;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentAcademicInformation;
use App\Services\AdmissionConversionService;
use App\Services\JournalService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Mpdf\Mpdf;
use Mpdf\QrCode\Output\Png;
use Mpdf\QrCode\QrCode;

class AdmissionController extends Controller
{
    public function hub()
    {
        return view('pages.admissions.hub', ['cards' => $this->cards()]);
    }

    public function applications(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $classId = $request->integer('school_class_id');
        $examId = $request->integer('exam_id');
        $status = in_array($request->input('status'), ['unpaid', 'paid', 'result'], true) ? $request->input('status') : 'all';

        // Search, class and exam narrow every tab; the status tab is applied on top.
        $filtered = AdmissionApplication::query()
            ->when($classId, fn ($query) => $query->where('school_class_id', $classId))
            ->when($examId, fn ($query) => $query->where('admission_exam_id', $examId))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('full_name_en', 'like', "%{$search}%")
                        ->orWhere('full_name_bn', 'like', "%{$search}%")
                        ->orWhere('father_phone', 'like', "%{$search}%")
                        ->orWhere('mother_phone', 'like', "%{$search}%")
                        ->orWhere('guardian_phone', 'like', "%{$search}%")
                        ->orWhere('birth_certificate_number', 'like', "%{$search}%");
                });
            });

        $counts = (clone $filtered)->toBase()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN payment_status = 'paid' THEN 1 ELSE 0 END) as paid")
            ->selectRaw("SUM(CASE WHEN result_status IN ('passed', 'failed') THEN 1 ELSE 0 END) as result")
            ->first();
        $tabCounts = [
            'all' => (int) $counts->total,
            'unpaid' => (int) $counts->total - (int) $counts->paid,
            'paid' => (int) $counts->paid,
            'result' => (int) $counts->result,
        ];

        $applications = $filtered
            ->with(['exam', 'schoolClass', 'payment', 'admitCard'])
            ->when($status === 'unpaid', fn ($query) => $query->where('payment_status', '!=', 'paid'))
            ->when($status === 'paid', fn ($query) => $query->where('payment_status', 'paid'))
            ->when($status === 'result', fn ($query) => $query->whereIn('result_status', ['passed', 'failed']))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $classes = SchoolClass::where('status', 1)->orderBy('order')->get();
        $exams = AdmissionExam::orderByDesc('exam_date')->get(['id', 'name']);

        return view('pages.admissions.applications.index', compact('applications', 'search', 'classId', 'examId', 'status', 'tabCounts', 'classes', 'exams'));
    }

    public function approved(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $classId = $request->integer('school_class_id');
        $sessionId = $request->integer('academic_session_id');
        $examId = $request->integer('exam_id');

        // Approved applicants matching the filters, enrolled or not; the list shows the ones still waiting.
        $approved = AdmissionApplication::query()
            ->where('review_status', 'approved')
            ->when($classId, fn ($query) => $query->where('school_class_id', $classId))
            ->when($sessionId, fn ($query) => $query->where('academic_session_id', $sessionId))
            ->when($examId, fn ($query) => $query->where('admission_exam_id', $examId))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('full_name_en', 'like', "%{$search}%")
                        ->orWhere('full_name_bn', 'like', "%{$search}%")
                        ->orWhere('father_phone', 'like', "%{$search}%")
                        ->orWhere('mother_phone', 'like', "%{$search}%")
                        ->orWhere('guardian_phone', 'like', "%{$search}%");
                });
            });

        $counts = (clone $approved)->toBase()
            ->selectRaw('COUNT(*) as approved')
            ->selectRaw("SUM(CASE WHEN conversion_status = 'converted' THEN 1 ELSE 0 END) as enrolled")
            ->selectRaw("SUM(CASE WHEN conversion_status = 'not_converted' AND result_status <> 'passed' THEN 1 ELSE 0 END) as without_pass")
            ->first();
        $stats = [
            'approved' => (int) $counts->approved,
            'enrolled' => (int) $counts->enrolled,
            'waiting' => (int) $counts->approved - (int) $counts->enrolled,
            'without_pass' => (int) $counts->without_pass,
        ];

        $applications = $approved
            ->with(['exam', 'schoolClass', 'approvedBy'])
            ->where('conversion_status', 'not_converted')
            ->orderByDesc('approved_at')
            ->latest()
            ->paginate(20)
            ->withQueryString();
        $classes = SchoolClass::where('status', 1)->orderBy('order')->get();
        $sessions = AcademicSession::orderByDesc('id')->get();
        $exams = AdmissionExam::orderByDesc('exam_date')->get(['id', 'name']);
        return view('pages.admissions.applications.approved', compact('applications', 'search', 'classId', 'sessionId', 'examId', 'stats', 'classes', 'sessions', 'exams'));
    }

    public function converted(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $classId = $request->integer('school_class_id');
        $sessionId = $request->integer('academic_session_id');
        $examId = $request->integer('exam_id');

        $converted = AdmissionApplication::query()
            ->where('conversion_status', 'converted')
            ->when($classId, fn ($query) => $query->where('school_class_id', $classId))
            ->when($sessionId, fn ($query) => $query->where('academic_session_id', $sessionId))
            ->when($examId, fn ($query) => $query->where('admission_exam_id', $examId))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('full_name_en', 'like', "%{$search}%")
                        ->orWhere('full_name_bn', 'like', "%{$search}%")
                        ->orWhere('father_phone', 'like', "%{$search}%")
                        ->orWhere('mother_phone', 'like', "%{$search}%")
                        ->orWhere('guardian_phone', 'like', "%{$search}%")
                        ->orWhereHas('convertedStudent', fn ($studentQuery) => $studentQuery->where('student_cid', 'like', "%{$search}%"));
                });
            });

        $stats = [
            'enrolled' => (clone $converted)->count(),
            'this_week' => (clone $converted)->whereHas('conversion', fn ($query) => $query->where('converted_at', '>=', now()->startOfWeek()))->count(),
        ];

        $applications = $converted
            ->with(['exam', 'schoolClass', 'conversion', 'convertedStudent.academicInformations.section'])
            ->orderByDesc(AdmissionConversion::select('converted_at')->whereColumn('admission_conversions.admission_application_id', 'admission_applications.id')->limit(1))
            ->latest()
            ->paginate(20)
            ->withQueryString();
        $classes = SchoolClass::where('status', 1)->orderBy('order')->get();
        $sessions = AcademicSession::orderByDesc('id')->get();
        $exams = AdmissionExam::orderByDesc('exam_date')->get(['id', 'name']);
        return view('pages.admissions.applications.converted', compact('applications', 'search', 'classId', 'sessionId', 'examId', 'stats', 'classes', 'sessions', 'exams'));
    }

    public function showApplication(AdmissionApplication $application)
    {
        $application->load(['exam', 'schoolClass', 'academicSession', 'payment', 'admitCard', 'reviews', 'convertedStudent']);
        $sections = Section::where('school_class_id', $application->school_class_id)->orderBy('name_en')->get();
        if ($application->convertedStudent) {
            $application->setAttribute('converted_student_id', $application->convertedStudent->student_cid);
        }
        return view('pages.admissions.applications.show', compact('application', 'sections'));
    }

    public function exams()
    {
        $exams = AdmissionExam::with(['academicSession', 'classSettings.schoolClass'])
            ->withCount(['applications', 'applications as paid_count' => fn ($query) => $query->where('payment_status', 'paid')])
            ->latest()
            ->get();
        return view('pages.admissions.exams.index', compact('exams'));
    }

    public function examDetails(AdmissionExam $exam)
    {
        $exam->load(['academicSession', 'classSettings.schoolClass']);
        $applications = $exam->applications()->with(['schoolClass', 'admitCard', 'payment'])->get();
        $totalApplications = $applications->count();
        $paidApplications = $applications->where('payment_status', 'paid')->count();
        $appearedStudents = $applications->filter(fn ($application) => $application->admitCard?->attendance_status === 'present')->count();
        $passedStudents = $applications->where('result_status', 'passed')->count();
        $failedStudents = $applications->where('result_status', 'failed')->count();
        $admittedStudents = $applications->where('conversion_status', 'converted')->count();
        $notAdmittedStudents = $applications->where('conversion_status', 'not_converted')->count();
        $pendingReview = $applications->where('review_status', 'pending')->count();
        $approvedAwaitingAdmission = $applications->where('review_status', 'approved')->where('conversion_status', 'not_converted')->count();
        $rejectedApplications = $applications->where('review_status', 'rejected')->count();
        $averageMarks = $applications->whereNotNull('total_marks')->avg('total_marks');
        $absentStudents = $applications->filter(fn ($application) => $application->admitCard?->attendance_status === 'absent')->count();
        $resultsIn = $passedStudents + $failedStudents;
        $marksPending = $applications->where('payment_status', 'paid')->where('result_status', 'not_entered')->count();
        $passedNotReviewed = $applications->where('result_status', 'passed')->where('review_status', 'pending')->count();
        $collectedAmount = $applications->sum(fn ($application) => (float) ($application->payment?->total_amount ?: $application->payment?->amount ?: 0));

        $classBreakdown = $applications->groupBy('school_class_id')->map(function ($classApplications) {
            return [
                'class' => $classApplications->first()?->schoolClass?->name_en ?? 'Unassigned',
                'total' => $classApplications->count(),
                'paid' => $classApplications->where('payment_status', 'paid')->count(),
                'appeared' => $classApplications->filter(fn ($application) => $application->admitCard?->attendance_status === 'present')->count(),
                'passed' => $classApplications->where('result_status', 'passed')->count(),
                'failed' => $classApplications->where('result_status', 'failed')->count(),
                'admitted' => $classApplications->where('conversion_status', 'converted')->count(),
                'school_class_id' => $classApplications->first()?->school_class_id,
            ];
        })->sortBy('class', SORT_NATURAL)->values();

        return view('pages.admissions.exams.details', compact(
            'exam', 'totalApplications', 'paidApplications', 'appearedStudents', 'passedStudents',
            'failedStudents', 'admittedStudents', 'notAdmittedStudents', 'pendingReview',
            'approvedAwaitingAdmission', 'rejectedApplications', 'averageMarks', 'collectedAmount', 'classBreakdown',
            'absentStudents', 'resultsIn', 'marksPending', 'passedNotReviewed'
        ));
    }

    public function createExam()
    {
        return view('pages.admissions.exams.form', ['exam' => null, 'sessions' => AcademicSession::orderByDesc('id')->get(), 'classes' => SchoolClass::where('status', 1)->orderBy('order')->get()]);
    }

    public function editExam(AdmissionExam $exam)
    {
        $exam->load('classSettings');
        return view('pages.admissions.exams.form', ['exam' => $exam, 'sessions' => AcademicSession::orderByDesc('id')->get(), 'classes' => SchoolClass::where('status', 1)->orderBy('order')->get()]);
    }

    public function storeExam(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:255', 'academic_session_id' => 'required|exists:academic_sessions,id', 'exam_date' => 'required|date', 'form_fee' => 'required|numeric|min:0.01', 'venue' => 'nullable|string|max:255', 'reporting_time' => 'nullable|string|max:100', 'instructions' => 'nullable|string', 'status' => 'nullable|boolean', 'total_marks' => 'required|array|min:1', 'total_marks.*' => 'required|integer|min:1', 'pass_marks' => 'required|array|min:1', 'pass_marks.*' => 'required|integer|min:0']);
        foreach ($data['pass_marks'] as $classId => $passMark) abort_if((float) $passMark > (float) ($data['total_marks'][$classId] ?? 0), 422, 'Pass mark cannot exceed total marks.');
        return DB::transaction(function () use ($data, $request) {
            if ($request->boolean('status')) AdmissionExam::where('status', true)->update(['status' => false]);
            $exam = AdmissionExam::create(array_merge(collect($data)->except('pass_marks')->toArray(), ['status' => $request->boolean('status'), 'created_by' => auth()->id()]));
            foreach ($data['pass_marks'] as $classId => $passMark) AdmissionExamClassSetting::create(['admission_exam_id' => $exam->id, 'school_class_id' => $classId, 'total_mark' => $data['total_marks'][$classId], 'pass_mark' => $passMark]);
            return redirect()->route('admissions.exams')->with('success', 'Admission exam created successfully.');
        });
    }

    public function toggleExam(AdmissionExam $exam)
    {
        DB::transaction(function () use ($exam) { AdmissionExam::where('status', true)->whereKeyNot($exam->id)->update(['status' => false]); $exam->update(['status' => ! $exam->status]); });
        return back()->with('success', 'Exam status updated.');
    }

    public function updateExam(Request $request, AdmissionExam $exam)
    {
        $data = $request->validate(['name' => 'required|string|max:255', 'academic_session_id' => 'required|exists:academic_sessions,id', 'exam_date' => 'required|date', 'form_fee' => 'required|numeric|min:0.01', 'venue' => 'nullable|string|max:255', 'reporting_time' => 'nullable|string|max:100', 'instructions' => 'nullable|string', 'status' => 'nullable|boolean', 'total_marks' => 'required|array|min:1', 'total_marks.*' => 'required|integer|min:1', 'pass_marks' => 'required|array|min:1', 'pass_marks.*' => 'required|integer|min:0']);
        foreach ($data['pass_marks'] as $classId => $passMark) abort_if((float) $passMark > (float) ($data['total_marks'][$classId] ?? 0), 422, 'Pass mark cannot exceed total marks.');
        DB::transaction(function () use ($data, $request, $exam) {
            if ($request->boolean('status')) AdmissionExam::where('status', true)->where('id', '!=', $exam->id)->update(['status' => false]);
            $exam->update(array_merge(collect($data)->except('pass_marks')->toArray(), ['status' => $request->boolean('status')]));
            foreach ($data['pass_marks'] as $classId => $passMark) AdmissionExamClassSetting::updateOrCreate(['admission_exam_id' => $exam->id, 'school_class_id' => $classId], ['total_mark' => $data['total_marks'][$classId], 'pass_mark' => $passMark]);
        });
        return redirect()->route('admissions.exams')->with('success', 'Admission exam updated successfully.');
    }

    public function deleteExam(AdmissionExam $exam)
    {
        abort_if($exam->applications()->exists(), 422, 'An exam with applications cannot be deleted.');
        $exam->delete();
        return back()->with('success', 'Admission exam deleted.');
    }

    public function collectPayment(Request $request, AdmissionApplication $application)
    {
        abort_if($application->payment_status === 'paid', 422, 'This application has already been paid.');
        $application->loadMissing('exam');

        $data = $request->validate([
            'discount_amount' => 'nullable|integer|min:0|max:' . (int) floor((float) ($application->exam?->form_fee ?? 0)),
            'payment_reference' => 'nullable|string|max:255',
            'remarks' => 'nullable|string|max:1000',
        ]);
        $grossAmount = round((float) ($application->exam?->form_fee ?? 0), 2);
        abort_if($grossAmount <= 0, 422, 'Admission form fee is not configured.');
        $discountAmount = (int) ($data['discount_amount'] ?? 0);
        $amount = round($grossAmount - $discountAmount, 2);

        $cash = HandCash::where('is_active', true)->first();
        if (! $cash) {
            return back()->withErrors(['payment' => 'No active Hand Cash account. Create one under Accounts → Hand Cash first.']);
        }

        DB::transaction(function () use ($application, $data, $grossAmount, $discountAmount, $amount, $cash) {
            $category = IncomeCategory::firstOrCreate(
                ['slug' => 'admission-form'],
                ['name' => 'Admission Form', 'is_active' => true]
            );
            $income = Income::create([
                'income_category_id' => $category->id,
                'title' => 'Admission form payment - ' . $application->application_number,
                'amount' => $amount,
                'income_date' => now()->format('Y-m-d'),
                'payment_method' => 'Cash',
                'reference_no' => $data['payment_reference'] ?? null,
                'description' => $data['remarks'] ?? null,
                'recorded_by' => auth()->id(),
                'account_type' => HandCash::class,
                'account_id' => $cash->id,
            ]);

            Transaction::create([
                'reference_no' => Transaction::generateReference(),
                'type' => 'income',
                'income_category_id' => $category->id,
                'amount' => $amount,
                'description' => $data['remarks'] ?? 'Admission form payment.',
                'transaction_date' => now()->format('Y-m-d'),
                'payment_method' => 'Cash',
                'reference_note' => $data['payment_reference'] ?? null,
                'transactionable_type' => Income::class,
                'transactionable_id' => $income->id,
                'recorded_by' => auth()->id(),
            ]);

            JournalService::postSafe(
                now()->toDateString(),
                $income->title,
                [
                    ['account_id' => Account::resolveForSource(HandCash::class, $cash->id), 'debit' => $amount, 'credit' => 0],
                    ['account_id' => Account::resolveForSource(IncomeCategory::class, $category->id), 'debit' => 0, 'credit' => $amount],
                ],
                Income::class,
                $income->id,
                auth()->id()
            );

            $application->payment()->updateOrCreate([], [
                'amount' => $amount,
                'gross_amount' => $grossAmount,
                'discount_amount' => $discountAmount,
                'total_amount' => $amount,
                'payment_method' => 'Cash',
                'payment_reference' => $data['payment_reference'] ?? null,
                'status' => 'paid',
                'paid_at' => now(),
                'verified_by' => auth()->id(),
                'verified_at' => now(),
                'remarks' => $data['remarks'] ?? null,
            ]);
            $application->update(['payment_status' => 'paid']);
        });

        return back()->with('success', 'Admission form payment collected and recorded as income.');
    }

    public function marks(Request $request, AdmissionExam $exam)
    {
        $classSettings = $exam->classSettings()->with('schoolClass')->get();
        $classIds = $classSettings->pluck('school_class_id');
        $classStats = $exam->applications()
            ->where('payment_status', 'paid')
            ->whereIn('school_class_id', $classIds)
            // Absent applicants have no marks, but they are done, so they count as marked.
            ->selectRaw("school_class_id, COUNT(*) as applicants_count, SUM(CASE WHEN total_marks IS NOT NULL OR EXISTS (SELECT 1 FROM admission_admit_cards WHERE admission_admit_cards.admission_application_id = admission_applications.id AND admission_admit_cards.attendance_status = 'absent') THEN 1 ELSE 0 END) as marked_count")
            ->groupBy('school_class_id')
            ->get()
            ->keyBy('school_class_id');

        // Classes are tabs on the page. Without a choice, open the first class that still has marks to enter,
        // else the first class with applicants, else the first class.
        $selectedClassId = $request->integer('school_class_id') ?: (
            $classSettings->first(fn ($setting) => ($stats = $classStats->get($setting->school_class_id)) && $stats->marked_count < $stats->applicants_count)
            ?? $classSettings->first(fn ($setting) => $classStats->get($setting->school_class_id)?->applicants_count > 0)
            ?? $classSettings->first()
        )?->school_class_id;
        abort_if($selectedClassId && ! $classIds->contains($selectedClassId), 404);

        $applications = collect();
        $selectedClass = null;
        $selectedSetting = null;
        if ($selectedClassId) {
            $selectedSetting = $classSettings->firstWhere('school_class_id', $selectedClassId);
            $selectedClass = $selectedSetting?->schoolClass;
            $applications = $exam->applications()
                ->with(['schoolClass', 'admitCard'])
                ->where('payment_status', 'paid')
                ->where('school_class_id', $selectedClassId)
                ->latest()
                ->get();
        }

        return view('pages.admissions.results.marks', compact(
            'exam', 'classSettings', 'classStats', 'applications', 'selectedClass', 'selectedClassId', 'selectedSetting'
        ));
    }

    public function storeMarks(Request $request, AdmissionApplication $application)
    {
        $data = $request->validate(['total_marks' => 'required|numeric|min:0']);
        $setting = AdmissionExamClassSetting::where('admission_exam_id', $application->admission_exam_id)->where('school_class_id', $application->school_class_id)->first();
        $passMark = $setting?->pass_mark;
        $totalMark = (float) ($setting?->total_mark ?? 100);
        abort_if($passMark === null, 422, 'No pass mark is configured for this class.');
        abort_if((float) $data['total_marks'] > $totalMark, 422, 'Marks cannot exceed the configured total marks.');
        $application->update(['total_marks' => $data['total_marks'], 'pass_mark_snapshot' => $passMark, 'result_status' => (float) $data['total_marks'] >= (float) $passMark ? 'passed' : 'failed']);
        $this->ensureAdmitCard($application)->update(['attendance_status' => 'present']);
        return back()->with('success', 'Marks saved.');
    }

    public function storeMarksBatch(Request $request, AdmissionExam $exam)
    {
        $data = $request->validate([
            'school_class_id' => 'required|integer',
            'marks' => 'nullable|array',
            'marks.*' => 'nullable|integer|min:0',
            'absent' => 'nullable|array',
            'absent.*' => 'integer',
        ]);
        $setting = $exam->classSettings()->where('school_class_id', $data['school_class_id'])->firstOrFail();
        $totalMark = (int) ($setting->total_mark ?? 100);
        $marks = $data['marks'] ?? [];
        $absentIds = array_map('intval', $data['absent'] ?? []);
        // The browser disables (and so does not submit) the marks input of a row ticked Absent.
        $applicationIds = array_values(array_unique(array_merge(array_map('intval', array_keys($marks)), $absentIds)));

        DB::transaction(function () use ($exam, $data, $setting, $totalMark, $marks, $absentIds, $applicationIds) {
            $applications = $exam->applications()
                ->with('admitCard')
                ->where('payment_status', 'paid')
                ->where('school_class_id', $data['school_class_id'])
                ->whereIn('id', $applicationIds)
                ->get()
                ->keyBy('id');
            abort_unless($applications->count() === count($applicationIds), 422, 'One or more applications do not belong to this exam class.');

            foreach ($applicationIds as $applicationId) {
                $application = $applications->get($applicationId);
                $isAbsent = in_array($applicationId, $absentIds, true);
                $mark = $isAbsent ? null : ($marks[$applicationId] ?? null);
                abort_if($mark !== null && (int) $mark > $totalMark, 422, 'Marks cannot exceed the configured total marks.');

                $application->update(match (true) {
                    // Absent applicants did not sit the exam, so they cannot pass it.
                    $isAbsent => ['total_marks' => null, 'pass_mark_snapshot' => $setting->pass_mark, 'result_status' => 'failed'],
                    $mark === null => ['total_marks' => null, 'pass_mark_snapshot' => null, 'result_status' => 'not_entered'],
                    default => [
                        'total_marks' => $mark,
                        'pass_mark_snapshot' => $setting->pass_mark,
                        'result_status' => (int) $mark >= (int) $setting->pass_mark ? 'passed' : 'failed',
                    ],
                });

                $attendance = $isAbsent ? 'absent' : ($mark !== null ? 'present' : 'not_marked');
                // Only create a card when there is attendance to record; untouched rows stay as they are.
                if ($application->admitCard || $attendance !== 'not_marked') {
                    $this->ensureAdmitCard($application)->update(['attendance_status' => $attendance]);
                }
            }
        });

        return back()->with('success', 'All marks saved successfully.');
    }

    public function results(Request $request)
    {
        $classId = $request->integer('school_class_id');
        $sessionId = $request->integer('academic_session_id');
        $examId = $request->integer('exam_id');
        $search = trim((string) $request->input('search', ''));
        $review = in_array($request->input('review'), ['pending', 'approved', 'rejected'], true) ? $request->input('review') : '';
        $resultStatus = in_array($request->input('result_status'), ['passed', 'failed'], true) ? $request->input('result_status') : '';

        // Rank the whole filtered list first, so a Passed/Failed tab keeps each applicant's merit position.
        $ranked = $this->resultsQuery($request, withResultFilter: false)
            ->with(['exam.classSettings', 'schoolClass', 'academicSession', 'admitCard'])
            ->orderByDesc('total_marks')
            ->orderBy('id')
            ->get()
            ->values()
            ->each(function ($application, $index) {
                $application->merit_rank = $index + 1;
                $application->full_mark = $application->exam?->classSettings->firstWhere('school_class_id', $application->school_class_id)?->total_mark;
            });

        $stats = [
            'all' => $ranked->count(),
            'passed' => $ranked->where('result_status', 'passed')->count(),
            'failed' => $ranked->where('result_status', 'failed')->count(),
            'not_reviewed' => $ranked->where('review_status', 'pending')->count(),
            'average' => $ranked->whereNotNull('total_marks')->avg('total_marks'),
        ];
        $applications = $resultStatus !== '' ? $ranked->where('result_status', $resultStatus)->values() : $ranked;

        $classes = SchoolClass::where('status', 1)->orderBy('order')->get();
        $sessions = AcademicSession::orderByDesc('id')->get();
        $exams = AdmissionExam::orderByDesc('exam_date')->get(['id', 'name']);
        $resultColumnOptions = $this->resultColumnOptions();
        $selectedColumns = $this->resolveResultColumns($request, $resultColumnOptions);
        return view('pages.admissions.results.index', compact('applications', 'stats', 'classes', 'sessions', 'exams', 'classId', 'sessionId', 'examId', 'search', 'review', 'resultStatus', 'resultColumnOptions', 'selectedColumns'));
    }

    public function resultsPdf(Request $request)
    {
        $applications = $this->resultsQuery($request)
            ->with(['exam', 'schoolClass', 'academicSession', 'admitCard'])
            ->orderByDesc('total_marks')
            ->orderBy('id')
            ->get();
        $filters = [
            'class' => $request->integer('school_class_id') ? SchoolClass::find($request->integer('school_class_id'))?->name_en : 'All classes',
            'session' => $request->integer('academic_session_id') ? AcademicSession::find($request->integer('academic_session_id'))?->name_en : 'All sessions',
            'status' => in_array($request->input('result_status'), ['passed', 'failed']) ? ucfirst($request->input('result_status')) : 'All results',
        ];
        $resultColumnOptions = $this->resultColumnOptions();
        $selectedColumns = $this->resolveResultColumns($request, $resultColumnOptions);
        $pdf = new Mpdf(['format' => 'A4', 'margin_top' => 12, 'margin_bottom' => 12, 'margin_left' => 10, 'margin_right' => 10]);
        $pdf->WriteHTML(view('pages.admissions.results.pdf', compact('applications', 'filters', 'resultColumnOptions', 'selectedColumns'))->render());

        return response($pdf->Output('', 'S'))
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'attachment; filename="admission-results-' . now()->format('Ymd-His') . '.pdf"');
    }

    private function resultsQuery(Request $request, bool $withResultFilter = true)
    {
        $classId = $request->integer('school_class_id');
        $sessionId = $request->integer('academic_session_id');
        $examId = $request->integer('exam_id');
        $search = trim((string) $request->input('search', ''));
        $review = (string) $request->input('review', '');
        $resultStatus = $withResultFilter ? trim((string) $request->input('result_status', '')) : '';

        return AdmissionApplication::query()
            ->where(fn ($query) => $query
                ->whereNotNull('total_marks')
                // Absent applicants have no marks but still need to be reviewed.
                ->orWhereHas('admitCard', fn ($card) => $card->where('attendance_status', 'absent')))
            ->when($classId, fn ($query) => $query->where('school_class_id', $classId))
            ->when($sessionId, fn ($query) => $query->where('academic_session_id', $sessionId))
            ->when($examId, fn ($query) => $query->where('admission_exam_id', $examId))
            ->when(in_array($review, ['pending', 'approved', 'rejected'], true), fn ($query) => $query->where('review_status', $review))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('full_name_en', 'like', "%{$search}%")
                        ->orWhere('full_name_bn', 'like', "%{$search}%")
                        ->orWhere('application_number', 'like', "%{$search}%");
                });
            })
            ->when(in_array($resultStatus, ['passed', 'failed']), fn ($query) => $query->where('result_status', $resultStatus));
    }

    private function resultColumnOptions(): array
    {
        return [
            'applicant' => 'Applicant',
            'class' => 'Class',
            'session' => 'Session',
            'total_mark' => 'Total mark',
            'pass_mark' => 'Pass mark',
            'status' => 'Status',
        ];
    }

    private function resolveResultColumns(Request $request, array $options): array
    {
        if (! $request->has('columns')) {
            return array_keys($options);
        }

        $selected = array_values(array_intersect((array) $request->input('columns', []), array_keys($options)));
        return $selected ?: array_keys($options);
    }

    public function review(Request $request, AdmissionApplication $application)
    {
        $data = $request->validate(['decision' => 'required|in:approved,rejected,pending', 'notes' => 'nullable|string']);
        if ($data['decision'] === 'approved') {
            $this->ensureApprovable(collect([$application]), $data['notes'] ?? null, bulk: false);
        }
        $application->update(['review_status' => $data['decision'], 'approved_by' => $data['decision'] === 'approved' ? auth()->id() : null, 'approved_at' => $data['decision'] === 'approved' ? now() : null, 'admin_notes' => $data['notes'] ?? null]);
        $application->reviews()->create(['decision' => $data['decision'], 'notes' => $data['notes'] ?? null, 'reviewed_by' => auth()->id(), 'reviewed_at' => now()]);
        return back()->with('success', 'Application review updated.');
    }

    public function bulkReview(Request $request)
    {
        $data = $request->validate([
            'application_ids' => 'required|array|min:1',
            'application_ids.*' => 'integer|exists:admission_applications,id',
            'decision' => 'required|in:approved,rejected,pending',
            'notes' => 'nullable|string',
        ]);

        DB::transaction(function () use ($data, $request) {
            $applications = $this->resultsQuery($request)
                ->whereIn('id', $data['application_ids'])
                ->lockForUpdate()
                ->get();

            abort_if($applications->count() !== count(array_unique($data['application_ids'])), 422, 'One or more selected applications are outside the current result filters.');

            $approved = $data['decision'] === 'approved';
            if ($approved) {
                // Throwing here rolls back the whole batch: either every selected applicant is approved or none is.
                $this->ensureApprovable($applications, $data['notes'] ?? null, bulk: true);
            }
            foreach ($applications as $application) {
                $application->update([
                    'review_status' => $data['decision'],
                    'approved_by' => $approved ? auth()->id() : null,
                    'approved_at' => $approved ? now() : null,
                    'admin_notes' => $data['notes'] ?? null,
                ]);
                $application->reviews()->create([
                    'decision' => $data['decision'],
                    'notes' => $data['notes'] ?? null,
                    'reviewed_by' => auth()->id(),
                    'reviewed_at' => now(),
                ]);
            }
        });

        return back()->with('success', count($data['application_ids']) . ' applications marked ' . ucfirst($data['decision']) . '.');
    }

    /**
     * Approval rules: the form fee must be paid. An applicant who has not passed the
     * exam (failed, absent or not yet marked) may still be approved as a special case,
     * but only with a written reason so the exception is on record.
     *
     * @param  \Illuminate\Support\Collection<int, AdmissionApplication>  $applications
     *
     * @throws ValidationException
     */
    private function ensureApprovable(Collection $applications, ?string $notes, bool $bulk): void
    {
        $unpaid = $applications->filter(fn (AdmissionApplication $application) => $application->payment_status !== 'paid');
        $needsReason = blank($notes)
            ? $applications->filter(fn (AdmissionApplication $application) => $application->payment_status === 'paid' && $application->result_status !== 'passed')
            : collect();

        $numbers = fn (Collection $items) => $items->pluck('application_number')->sort()->implode(', ');
        $messages = [];

        if ($unpaid->isNotEmpty()) {
            $messages['decision'] = $bulk
                ? "Cannot approve: payment not received for {$numbers($unpaid)}. Untick them and try again."
                : 'Cannot approve: payment not received. Collect the form fee first.';
        }
        if ($needsReason->isNotEmpty()) {
            $messages['notes'] = $bulk
                ? "{$numbers($needsReason)} did not pass the admission exam. Write the reason in Admin notes to approve."
                : 'This applicant did not pass the admission exam. Write the reason in Admin notes to approve.';
        }

        if ($messages) {
            throw ValidationException::withMessages($messages);
        }
    }

    public function convert(AdmissionApplication $application, AdmissionConversionService $service)
    {
        $data = request()->validate(['section_id' => 'required|integer|exists:sections,id']);
        abort_unless(Section::whereKey($data['section_id'])->where('school_class_id', $application->school_class_id)->exists(), 422, 'The selected section does not belong to this student class.');
        $service->convert($application, auth()->id(), (int) $data['section_id']);
        return back()->with('success', 'Application proceeded to admission successfully.');
    }

    public function admitCards(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $classId = $request->integer('school_class_id');
        $examId = $request->integer('exam_id');
        $sessionId = $request->integer('academic_session_id');
        $card = in_array($request->input('card'), ['printed', 'not_printed'], true) ? $request->input('card') : null;
        $printed = fn ($query) => $query->whereNotNull('printed_at');

        // Only applicants whose form fee is verified can get an admit card.
        $eligible = AdmissionApplication::query()
            ->where('payment_status', 'paid')
            ->when($classId, fn ($query) => $query->where('school_class_id', $classId))
            ->when($examId, fn ($query) => $query->where('admission_exam_id', $examId))
            ->when($sessionId, fn ($query) => $query->where('academic_session_id', $sessionId))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('full_name_en', 'like', "%{$search}%")
                        ->orWhere('full_name_bn', 'like', "%{$search}%")
                        ->orWhere('application_number', 'like', "%{$search}%")
                        ->orWhere('father_phone', 'like', "%{$search}%")
                        ->orWhere('mother_phone', 'like', "%{$search}%")
                        ->orWhere('guardian_phone', 'like', "%{$search}%");
                });
            });

        $total = (clone $eligible)->count();
        $printedCount = (clone $eligible)->whereHas('admitCard', $printed)->count();
        $stats = ['paid' => $total, 'printed' => $printedCount, 'not_printed' => $total - $printedCount];

        $applications = $eligible
            ->with(['exam', 'academicSession', 'schoolClass', 'admitCard'])
            ->when($card === 'printed', fn ($query) => $query->whereHas('admitCard', $printed))
            ->when($card === 'not_printed', fn ($query) => $query->whereDoesntHave('admitCard', $printed))
            ->latest()
            ->paginate(20)
            ->withQueryString();
        $classes = SchoolClass::where('status', 1)->orderBy('order')->get();
        $exams = AdmissionExam::orderByDesc('exam_date')->get(['id', 'name']);
        $sessions = AcademicSession::orderByDesc('id')->get();
        return view('pages.admissions.admit-cards.index', compact('applications', 'classes', 'exams', 'sessions', 'classId', 'examId', 'sessionId', 'search', 'card', 'stats'));
    }

    public function generateAdmitCard(AdmissionApplication $application)
    {
        abort_unless($application->payment_status === 'paid', 422, 'Payment must be verified first.');
        $card = $this->ensureAdmitCard($application);
        $card->update(['generated_at' => now(), 'generated_by' => auth()->id()]);
        return back()->with('success', 'Admit card generated.');
    }

    public function admitCardPdf(AdmissionApplication $application)
    {
        abort_unless($application->payment_status === 'paid', 403);
        // The public signed link uses this too; only staff prints count as printed.
        $pdf = $this->admitCardsDocument(collect([$application]), request()->routeIs('admissions.*'));
        return response($pdf->Output('', 'S'))->header('Content-Type', 'application/pdf')->header('Content-Disposition', 'attachment; filename="admit-card-' . $application->application_number . '.pdf"');
    }

    /** Several admit cards in one PDF, one per page (the "Print selected" button on the admit card list). */
    public function admitCardsPdf(Request $request)
    {
        $ids = $request->validate([
            'ids' => 'required|array|min:1|max:200',
            'ids.*' => 'integer',
        ])['ids'];
        $applications = AdmissionApplication::whereIn('id', $ids)->where('payment_status', 'paid')->orderBy('school_class_id')->orderBy('id')->get();
        abort_if($applications->isEmpty(), 404);
        $pdf = $this->admitCardsDocument($applications, true);
        return response($pdf->Output('', 'S'))->header('Content-Type', 'application/pdf')->header('Content-Disposition', 'attachment; filename="admit-cards-' . now()->format('Ymd-His') . '.pdf"');
    }

    private function admitCardsDocument(Collection $applications, bool $markPrinted): Mpdf
    {
        $pdf = new Mpdf(['format' => 'A4', 'margin_top' => 12, 'margin_bottom' => 12, 'margin_left' => 12, 'margin_right' => 12]);
        foreach ($applications->values() as $index => $application) {
            $application->load(['exam', 'schoolClass', 'academicSession', 'admitCard']);
            $application->setRelation('admitCard', $this->prepareAdmitCard($application, $markPrinted));
            $qrDataUri = $this->applicationQrDataUri($this->applicationQrUrl($application));
            if ($index > 0) {
                $pdf->AddPage();
            }
            $pdf->WriteHTML(view('pages.admissions.admit-cards.pdf', compact('application', 'qrDataUri'))->render());
        }
        return $pdf;
    }

    /** Create the admit card if needed, give it a roll number and candidate ID, and optionally record the print. */
    private function prepareAdmitCard(AdmissionApplication $application, bool $markPrinted): AdmissionAdmitCard
    {
        return DB::transaction(function () use ($application, $markPrinted) {
            $card = $this->ensureAdmitCard($application);

            if (! $card->roll_number || ! $card->candidate_id) {
                $rolls = StudentAcademicInformation::where('academic_session_id', $application->academic_session_id)
                    ->where('school_class_id', $application->school_class_id)
                    ->lockForUpdate()
                    ->pluck('roll');
                $admitCardRolls = AdmissionAdmitCard::whereHas('application', function ($query) use ($application) {
                    $query->where('academic_session_id', $application->academic_session_id)
                        ->where('school_class_id', $application->school_class_id);
                })->whereNotNull('roll_number')->lockForUpdate()->pluck('roll_number');
                $nextRoll = max(
                    $rolls->filter(fn ($roll) => is_numeric($roll))->map(fn ($roll) => (int) $roll)->max() ?? 0,
                    $admitCardRolls->filter(fn ($roll) => is_numeric($roll))->map(fn ($roll) => (int) $roll)->max() ?? 0
                ) + 1;

                $card->update([
                    'roll_number' => (string) $nextRoll,
                    'candidate_id' => 'ADM-' . now()->format('Y') . '-' . str_pad((string) $card->id, 6, '0', STR_PAD_LEFT),
                    'generated_at' => $card->generated_at ?? now(),
                    'generated_by' => $card->generated_by ?? auth()->id(),
                ]);
            }

            // Remember the latest staff print, so the admit card list can show what is still to print.
            if ($markPrinted) {
                $card->update(['printed_at' => now()]);
            }

            return $card->fresh();
        });
    }

    /** Fetch the application's admit card (locked when inside a transaction), creating it if needed. */
    private function ensureAdmitCard(AdmissionApplication $application): AdmissionAdmitCard
    {
        return AdmissionAdmitCard::where('admission_application_id', $application->id)->lockForUpdate()->first()
            ?? AdmissionAdmitCard::create([
                'admission_application_id' => $application->id,
                'admit_card_number' => 'ADM-' . now()->format('Y') . '-' . str_pad((string) $application->id, 6, '0', STR_PAD_LEFT),
            ]);
    }

    public function applicationPdf(AdmissionApplication $application)
    {
        $application->load(['exam', 'schoolClass', 'academicSession']);
        $qrDataUri = $this->applicationQrDataUri($this->applicationQrUrl($application));
        $pdf = new Mpdf(['format' => 'A4', 'margin_top' => 12, 'margin_bottom' => 12, 'margin_left' => 12, 'margin_right' => 12]);
        $pdf->WriteHTML(view('pages.admissions.applications.pdf', compact('application', 'qrDataUri'))->render());
        return response($pdf->Output('', 'S'))->header('Content-Type', 'application/pdf')->header('Content-Disposition', 'attachment; filename="application-' . $application->application_number . '.pdf"');
    }

    /** @return array{districts: \Illuminate\Support\Collection, policeStations: \Illuminate\Support\Collection, postOffices: \Illuminate\Support\Collection} */
    private function publicFormAddressRows(array $draftData): array
    {
        $options = \App\Support\AddressOptions::forSelections(
            \App\Support\AddressOptions::selectionsFrom(['present', 'permanent'], $draftData),
            'name'
        );

        $merge = fn (string $key) => collect($options)->pluck($key)->flatten(1)->unique('id')->values();

        return [
            'districts' => $merge('districts'),
            'policeStations' => $merge('policeStations'),
            'postOffices' => $merge('postOffices'),
        ];
    }

    public function publicForm(Request $request)
    {
        $draft = null;
        $student = null;
        $draftToken = trim((string) $request->input('draft', ''));
        if ($draftToken !== '') {
            $draft = $this->findActiveDraft($draftToken);
            $student = new Student();
            $student->fill($draft->applicant_data);
        }
        return view('admissions.public.form', [
            'exam' => AdmissionExam::with('classSettings.schoolClass')->where('status', true)->latest()->first(),
            'academicSessions' => AcademicSession::all(),
            'classes' => SchoolClass::where('status', 1)->orderBy('order')->get(),
            'sections' => Section::orderBy('name_en')->get(),
            'groups' => Group::orderBy('name_en')->get(),
            'divisions' => Division::orderBy('name')->get(),
            // The view keeps only the rows under each chosen parent, so load just those (old input, then the draft).
            ...$this->publicFormAddressRows($draft?->applicant_data ?? []),
            'professions' => Profession::orderBy('name')->get(),
            'feeSets' => FeeSet::all(),
            'nextStudentCid' => Student::generateNextCid(),
            'draft' => $draft,
            'draftToken' => $draftToken,
            'student' => $student,
        ]);
    }

    public function publicStore(Request $request)
    {
        $exam = AdmissionExam::with('classSettings')->where('status', true)->latest()->firstOrFail();
        $dateOfBirth = trim((string) $request->input('date_of_birth', ''));
        if (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $dateOfBirth)) {
            try {
                $request->merge(['date_of_birth' => Carbon::createFromFormat('d/m/Y', $dateOfBirth)->format('Y-m-d')]);
            } catch (\Throwable) {
                // Keep the original value so Laravel returns its normal date validation error.
            }
        }
        $data = $request->validate([
            'academic_session_id' => 'nullable|exists:academic_sessions,id', 'school_class_id' => 'required|exists:school_classes,id', 'section_id' => 'nullable|exists:sections,id', 'group_id' => 'nullable|exists:groups,id',
            'full_name_en' => 'required|string|max:255', 'full_name_bn' => 'nullable|string|max:255', 'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:' . \App\Rules\MaxImageSize::KB], 'date_of_birth' => 'nullable|date', 'birth_certificate_number' => 'nullable|string|max:255', 'gender' => 'required|integer|in:1,2', 'religion' => 'required|integer|in:1,2,3,4', 'blood_group' => 'nullable|integer', 'disable' => 'nullable|boolean',
            'father_name' => 'required|string|max:255', 'father_nid_number' => 'nullable|string|max:255', 'fathers_profession_id' => 'nullable|exists:professions,id', 'father_phone' => 'nullable|string|required_without:mother_phone|max:50', 'father_email' => 'nullable|email|max:255', 'mother_name' => 'required|string|max:255', 'mother_nid_number' => 'nullable|string|max:255', 'mothers_profession_id' => 'nullable|exists:professions,id', 'mother_phone' => 'nullable|string|required_without:father_phone|max:50', 'mother_email' => 'nullable|email|max:255', 'annual_income' => 'nullable|string|max:255',
            'present_address' => 'nullable|string', 'present_division_id' => 'nullable|exists:divisions,id', 'present_district_id' => 'nullable|exists:districts,id', 'present_police_station_id' => 'nullable|exists:police_stations,id', 'present_post_office_id' => 'nullable|exists:post_offices,id', 'permanent_address' => 'nullable|string', 'permanent_division_id' => 'nullable|exists:divisions,id', 'permanent_district_id' => 'nullable|exists:districts,id', 'permanent_police_station_id' => 'nullable|exists:police_stations,id', 'permanent_post_office_id' => 'nullable|exists:post_offices,id',
            'guardian_type' => 'nullable|integer|in:1,2,3', 'guardian_name' => 'nullable|required_if:guardian_type,3|string|max:255', 'guardian_relation' => 'nullable|required_if:guardian_type,3|string|max:255', 'guardian_profession_id' => 'nullable|exists:professions,id', 'guardian_address' => 'nullable|string', 'guardian_phone' => 'nullable|required_if:guardian_type,3|string|max:50', 'guardian_email' => 'nullable|email|max:255', 'previous_school' => 'nullable|string|max:255', 'previous_class_appeared' => 'nullable|string|max:255', 'tc_number' => 'nullable|string|max:255',
        ], [
            'father_phone.required_without' => 'Enter either the father or mother phone number.',
            'mother_phone.required_without' => 'Enter either the father or mother phone number.',
            'guardian_name.required_if' => 'Guardian name is required when guardian is Other.',
            'guardian_relation.required_if' => 'Guardian relationship is required when guardian is Other.',
            'guardian_phone.required_if' => 'Guardian phone is required when guardian is Other.',
        ]);
        if (!empty($data['date_of_birth'])) {
            $data['date_of_birth'] = preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $data['date_of_birth'])
                ? Carbon::createFromFormat('d/m/Y', $data['date_of_birth'])->format('Y-m-d')
                : Carbon::parse($data['date_of_birth'])->format('Y-m-d');
        }
        abort_unless($exam->classSettings->contains('school_class_id', (int) $data['school_class_id']), 422, 'This class is not configured for the active exam.');
        if ($request->hasFile('image')) {
            $image = $request->file('image');
            $filename = time() . '_' . Str::random(12) . '.' . $image->extension();
            $image->move(public_path('uploads/admission-drafts'), $filename);
            $data['image'] = 'uploads/admission-drafts/' . $filename;
        }
        $data['academic_session_id'] = $exam->academic_session_id;
        $draftToken = trim((string) $request->input('draft_token', ''));
        if ($draftToken !== '') {
            $draft = $this->findActiveDraft($draftToken);
            abort_unless($draft->admission_exam_id === $exam->id, 422, 'This draft belongs to another admission exam.');
            // Editing a draft without choosing a new photo keeps the photo it already has.
            if (! $request->hasFile('image') && $draft->image_path && file_exists(public_path($draft->image_path))) {
                $data['image'] = $draft->image_path;
            }
            if ($draft->image_path && $draft->image_path !== ($data['image'] ?? null) && file_exists(public_path($draft->image_path))) {
                unlink(public_path($draft->image_path));
            }
            $draft->update(['applicant_data' => $data, 'school_class_id' => $data['school_class_id'], 'image_path' => $data['image'] ?? null, 'expires_at' => now()->addHours(24)]);
            return redirect()->route('public.admission.preview', $draftToken);
        }
        $token = Str::random(64);
        AdmissionApplicationDraft::create([
            'token_hash' => hash('sha256', $token),
            'admission_exam_id' => $exam->id,
            'academic_session_id' => $exam->academic_session_id,
            'school_class_id' => $data['school_class_id'],
            'applicant_data' => $data,
            'image_path' => $data['image'] ?? null,
            'expires_at' => now()->addHours(24),
        ]);

        return redirect()->route('public.admission.preview', $token);
    }

    public function publicPreview(string $token)
    {
        $draft = $this->findActiveDraft($token);
        $draft->load(['exam', 'schoolClass']);
        return view('admissions.public.preview', compact('draft', 'token'));
    }

    public function publicConfirm(string $token)
    {
        $application = DB::transaction(function () use ($token) {
            $draft = AdmissionApplicationDraft::where('token_hash', hash('sha256', $token))->lockForUpdate()->firstOrFail();
            abort_if($draft->confirmed_at || $draft->expires_at->isPast(), 410, 'This application review has expired.');
            $draft->load('exam');
            $data = $draft->applicant_data;
            $imagePath = $draft->image_path;
            if ($imagePath && file_exists(public_path($imagePath))) {
                $permanentPath = 'uploads/students/' . basename($imagePath);
                if (! is_dir(public_path('uploads/students'))) mkdir(public_path('uploads/students'), 0755, true);
                rename(public_path($imagePath), public_path($permanentPath));
                $data['image'] = $permanentPath;
            }
            $number = $this->generateApplicationNumber($draft->exam);
            $application = AdmissionApplication::create($this->applicationAttributes($draft->exam, $data, $number));
            $application->payment()->create(['amount' => (float) $draft->exam->form_fee, 'status' => 'pending']);
            $draft->update(['confirmed_at' => now()]);
            return $application;
        });

        $data = $application->applicant_data ?? [];
        $phone = match ((int) ($data['guardian_type'] ?? 1)) {
            2 => $data['mother_phone'] ?? $data['father_phone'] ?? $data['guardian_phone'] ?? null,
            3 => $data['guardian_phone'] ?? $data['father_phone'] ?? $data['mother_phone'] ?? null,
            default => $data['father_phone'] ?? $data['mother_phone'] ?? $data['guardian_phone'] ?? null,
        };

        // The status page shows its "Application submitted" view once, right after confirming.
        return redirect()->route('public.admission.search', [
            'application_number' => $application->application_number,
            'phone' => $phone,
        ])->with('admission_confirmed_id', $application->id);
    }

    public function publicConfirmation()
    {
        $applicationId = session('confirmed_application_id');
        abort_unless($applicationId, 404);
        $application = AdmissionApplication::with(['exam', 'schoolClass', 'payment', 'admitCard'])->findOrFail($applicationId);

        return view('admissions.public.search', [
            'application' => $application,
            'searchTerm' => $application->application_number,
            'phone' => '',
            'searchErrors' => null,
            'confirmation' => true,
            'links' => $this->publicLinks($application),
        ]);
    }

    private function findActiveDraft(string $token): AdmissionApplicationDraft
    {
        $draft = AdmissionApplicationDraft::where('token_hash', hash('sha256', $token))->firstOrFail();
        abort_if($draft->confirmed_at || $draft->expires_at->isPast(), 410, 'This application review has expired.');
        return $draft;
    }

    private function generateApplicationNumber(AdmissionExam $exam): string
    {
        $lockedExam = AdmissionExam::whereKey($exam->id)->lockForUpdate()->firstOrFail();
        $lastNumber = AdmissionApplication::where('admission_exam_id', $exam->id)
            ->where('academic_session_id', $exam->academic_session_id)
            ->pluck('application_number')
            ->filter(fn ($value) => preg_match('/^\d{4}$/', (string) $value))
            ->map(fn ($value) => (int) $value)
            ->max() ?? 0;
        $nextNumber = max((int) $lockedExam->application_sequence, $lastNumber) + 1;
        abort_if($nextNumber > 9999, 422, 'The application number limit for this exam has been reached.');
        $lockedExam->update(['application_sequence' => $nextNumber]);
        return str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }

    private function applicationAttributes(AdmissionExam $exam, array $data, string $number): array
    {
        return ['admission_exam_id' => $exam->id, 'application_number' => $number, 'application_no' => $number, 'academic_session_id' => $exam->academic_session_id, 'school_class_id' => $data['school_class_id'], 'class_id' => $data['school_class_id'], 'applicant_data' => $data, 'full_name_en' => $data['full_name_en'], 'full_name_bn' => $data['full_name_bn'] ?? null, 'date_of_birth' => $data['date_of_birth'] ?? null, 'sex' => $data['gender'] == 1 ? 'male' : 'female', 'gender' => $data['gender'], 'religion' => $data['religion'], 'blood_group' => $data['blood_group'] ?? null, 'birth_certificate_number' => $data['birth_certificate_number'] ?? null, 'disable' => $data['disable'] ?? false, 'father_name' => $data['father_name'], 'father_nid_number' => $data['father_nid_number'] ?? null, 'fathers_profession_id' => $data['fathers_profession_id'] ?? null, 'father_phone' => $data['father_phone'] ?? null, 'father_email' => $data['father_email'] ?? null, 'mother_name' => $data['mother_name'], 'mother_nid_number' => $data['mother_nid_number'] ?? null, 'mothers_profession_id' => $data['mothers_profession_id'] ?? null, 'mother_phone' => $data['mother_phone'] ?? null, 'mother_email' => $data['mother_email'] ?? null, 'annual_income' => $data['annual_income'] ?? null, 'guardian_type' => $data['guardian_type'] ?? null, 'guardian_name' => $data['guardian_name'] ?? null, 'guardian_relation' => $data['guardian_relation'] ?? null, 'guardian_profession_id' => $data['guardian_profession_id'] ?? null, 'guardian_phone' => $data['guardian_phone'] ?? null, 'guardian_email' => $data['guardian_email'] ?? null, 'present_address' => $data['present_address'] ?? null, 'present_division_id' => $data['present_division_id'] ?? null, 'present_district_id' => $data['present_district_id'] ?? null, 'present_police_station_id' => $data['present_police_station_id'] ?? null, 'present_post_office_id' => $data['present_post_office_id'] ?? null, 'permanent_address' => $data['permanent_address'] ?? null, 'permanent_division_id' => $data['permanent_division_id'] ?? null, 'permanent_district_id' => $data['permanent_district_id'] ?? null, 'permanent_police_station_id' => $data['permanent_police_station_id'] ?? null, 'permanent_post_office_id' => $data['permanent_post_office_id'] ?? null, 'guardian_phone' => $data['guardian_phone'] ?? null, 'previous_school' => $data['previous_school'] ?? null, 'previous_class_appeared' => $data['previous_class_appeared'] ?? null, 'tc_number' => $data['tc_number'] ?? null, 'image' => $data['image'] ?? null, 'status' => 'pending', 'submitted_at' => now()];
    }

    public function publicSearch(Request $request)
    {
        $applicationNumber = trim((string) $request->input('application_number', $request->input('search', '')));
        $phone = trim((string) $request->input('phone', ''));
        $application = null;
        $searchErrors = null;

        if ($applicationNumber !== '' || $phone !== '') {
            $validator = Validator::make($request->all(), [
                'application_number' => 'required|string|max:50',
                'phone' => 'required|string|max:50',
            ], [
                'application_number.required' => 'Enter your application number.',
                'phone.required' => 'Enter the father, mother, guardian, or other contact phone used in the application.',
            ]);
            if ($validator->fails()) {
                $searchErrors = $validator->errors();
            }

            if ($searchErrors) {
                return view('admissions.public.search', compact('application', 'applicationNumber', 'phone', 'searchErrors'))
                    ->with('searchTerm', $applicationNumber);
            }
            $digits = preg_replace('/\D+/', '', $phone);
            $phoneColumns = ['father_phone', 'mother_phone', 'guardian_phone', 'present_phone', 'present_mobile', 'permanent_phone', 'permanent_mobile', 'guardian_mobile'];

            $application = AdmissionApplication::with(['exam', 'schoolClass', 'payment', 'admitCard'])
                ->where('application_number', $applicationNumber)
                ->where(function ($query) use ($digits, $phoneColumns) {
                    foreach ($phoneColumns as $column) {
                        $normalizedPhone = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE({$column}, '-', ''), ' ', ''), '+', ''), '(', ''), ')', ''), '.', ''), '/', '')";
                        $query->orWhere($column, $digits)->orWhereRaw("{$normalizedPhone} = ?", [$digits]);
                    }
                })
                ->latest('submitted_at')
                ->latest('id')
                ->first();
        }

        return view('admissions.public.search', [
            'application' => $application,
            'searchTerm' => $applicationNumber,
            'phone' => $phone,
            'searchErrors' => $searchErrors,
            'qrDataUri' => $application ? $this->applicationQrDataUri($this->applicationQrUrl($application, $phone)) : null,
            'links' => $application ? $this->publicLinks($application) : [],
        ]);
    }

    /**
     * Short-lived signed download links, issued only once the applicant has proven
     * they know the application number and a contact phone.
     */
    private function publicLinks(AdmissionApplication $application): array
    {
        $expiresAt = now()->addHours(2);

        return [
            'pdf' => URL::temporarySignedRoute('public.admission.application-pdf', $expiresAt, $application),
            'admitCard' => URL::temporarySignedRoute('public.admission.admit-card', $expiresAt, $application),
        ];
    }

    public function publicApplicationPdf(AdmissionApplication $application)
    {
        $application->load(['exam', 'schoolClass', 'payment']);
        $qrDataUri = $this->applicationQrDataUri($this->applicationQrUrl($application));
        $pdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_top' => 12,
            'margin_bottom' => 12,
            'margin_left' => 12,
            'margin_right' => 12,
        ]);
        $pdf->WriteHTML(view('admissions.public.application-pdf', compact('application', 'qrDataUri'))->render());

        return response($pdf->Output('', 'S'))
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'attachment; filename="application-' . $application->application_number . '.pdf"');
    }

    private function applicationQrUrl(AdmissionApplication $application, ?string $phone = null): string
    {
        $data = $application->applicant_data ?? [];
        $phone ??= data_get($data, 'father_phone')
            ?: data_get($data, 'mother_phone')
            ?: data_get($data, 'guardian_phone')
            ?: $application->father_phone
            ?: $application->mother_phone
            ?: $application->guardian_phone
            ?: '';

        return route('public.admission.search', [
            'application_number' => $application->application_number,
            'phone' => $phone,
        ]);
    }

    private function applicationQrDataUri(string $url): string
    {
        $qrCode = new QrCode($url, 'M');
        $png = (new Png())->output($qrCode, 1200, [255, 255, 255], [0, 0, 0], 9);

        return 'data:image/png;base64,' . base64_encode($png);
    }

    private function cards(): array
    {
        return [
            ['icon' => 'fa-calendar-alt', 'title' => 'Admission Exams', 'subtitle' => 'Create exams and classwise pass marks', 'route' => 'admissions.exams', 'permission' => 'view_admission_exams', 'from' => '#0f766e', 'to' => '#0d9488'],
            ['icon' => 'fa-file-alt', 'title' => 'Applications', 'subtitle' => 'Review every submitted application', 'route' => 'admissions.applications', 'permission' => 'view_admission_applications', 'from' => '#2563eb', 'to' => '#1d4ed8'],
            ['icon' => 'fa-id-card', 'title' => 'Admit Cards', 'subtitle' => 'Generate and print paid applicants cards', 'route' => 'admissions.admit-cards', 'permission' => 'manage_admission_admit_cards', 'from' => '#7c3aed', 'to' => '#6d28d9'],
            ['icon' => 'fa-pen', 'title' => 'Merit and Results', 'subtitle' => 'Enter marks and view passed or failed lists', 'route' => 'admissions.results', 'permission' => 'view_admission_results', 'from' => '#dc2626', 'to' => '#b91c1c'],
            ['icon' => 'fa-user-check', 'title' => 'Approved Students', 'subtitle' => 'Track approvals and proceed to admission', 'route' => 'admissions.approved', 'permission' => 'view_approved_admission_students', 'from' => '#059669', 'to' => '#047857'],
            ['icon' => 'fa-user-graduate', 'title' => 'Converted Admissions', 'subtitle' => 'View students created from applications', 'route' => 'admissions.converted', 'permission' => 'view_converted_admissions', 'from' => '#334155', 'to' => '#0f172a'],
        ];
    }
}
