<?php

namespace App\Http\Controllers;

use App\Support\AuditRecorder;
use App\Rules\MaxImageSize;
use App\Support\ImageCompressor;
use Illuminate\Http\UploadedFile;
use Illuminate\Http\Request;
use App\Support\BanglaDigits;
use App\Models\Student;
use App\Support\AddressOptions;
use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Group;
use App\Models\Division;
use App\Models\FeeCategory;
use App\Models\FeeSet;
use App\Models\FeeSetItem;
use App\Models\Fee;
use App\Models\Payment;
use App\Models\User;
use App\Models\Profession;
use App\Models\SchoolSetting;
use App\Models\StudentAcademicInformation;
use App\Models\Transport;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Collection;
use Carbon\Carbon;
use App\Services\StudentMobileAccountService;

class StudentController extends Controller
{
    /** Student photos are stored with their longest side at most this many px (the crop step makes them 300 × 450). */
    private const STUDENT_IMAGE_MAX_SIDE = 450;

    /** Document photos are stored with their longest side at most this many px: enough to read the small print. */
    private const DOCUMENT_IMAGE_MAX_SIDE = 2000;

    private function pdfColumnOptions(): array
    {
        return [
            'student_cid' => __('Student ID'),
            'roll' => __('Roll'),
            'full_name_en' => __('Student Name'),
            'full_name_bn' => __('Student Name (Bangla)'),
            'class' => __('Class'),
            'section' => __('Section'),
            'group' => __('Group'),
            'gender' => __('Gender'),
            'religion' => __('Religion'),
            'date_of_birth' => __('Date of Birth'),
            'blood_group' => __('Blood Group'),
            'father_name' => __('Father Name'),
            'mother_name' => __('Mother Name'),
            'father_phone' => __('Father Phone'),
            'mother_phone' => __('Mother Phone'),
            'guardian_phone' => __('Guardian Phone'),
            'present_address' => __('Present Address'),
            'status' => __('Status'),
        ];
    }

    private function sortStudentsForGrouping(Collection $students): Collection
    {
        return $students->sortBy(function ($student) {
            $academicInformation = $student->academicInformations->last();
            $classId = str_pad((string) ($academicInformation?->school_class_id ?? PHP_INT_MAX), 10, '0', STR_PAD_LEFT);
            $sectionId = str_pad((string) ($academicInformation?->section_id ?? PHP_INT_MAX), 10, '0', STR_PAD_LEFT);
            $roll = $academicInformation?->roll;
            $rollSort = is_numeric($roll) ? str_pad((string) (int) $roll, 10, '0', STR_PAD_LEFT) : '9999999999';
            $studentName = mb_strtolower($student->full_name_en ?? '');

            return "{$classId}|{$sectionId}|{$rollSort}|{$studentName}";
        })->values();
    }

    private function groupStudentsByClassAndSection(Collection $students): Collection
    {
        return $this->sortStudentsForGrouping($students)
            ->groupBy(function ($student) {
                $academicInformation = $student->academicInformations->last();

                return ($academicInformation?->school_class_id ?? 'unassigned') . '|' . ($academicInformation?->section_id ?? 'unassigned');
            })
            ->map(function (Collection $classStudents) {
                $classInfo = $classStudents->first()?->academicInformations->last()?->schoolClass;

                return [
                    'class_name' => $classInfo?->name_en ?? 'Unassigned Class',
                    'sections' => $classStudents
                        ->groupBy(function ($student) {
                            $academicInformation = $student->academicInformations->last();

                            return $academicInformation?->section_id ?? 'unassigned';
                        })
                        ->map(function (Collection $sectionStudents) {
                            $sectionInfo = $sectionStudents->first()?->academicInformations->last()?->section;

                            return [
                                'section_name' => $sectionInfo?->name_en ?? 'Unassigned Section',
                                'students' => $sectionStudents->values(),
                            ];
                        })
                        ->values(),
                ];
            })
            ->values();
    }

    /**
     * The session the list is filtered by: the one picked, none for "all", or the current
     * session when nothing was picked (a fresh visit). "all" stays in the URL so paging keeps it.
     */
    private function sessionFilterId(Request $request): ?int
    {
        if (! $request->has('academic_session_id')) {
            return AcademicSession::current()?->id;
        }

        $value = $request->input('academic_session_id');

        return in_array($value, ['all', '', null], true) ? null : (int) $value;
    }

    private function filteredStudentsQuery(Request $request)
    {
        $sessionId = $this->sessionFilterId($request);

        $query = Student::with([
            'academicInformations.academicSession',
            'academicInformations.schoolClass',
            'academicInformations.section',
            'academicInformations.group',
            'academicInformations.nextRecords',
        ]);

        // Default to active students unless the filter explicitly asks for a status.
        // The status dropdown uses 1 for Active and 0 for Inactive.
        if ($request->get('status') !== null && $request->get('status') !== '') {
            $query->where('status', (int) $request->get('status'));
        } else {
            $query->where('status', 1);
        }

        if ($sessionId) {
            $query->whereHas('academicInformations', fn ($q) => $q->where('academic_session_id', $sessionId));
        }

        // Class, section and group mean the ones held in the chosen session, not in any year.
        $inSession = fn ($q) => $sessionId ? $q->where('academic_session_id', $sessionId) : $q;

        if ($request->filled('school_class_id')) {
            $query->whereHas('academicInformations', function($q) use ($request, $inSession) {
                $inSession($q)->where('school_class_id', $request->school_class_id);
            });
        }

        if ($request->filled('section_id')) {
            $query->whereHas('academicInformations', function($q) use ($request, $inSession) {
                $inSession($q)->where('section_id', $request->section_id);
            });
        }

        if ($request->filled('group_id')) {
            $query->whereHas('academicInformations', function($q) use ($request, $inSession) {
                $inSession($q)->where('group_id', $request->group_id);
            });
        }

        if ($request->filled('present_division_id')) {
            $query->where('present_division_id', $request->present_division_id);
        }

        if ($request->filled('present_district_id')) {
            $query->where('present_district_id', $request->present_district_id);
        }

        if ($request->filled('present_police_station_id')) {
            $query->where('present_police_station_id', $request->present_police_station_id);
        }

        if ($request->filled('present_post_office_id')) {
            $query->where('present_post_office_id', $request->present_post_office_id);
        }

        if ($request->filled('phone')) {
            $phone = $request->phone;
            $query->where(function($q) use ($phone) {
                $q->where('father_phone', 'like', "%{$phone}%")
                  ->orWhere('mother_phone', 'like', "%{$phone}%")
                  ->orWhere('guardian_phone', 'like', "%{$phone}%");
            });
        }

        if ($request->filled('age_from') || $request->filled('age_to')) {
            $today = Carbon::today();

            if ($request->filled('age_from')) {
                $dateFrom = $today->copy()->subYears($request->age_from)->endOfYear();
                $query->where('date_of_birth', '<=', $dateFrom);
            }

            if ($request->filled('age_to')) {
                $dateTo = $today->copy()->subYears($request->age_to)->startOfYear();
                $query->where('date_of_birth', '>=', $dateTo);
            }
        }

        if ($request->filled('gender')) {
            $query->where('gender', $request->gender);
        }

        if ($request->filled('religion')) {
            $query->where('religion', (int) $request->religion);
        }

        foreach (['is_ethnic_minority', 'disable'] as $flag) {
            if (in_array((string) $request->input($flag), ['0', '1'], true)) {
                $query->where($flag, (bool) $request->input($flag));
            }
        }

        // Per-year filters look at the enrolment in the chosen session, else the current one.
        $yearEnrolment = fn ($q) => $sessionId
            ? $q->where('academic_session_id', $sessionId)
            : $q->where('is_current', true);

        foreach (['shift_id', 'version_id'] as $sectionField) {
            if ($request->filled($sectionField)) {
                $query->whereHas('academicInformations', fn ($q) => $yearEnrolment($q)
                    ->whereHas('section', fn ($sq) => $sq->where($sectionField, (int) $request->input($sectionField))));
            }
        }

        if (in_array((string) $request->input('is_repeater'), ['0', '1'], true)) {
            $query->whereHas('academicInformations', fn ($q) => $yearEnrolment($q)->where('is_repeater', (bool) $request->input('is_repeater')));
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('student_cid', 'like', "%{$search}%")
                  ->orWhere('full_name_en', 'like', "%{$search}%")
                  ->orWhere('full_name_bn', 'like', "%{$search}%")
                  ->orWhere('birth_certificate_number', 'like', "%{$search}%")
                  ->orWhere('father_phone', 'like', "%{$search}%")
                  ->orWhere('mother_phone', 'like', "%{$search}%")
                  ->orWhere('guardian_phone', 'like', "%{$search}%")
                  ->orWhereHas('academicInformations', function($subQ) use ($search) {
                      $subQ->where('roll', 'like', "%{$search}%");
                  });
            });
        }

        return $query;
    }

    private function applyStudentOrdering($query, Request $request)
    {
        $sessionId = $this->sessionFilterId($request);

        // The list reads ->last(), so that must be the chosen session's enrolment, or else the newest.
        $query->with(['academicInformations' => function ($q) use ($sessionId) {
            $q->when($sessionId, fn ($q) => $q->where('academic_session_id', $sessionId))
                ->orderBy('academic_session_id')
                ->orderBy('id');
        }]);

        $inSession = $sessionId ? ' AND academic_session_id = ' . (int) $sessionId : '';
        $latest = fn (string $column) => "COALESCE((SELECT {$column} FROM student_academic_information WHERE student_id = students.id{$inSession} ORDER BY academic_session_id DESC, id DESC LIMIT 1), 999999999) ASC";

        return $query
            ->orderByRaw($latest('school_class_id'))
            ->orderByRaw($latest('section_id'))
            ->orderByRaw($latest('CAST(roll AS UNSIGNED)'))
            ->orderBy('full_name_en', 'asc');
    }

    /**
     * Display a listing of students with filters
     */
    public function index(Request $request)
    {
        $query = $this->filteredStudentsQuery($request);

        $allowedPerPage = [10, 20, 30, 40, 50];
        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, $allowedPerPage, true)) {
            $perPage = 10;
        }

        $students = $this->applyStudentOrdering($query, $request)->paginate($perPage);
        $groupedStudents = $this->groupStudentsByClassAndSection($students->getCollection());

        // Get filter data
        // Every session, so past (inactive) years can still be filtered.
        $academicSessions = AcademicSession::orderByDesc('id')->get();
        $sessionFilterId = $this->sessionFilterId($request);
        $classes = SchoolClass::where('status', 1)->get();
        $sections = Section::where('status', 1)->get();
        $groups = Group::where('status', 1)->get();
        $pdfColumnOptions = $this->pdfColumnOptions();
         $divisions = Division::where('status', 1)->get();

        // Active / Inactive tab counts: same filters as the list, only the status changes.
        $statusCounts = [
            'active' => $this->filteredStudentsQuery($request->duplicate(array_merge($request->query(), ['status' => '1'])))->count(),
            'inactive' => $this->filteredStudentsQuery($request->duplicate(array_merge($request->query(), ['status' => '0'])))->count(),
        ];

        return view('pages.students.index', compact(
            'students',
            'statusCounts',
            'groupedStudents',
            'perPage',
            'academicSessions',
            'sessionFilterId',
            'classes',
            'sections',
            'groups',
            'divisions',
            'pdfColumnOptions'
        ));
    }

    /**
     * Show the form for creating a new student
     */
    public function create()
    {
        $data['academicSessions'] = AcademicSession::all();
        $data['classes'] = SchoolClass::all();
        $data['sections'] = Section::all();
        $data['groups'] = Group::all();
        $data['divisions'] = Division::all();
        // Only the address options a saved or re-shown choice needs; the form loads the rest as parents change.
        $data['addressOptions'] = AddressOptions::forSelections(AddressOptions::selectionsFrom(['present', 'permanent'], null));
        $data['feeSets'] = FeeSet::all();
        $data['professions'] = Profession::orderBy('name')->get();

        // Auto-generate next student CID (6-digit)
        $data['nextStudentCid'] = Student::generateNextCid();
        // We don't set nextRoll here; it will be computed via AJAX when group is selected
        // For initial load without AJAX, the form field will be empty and readonly
        return view('pages.students.create', $data);
    }

    /**
     * Store a newly created student
     */

    public function store(Request $request)
    {
        $validated = $this->validateData($request);
        $storedDocuments = [];

        try {
            DB::transaction(function () use ($validated, $request, &$storedDocuments) {

                // ====== Upload Image ======
                if ($request->hasFile('image')) {
                    $image = $request->file('image');
                    $filename = time().'_'.uniqid().'.'.$image->extension();
                    $image->move(public_path('uploads/students'), $filename);
                    $validated['student']['image'] = 'uploads/students/'.$filename;
                }

                // ====== Create Student ======
                $validated['student']['student_cid'] = Student::generateNextCid();
                $student = Student::create($validated['student']);
                app(AuditRecorder::class)->sync($student->disabilityTypes(), $validated['disability_type_ids']);
                app(StudentMobileAccountService::class)->createOrReset($student);

                // ====== Document scans (private disk; they need the student's id) ======
                $documents = [];
                foreach (array_keys(Student::DOCUMENTS) as $column) {
                    if ($request->hasFile($column)) {
                        $storedDocuments[] = $documents[$column] = $this->storeDocument($request, $column, $student);
                    }
                }
                if ($documents) {
                    $student->update($documents);
                }

                // ====== Auto-generate roll number if not provided ======
                $roll = $request->roll;
                if (empty($roll)) {
                    $roll = StudentAcademicInformation::getNextRoll(
                        $request->academic_session_id,
                        $request->school_class_id,
                        $request->section_id,
                        $request->group_id
                    );
                }

                // ====== Create Academic Info ======
                StudentAcademicInformation::create([
                    'student_id'          => $student->id,
                    'academic_session_id' => $request->academic_session_id,
                    'school_class_id'     => $request->school_class_id,
                    'section_id'          => $request->section_id,
                    'group_id'            => $request->group_id,
                    'roll'                => $roll,
                    // Added by hand, so a new admission; promotion creates the promoted and kept-back rows.
                    'promotion_status'    => 'new_admission',
                    'is_repeater' => StudentAcademicInformation::suggestRepeater($student->id, (int) $request->academic_session_id, (int) $request->school_class_id),
                ]);

                // ====== Apply Fee Sets with Due Dates ======
                $this->applyFeeSetsToStudentWithDueDates(
                    $student,
                    $request->school_class_id,
                    $request->academic_session_id,
                    $request->group_id
                );
            });
        } catch (\Throwable $e) {
            // The database work was rolled back, so don't leave the scans it pointed to behind.
            Storage::disk('local')->delete($storedDocuments);
            throw $e;
        }

        if ($request->input('save_action') === 'another') {
            $formRoute = $request->routeIs('students.admission.store') ? 'students.admission' : 'students.create';

            return redirect()->route($formRoute)->with('success', __('Student saved. You can add the next one.'));
        }

        return redirect()->route('students.index')->with('success', 'Student created successfully');
    }

    /**
     * Create or reset mobile credentials for every student with a CID.
     */
    public function createMobileAccounts(StudentMobileAccountService $accountService)
    {
        $created = 0;
        $reset = 0;

        Student::query()
            ->whereNotNull('student_cid')
            ->where('student_cid', '!=', '')
            ->orderBy('id')
            ->chunkById(100, function ($students) use ($accountService, &$created, &$reset) {
                foreach ($students as $student) {
                    $hadAccount = $student->user()->exists();
                    $accountService->createOrReset($student);
                    $hadAccount ? $reset++ : $created++;
                }
            });

        return redirect()->back()->with(
            'success',
            "Student mobile accounts ready: {$created} created, {$reset} passwords set to CID."
        );
    }

    public function update(Request $request, $id)
    {
        $student = Student::findOrFail($id);
        $validated = $this->validateData($request, $student);
        $latestAcademic = $student->latestAcademicInformation()->first();

        // Another year's enrolment already uses the chosen session: one enrolment per session.
        if ($request->filled('academic_session_id') && $student->academicInformations()
            ->where('academic_session_id', $request->academic_session_id)
            ->when($latestAcademic, fn ($q) => $q->whereKeyNot($latestAcademic->id))
            ->exists()) {
            throw ValidationException::withMessages([
                'academic_session_id' => __('This student already has an enrolment in that session.'),
            ]);
        }

        $storedDocuments = [];
        $replacedDocuments = [];

        try {
            DB::transaction(function () use ($validated, $request, $student, $latestAcademic, &$storedDocuments, &$replacedDocuments) {

                // ====== Handle Image Upload ======
                if ($request->hasFile('image')) {
                    if ($student->image && file_exists(public_path($student->image))) {
                        unlink(public_path($student->image));
                    }

                    $image = $request->file('image');
                    $filename = time() . '_' . uniqid() . '.' . $image->extension();
                    $image->move(public_path('uploads/students'), $filename);
                    $validated['student']['image'] = 'uploads/students/' . $filename;
                }

                // ====== Document scans: a new upload replaces the old file; "remove" clears it ======
                foreach (array_keys(Student::DOCUMENTS) as $column) {
                    if ($request->hasFile($column)) {
                        $storedDocuments[] = $validated['student'][$column] = $this->storeDocument($request, $column, $student);
                    } elseif ($request->boolean('remove_' . $column)) {
                        $validated['student'][$column] = null;
                    } else {
                        continue;
                    }
                    if ($student->{$column}) {
                        $replacedDocuments[] = $student->{$column};
                    }
                }

                // ====== Update Student ======
                $student->update($validated['student']);
                app(AuditRecorder::class)->sync($student->disabilityTypes(), $validated['disability_type_ids']);

                // ====== Update the enrolment the edit form shows (the latest one) ======
                $academicFields = [
                    'academic_session_id' => $request->academic_session_id,
                    'school_class_id'     => $request->school_class_id,
                    'section_id'          => $request->section_id,
                    'group_id'            => $request->group_id,
                    'roll'                => $request->roll,
                ];

                // ====== Check if class/group/session changed ======
                $changed = !$latestAcademic
                    || $latestAcademic->school_class_id != $request->school_class_id
                    || $latestAcademic->academic_session_id != $request->academic_session_id
                    || $latestAcademic->group_id != $request->group_id;

                $previousAcademic = $latestAcademic ? clone $latestAcademic : null;

                if ($latestAcademic) {
                    $latestAcademic->update($academicFields);
                } else {
                    $student->academicInformations()->create($academicFields);
                }

                if ($changed) {
                    // Switch off the old class's unpaid fees; nothing is deleted.
                    if ($previousAcademic) {
                        $this->deactivateEnrolmentFees($student, $previousAcademic);
                    }

                    // Apply new fee sets with due dates
                    $this->applyFeeSetsToStudentWithDueDates(
                        $student,
                        $request->school_class_id,
                        $request->academic_session_id,
                        $request->group_id
                    );
                }
            });
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($storedDocuments);
            throw $e;
        }

        // Old scans go only once the new paths are saved.
        Storage::disk('local')->delete($replacedDocuments);

        return redirect()->route('students.index')->with('success', 'Student updated successfully');
    }

    /**
     * Show one of a student's document scans (birth certificate, NIDs) in the browser.
     */
    public function document($id, string $document)
    {
        abort_unless(array_key_exists($document, Student::DOCUMENTS), 404);

        $student = Student::findOrFail($id);
        $path = $student->{$document};
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        $extension = pathinfo($path, PATHINFO_EXTENSION);
        $filename = str($student->student_cid ?: $student->id)->append('-', str_replace('_file', '', $document), $extension ? '.' . $extension : '')->toString();

        return Storage::disk('local')->response($path, $filename, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Re-encode the uploaded photo and document photos as smaller JPEGs before they are validated, so the
     * size rule checks what is stored. PDFs, and anything GD cannot read, are left for validation.
     */
    private function shrinkUploadedImages(Request $request): void
    {
        $uploads = ['image' => [self::STUDENT_IMAGE_MAX_SIDE, MaxImageSize::KB, [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP]]];
        foreach (array_keys(Student::DOCUMENTS) as $column) {
            $uploads[$column] = [self::DOCUMENT_IMAGE_MAX_SIDE, MaxImageSize::KB, [IMAGETYPE_JPEG, IMAGETYPE_PNG]];
        }

        foreach ($uploads as $field => [$maxSide, $maxKb, $types]) {
            $file = $request->file($field);
            if ($file instanceof UploadedFile && $file->isValid()) {
                ImageCompressor::shrink($file->getRealPath(), $maxSide, $maxKb * 1024, $types);
            }
        }
    }

    /**
     * Save an uploaded document scan to the private disk and return its path.
     */
    private function storeDocument(Request $request, string $column, Student $student): string
    {
        // hashName() takes the extension from the file's detected type, not the name the browser sent.
        $path = $request->file($column)->store('student-documents/' . $student->id, 'local');

        if ($path === false) {
            throw new \RuntimeException("Could not save the {$column} upload.");
        }

        return $path;
    }

    /**
     * Apply Fee Sets to a Student with Due Dates
     */
    /**
     * When the edit form moves a student to another class, group or session, the fees set up for the
     * old enrolment's class and session are switched off rather than deleted. Fees with any payment
     * stay on, as do other years' fees and fees from other fee sets.
     */
    protected function deactivateEnrolmentFees(Student $student, StudentAcademicInformation $enrolment): int
    {
        return Fee::where('student_id', $student->id)
            ->where('is_active', true)
            ->where('status', '!=', 'paid')
            ->where(fn ($q) => $q->whereNull('paid_amount')->orWhere('paid_amount', '<=', 0))
            ->whereHas('feeSet', fn ($q) => $q
                ->where('academic_session_id', $enrolment->academic_session_id)
                ->where('school_class_id', $enrolment->school_class_id))
            ->auditedUpdate(['is_active' => false]);
    }

    protected function applyFeeSetsToStudentWithDueDates($student, $classId, $sessionId, $groupId = null)
    {
        $feeSets = FeeSet::with('items.category')
            ->where('school_class_id', $classId)
            ->where('academic_session_id', $sessionId)
            ->get();

        $studentType = $student->academicInformations()->count() > 1 ? 'old' : 'new';

        foreach ($feeSets as $feeSet) {

            $applicableAmount = $feeSet->items->filter(fn($item) =>
                in_array($item->category->student_type ?? 'both', ['both', $studentType])
            )->sum('amount');

            if ($applicableAmount <= 0) continue;

            // Generate due dates
            $dueDates = $this->generateDueDates($feeSet->frequency, [], AcademicSession::yearFor($sessionId), $feeSet->due_date);

            foreach ($dueDates as $dueDate) {
                Fee::create([
                    'student_id' => $student->id,
                    'fee_set_id' => $feeSet->id,
                    'amount'     => $applicableAmount,
                    'due_date'   => $dueDate,
                    'status'     => 'pending',
                ]);
            }
        }
    }

    public function show(Request $request, $id)
    {
        $student = Student::with([
            'academicInformations.academicSession',
            'academicInformations.schoolClass',
            'academicInformations.section.shift',
            'academicInformations.section.version',
            'academicInformations.group',
            'fees.feeSet',
            'payments',
            'inventorySales.items.inventoryItem.category',
            'inventorySales.payment',
            'inventorySales.createdBy',
            'fathersProfession',
            'ethnicGroup',
            'monthlyIncomeRange',
            'disabilityTypes',
            'mothersProfession',
            'guardianProfession',
            'presentDivision',
            'presentDistrict',
            'presentPoliceStation',
            'presentPostOffice',
            'permanentDivision',
            'permanentDistrict',
            'permanentPoliceStation',
            'permanentPostOffice',
        ])->findOrFail($id);

        $currentAcademicInfo = $student->academicInformations
            ->sortByDesc('id')
            ->first();

        // Optional session filter for the fee, transport and inventory tabs. Fees follow their fee
        // set's session, transport its own session, and inventory purchases the year of the payment.
        $sessions = AcademicSession::orderByDesc('id')->get();
        $selectedSession = $sessions->firstWhere('id', (int) $request->query('session'));

        $inventorySales = $student->inventorySales
            ->sortByDesc(fn ($sale) => $sale->payment?->payment_date?->format('Y-m-d') ?? '')
            ->when($selectedSession, fn ($sales) => $sales->filter(
                fn ($sale) => $sale->payment?->payment_date?->year === $selectedSession->year()
            ))
            ->values();

        $studentFees = $student->fees()->with(['feeSet', 'feeSet.items'])->latest()->get();
        // Due amounts after scholarships and free studentships, as fee collection charges them.
        app(\App\Services\FeeWaiverService::class)->apply($studentFees);
        if ($selectedSession) {
            $studentFees = $studentFees->filter(fn ($fee) => (int) ($fee->feeSet->academic_session_id ?? 0) === $selectedSession->id)->values();
        }

        $transportCategory = FeeCategory::where('is_transport', 1)->first();
        $transportFeeSetIds = collect();
        if ($transportCategory) {
            $transportFeeSetIds = FeeSetItem::where('fee_category_id', $transportCategory->id)
                ->pluck('fee_set_id');
        }

        // Use feeSet_id and fallback to name heuristic for transport fees
        $transportFeesFromBilling = $studentFees->filter(function ($fee) use ($transportFeeSetIds) {
            $isByCategory = $transportFeeSetIds->contains($fee->fee_set_id);
            $isByName = str_contains(strtolower($fee->feeSet->name ?? ''), 'transport fee');
            return $isByCategory || $isByName;
        })->sortBy('due_date');

        $regularFees = $studentFees->reject(function ($fee) use ($transportFeeSetIds) {
            $isByCategory = $transportFeeSetIds->contains($fee->fee_set_id);
            $isByName = str_contains(strtolower($fee->feeSet->name ?? ''), 'transport fee');
            return $isByCategory || $isByName;
        })->sortBy('due_date');

        // Switched-off fees are excluded from collection, so they are left out of the totals.
        $activeFees = $studentFees->where('is_active', true);
        $totalDue = $activeFees->sum(fn ($fee) => max(0, (float) $fee->due_amount));
        $totalPaid = $activeFees->sum(fn ($fee) => (float) $fee->paid_amount);
        $totalAmount = $totalDue + $totalPaid;

        $transports = Transport::with(['academicSession', 'feeCategory'])
            ->where('student_id', $id)
            ->when($selectedSession, fn ($query) => $query->where('academic_session_id', $selectedSession->id))
            ->get();

        return view(
            'pages.students.show',
            compact('student', 'currentAcademicInfo', 'sessions', 'selectedSession', 'inventorySales', 'regularFees', 'transportFeesFromBilling', 'totalDue', 'totalPaid', 'totalAmount', 'transports')
        );
    }

    public function pdf($id)
    {
        $student = Student::with([
            'academicInformations.academicSession',
            'academicInformations.schoolClass',
            'academicInformations.section.shift',
            'academicInformations.section.version',
            'academicInformations.group',
            'fathersProfession',
            'ethnicGroup',
            'monthlyIncomeRange',
            'disabilityTypes',
            'mothersProfession',
            'guardianProfession',
        ])->findOrFail($id);

        $html = view('pages.students.pdf', compact('student'))->render();

        $mpdf = new \Mpdf\Mpdf(['margin_top' => 8, 'margin_bottom' => 8, 'margin_left' => 10, 'margin_right' => 10]);
        $mpdf->WriteHTML($html);
        $mpdf->Output('student-' . $student->student_cid . '.pdf', 'D');
    }

    public function listPdf(Request $request)
    {
        $pdfColumnOptions = $this->pdfColumnOptions();
        $selectedColumns = collect($request->input('pdf_columns', array_keys($pdfColumnOptions)))
            ->filter(fn ($column) => array_key_exists($column, $pdfColumnOptions))
            ->values()
            ->all();

        if (empty($selectedColumns)) {
            $selectedColumns = array_keys($pdfColumnOptions);
        }

        $students = $this->filteredStudentsQuery($request)
            ;

        $students = $this->applyStudentOrdering($students, $request)->get();
        $groupedStudents = $this->groupStudentsByClassAndSection($students);

        $setting = SchoolSetting::first();
        $filterHeading = [
            'session' => ($sessionFilterId = $this->sessionFilterId($request))
                ? optional(AcademicSession::find($sessionFilterId))->name_en
                : null,
            'class' => $request->filled('school_class_id')
                ? optional(SchoolClass::find($request->school_class_id))->name_en
                : null,
            'section' => $request->filled('section_id')
                ? optional(Section::find($request->section_id))->name_en
                : null,
            'group' => $request->filled('group_id')
                ? optional(Group::find($request->group_id))->name_en
                : null,
        ];

        $mpdf = new \Mpdf\Mpdf([
            'orientation'   => 'L',
            'margin_top'    => 10,
            'margin_bottom' => 15,
            'margin_left'   => 10,
            'margin_right'  => 10,
            'margin_footer' => 8,
        ]);

        $mpdf->SetHTMLFooter('
            <table width="100%">
                <tr>
                    <td style="font-size: 9px; color: #555;">' . __('Student List') . '</td>
                    <td style="font-size: 9px; color: #555; text-align: right;">
                        Page {PAGENO} of {nbpg}
                    </td>
                </tr>
            </table>
        ');

        $mpdf->WriteHTML(
            view('pages.students.list-pdf-start', compact(
                'students',
                'setting',
                'selectedColumns',
                'pdfColumnOptions',
                'filterHeading'
            ))->render()
        );

        $rowNumber = 0;

        foreach ($groupedStudents as $classGroup) {
            $mpdf->WriteHTML(
                view('pages.students.list-pdf-class-row', compact('classGroup', 'selectedColumns'))->render()
            );

            foreach ($classGroup['sections'] as $sectionGroup) {
                $mpdf->WriteHTML(
                    view('pages.students.list-pdf-section-row', compact('sectionGroup', 'selectedColumns'))->render()
                );

                foreach ($sectionGroup['students'] as $student) {
                    $rowNumber++;
                    $academicInformation = $student->academicInformations->last();

                    $mpdf->WriteHTML(
                        view('pages.students.list-pdf-student-row', compact(
                            'student',
                            'selectedColumns',
                            'academicInformation',
                            'rowNumber'
                        ))->render()
                    );
                }
            }
        }

        $mpdf->WriteHTML(view('pages.students.list-pdf-end')->render());
        $mpdf->Output('student-list.pdf', 'D');
    }

    /**
     * Delete a student added by mistake. A student with any money history (a payment, a fee with
     * something paid, or an invoice) is kept: deleting them would wipe those records, so they should
     * be checked out instead. Enrolments and the student app login go with the student; other
     * linked rows are removed by the database's cascades.
     */
    public function destroy($id)
    {
        $student = Student::findOrFail($id);

        $hasMoneyHistory = Payment::where('student_id', $student->id)->exists()
            || Fee::where('student_id', $student->id)->where('paid_amount', '>', 0)->exists()
            || DB::table('invoices')->where('student_id', $student->id)->exists();

        if ($hasMoneyHistory) {
            return back()->with('error', __(':name has payment records, so they can’t be deleted. Use Student Checkout instead.', ['name' => $student->full_name_en]));
        }

        $files = array_filter(array_map(fn ($column) => $student->{$column}, array_keys(Student::DOCUMENTS)));
        $photo = $student->image;

        DB::transaction(function () use ($student) {
            $student->academicInformations()->auditedDelete();
            User::where('student_id', $student->id)->auditedDelete();
            $student->delete();
        });

        Storage::disk('local')->delete($files);
        if ($photo && is_file(public_path($photo))) {
            @unlink(public_path($photo));
        }

        return redirect()->route('students.index')->with('success', __('Student deleted.'));
    }

    public function edit($id)
    {
        $student = Student::with('academicInformations', 'latestAcademicInformation')->findOrFail($id);

        $data['student'] = $student;
        $data['academicInfo'] = $student->latestAcademicInformation;

        // Dropdown Data (same as create)
        $data['academicSessions'] = AcademicSession::all();
        $data['classes']          = SchoolClass::all();
        $data['sections']         = Section::all();
        $data['groups']           = Group::all();
        $data['divisions']        = Division::all();
        $data['addressOptions']   = AddressOptions::forSelections(AddressOptions::selectionsFrom(['present', 'permanent'], $student));
        $data['feeSets']      = FeeSet::all();
        $data['professions']  = Profession::orderBy('name')->get();
        // For form consistency; edit keeps existing student_cid
        $data['nextStudentCid'] = $student->student_cid;

        return view('pages.students.edit', $data);
    }



    /**
     * Toggle student status
     */
    public function toggleStatus($id)
    {
        $student = Student::findOrFail($id);
        $student->status = !$student->status;
        $student->save();
        
        return back()->with('success', 'Student status updated successfully');
    }

    /**
     * Export students (placeholder for Excel export)
     */
    public function export(Request $request)
    {
        // You can implement Excel export here using Laravel Excel package
        // For now, returning a simple response
        return back()->with('info', 'Export functionality will be implemented');
    }

    /**
     * Validation + separation
     */
    private function validateData(Request $request, ?Student $student = null): array
    {
        $this->shrinkUploadedImages($request);

        // The date pickers show and send dd/mm/yyyy.
        foreach (['date_of_birth', 'admission_date'] as $dateField) {
            if (! $request->filled($dateField)) {
                continue;
            }
            $typed = trim((string) $request->input($dateField));

            foreach (['d/m/Y', 'd-m-Y'] as $format) {
                try {
                    $request->merge([
                        $dateField => Carbon::createFromFormat($format, $typed)->format('Y-m-d')
                    ]);
                    break;
                } catch (\Throwable $e) {
                    // Keep original value and continue trying other formats.
                }
            }
        }

        if ($request->has('birth_certificate_number')) {
            $request->merge(['birth_certificate_number' => BanglaDigits::toAscii($request->input('birth_certificate_number'))]);
        }

        $documentRule = ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:' . Student::DOCUMENT_MAX_KB, new MaxImageSize];

        $validated = $request->validate([
            // ================= BASIC INFO =================
            'full_name_bn' => 'nullable|string|max:255',
            'full_name_en' => 'required|string|max:255',
            'image' => [
                'nullable',
                'image',
                'mimes:jpeg,png,jpg,gif,webp',
                'max:' . MaxImageSize::KB,
            ],
            'date_of_birth' => 'nullable|date',
            'gender' => 'required|integer|in:1,2',
            'birth_certificate_number' => Student::birthRegistrationRules($student, $request->input('birth_certificate_number')),
            'religion' => 'nullable|integer|in:1,2,3,4,5',
            'blood_group' => 'nullable|integer',
            'disable' => 'nullable|boolean',
            'disability_type_ids' => 'nullable|array|required_if:disable,1',
            'disability_type_ids.*' => 'integer|exists:disability_types,id',

            // ================= BANBEIS =================
            'admission_date' => 'nullable|date',
            'is_ethnic_minority' => 'nullable|boolean',
            'ethnic_group_id' => 'nullable|required_if:is_ethnic_minority,1|integer|exists:ethnic_groups,id',
            'monthly_income_range_id' => 'nullable|integer|exists:income_ranges,id',
            'present_union_ward' => 'nullable|string|max:150',
            'present_village' => 'nullable|string|max:150',
            'permanent_union_ward' => 'nullable|string|max:150',
            'permanent_village' => 'nullable|string|max:150',

            // ================= FATHER =================
            'father_name'            => 'nullable|string|max:255',
            'father_nid_number'      => 'nullable|string|max:255',
            'fathers_profession_id'  => 'nullable|integer|exists:professions,id',
            'father_phone'           => 'nullable|string|max:50',
            'father_email'           => 'nullable|email|max:255',

            // ================= MOTHER =================
            'mother_name'            => 'nullable|string|max:255',
            'mother_nid_number'      => 'nullable|string|max:255',
            'mothers_profession_id'  => 'nullable|integer|exists:professions,id',
            'mother_phone'           => 'nullable|string|max:50',
            'mother_email'           => 'nullable|email|max:255',

            // ================= PRESENT ADDRESS =================
            'present_address' => 'nullable|string',
            'present_division_id' => 'nullable|integer|exists:divisions,id',
            'present_district_id' => 'nullable|integer|exists:districts,id',
            'present_police_station_id' => 'nullable|integer|exists:police_stations,id',
            'present_post_office_id' => 'nullable|integer|exists:post_offices,id',

            // ================= PERMANENT ADDRESS =================
            'permanent_address' => 'nullable|string',
            'permanent_division_id' => 'nullable|integer|exists:divisions,id',
            'permanent_district_id' => 'nullable|integer|exists:districts,id',
            'permanent_police_station_id' => 'nullable|integer|exists:police_stations,id',
            'permanent_post_office_id' => 'nullable|integer|exists:post_offices,id',

            // ================= GUARDIAN =================
            'guardian_type'          => 'nullable|integer|in:1,2,3',
            'guardian_name'          => 'nullable|string|max:255',
            'guardian_relation'      => 'nullable|string|max:255',
            'guardian_profession_id' => 'nullable|integer|exists:professions,id',
            'guardian_address'       => 'nullable|string',
            'guardian_phone' => 'nullable|string|max:50',
            'guardian_email' => 'nullable|email|max:255',

            // ================= PREVIOUS ACADEMIC =================
            'previous_school' => 'nullable|string|max:255',
            'previous_class_appeared' => 'nullable|string|max:255',
            'tc_number' => 'nullable|string|max:255',

            // ================= DOCUMENTS =================
            'birth_certificate_file' => $documentRule,
            'father_nid_file' => $documentRule,
            'mother_nid_file' => $documentRule,
            'guardian_nid_file' => $documentRule,
            'remove_birth_certificate_file' => 'nullable|boolean',
            'remove_father_nid_file' => 'nullable|boolean',
            'remove_mother_nid_file' => 'nullable|boolean',
            'remove_guardian_nid_file' => 'nullable|boolean',

            // ================= ACADEMIC =================
            'academic_session_id' => 'nullable|integer|exists:academic_sessions,id',
            'school_class_id' => 'nullable|integer|exists:school_classes,id',
            'section_id' => 'nullable|integer|exists:sections,id',
            'group_id' => 'nullable|integer|exists:groups,id',
            'student_cid' => 'nullable|string|max:50',
            'roll' => 'nullable|string|max:50',
        ], [
            ...Student::birthRegistrationMessages(),
            'ethnic_group_id.required_if' => __('Choose the ethnic group.'),
            'disability_type_ids.required_if' => __('Choose at least one type of disability.'),
        ]);

        // No/Yes answers clear the details that only belong to "Yes".
        // Nationality is not on the form: a saved value stays, otherwise it is Bangladeshi.
        $validated['nationality'] = filled($student?->nationality) ? $student->nationality : 'Bangladeshi';
        $validated['is_ethnic_minority'] = (bool) ($validated['is_ethnic_minority'] ?? false);
        if (! $validated['is_ethnic_minority']) {
            $validated['ethnic_group_id'] = null;
        }
        $disabilityTypeIds = ! empty($validated['disable']) ? array_map('intval', $validated['disability_type_ids'] ?? []) : [];

        // Separate student fields
        $studentFields = collect($validated)->except([
            'disability_type_ids',
            'academic_session_id',
            'school_class_id',
            'section_id',
            'group_id',
            'student_cid',
            'roll',
            'image', // Exclude image as it's handled separately
            // Document scans are stored by store()/update(); the remove_* flags aren't columns.
            ...array_keys(Student::DOCUMENTS),
            ...array_map(fn ($column) => 'remove_' . $column, array_keys(Student::DOCUMENTS)),
        ])->toArray();

        return [
            'student' => $studentFields,
            'disability_type_ids' => $disabilityTypeIds,
        ];
    }

    private function generateDueDates($frequency, $months = [], $year = null, $dueDate = null)
    {
        // dd($frequency, $months, $year);
        $year = $year ?? now()->year;
        $dates = [];

        switch ($frequency) {

            case 'monthly':
                for ($m = 1; $m <= 12; $m++) {
                    $dates[] = Carbon::create($year, $m, 1)->endOfMonth();
                }
                break;

            case 'yearly':
                $dates[] = $dueDate ? Carbon::parse($dueDate) : Carbon::create($year, 12, 31);
                break;

            case 'others':
                if (!empty($months)) {
                    foreach ($months as $m) {
                        $dates[] = Carbon::create($year, $m, 1)->endOfMonth();
                    }
                }
                break;
        }

        return $dates;
    }
}
