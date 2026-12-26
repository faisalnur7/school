<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Models\Attendance;
use App\Models\AttendanceItem;
use App\Models\Certificate;
use App\Models\Division;
use App\Models\District;
use App\Models\Exam;
use App\Models\ExamMark;
use App\Models\Fee;
use App\Models\FeeSet;
use App\Models\Group;
use App\Models\PoliceStation;
use App\Models\PostOffice;
use App\Models\Profession;
use App\Models\SchoolClass;
use App\Models\SchoolSetting;
use App\Models\Section;
use App\Models\Subject;
use App\Models\SubjectClassAssignment;
use App\Models\Student;
use App\Models\StudentAcademicInformation;
use App\Models\StudentStatusLog;
use App\Models\StudentSubject;
use App\Models\CertificateTemplate;
use App\Services\GradingService;
use App\Services\ResultRankingService;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StudentLifecycleController extends Controller
{
    private const CERTIFICATE_STYLES = ['standard'];

    private function baseData(): array
    {
        return [
            'sessions' => AcademicSession::orderByDesc('id')->get(),
            'classes'  => SchoolClass::get(),
            'sections' => Section::orderBy('name_en')->get(),
            'groups'   => Group::orderBy('name_en')->get(),
        ];
    }

    private function certificateStyles(): array
    {
        return self::CERTIFICATE_STYLES;
    }

    private function normalizeCertificateStyle(?string $style, string $fallback = 'standard'): string
    {
        $style = strtolower(trim((string) $style));

        return in_array($style, $this->certificateStyles(), true) ? $style : $fallback;
    }

    private function certificateTemplateCatalog(): array
    {
        return [
            'transfer_certificate' => [
                'title' => 'Transfer Certificate',
                'subtitle' => 'Print a transfer certificate using the school certificate design.',
                'icon' => 'fa-scroll',
                'route' => 'students.tc',
                'pdf_route' => 'students.tc.pdf',
                'default_style' => 'standard',
                'placeholder_group' => 'transfer_certificate',
                'accent' => ['from' => '#0f766e', 'to' => '#0d9488'],
            ],
            'testimonial' => [
                'title' => 'Testimonial',
                'subtitle' => 'Print a testimonial with school and student placeholders.',
                'icon' => 'fa-certificate',
                'route' => 'students.testimonial',
                'pdf_route' => 'students.testimonial.pdf',
                'default_style' => 'standard',
                'placeholder_group' => 'testimonial',
                'accent' => ['from' => '#7c3aed', 'to' => '#5b21b6'],
            ],
        ];
    }

    private function certificatePlaceholderGroups(): array
    {
        return Certificate::placeholderGroups();
    }

    private function certificateTemplateBodyForSlug(string $slug): string
    {
        $definition = collect(Certificate::defaultTypeDefinitions())->firstWhere('slug', $slug);

        return $definition['templates'][0]['body'] ?? $this->schoolCertificateFallback($slug);
    }

    private function schoolCertificateFallback(string $slug): string
    {
        return match ($slug) {
            'transfer-certificate' => SchoolSetting::current()->transfer_certificate_template
                ?? Certificate::defaultTypeDefinitions()[0]['templates'][0]['body'],
            'testimonial' => SchoolSetting::current()->testimonial_template
                ?? Certificate::defaultTypeDefinitions()[1]['templates'][0]['body'],
            default => '',
        };
    }

    private function activeCertificateTemplate(Certificate $certificate): ?CertificateTemplate
    {
        return $certificate->currentTemplate();
    }

    private function certificateBySlug(string $slug): Certificate
    {
        Certificate::ensureDefaults();

        return Certificate::with(['templates', 'activeTemplate'])->where('slug', $slug)->firstOrFail();
    }

    private function renderTemplateText(?string $template, array $replacements): string
    {
        $template = trim((string) $template);
        $template = $template !== '' ? $template : '';

        $tokenMap = [];
        foreach (array_values($replacements) as $index => $value) {
            $tokenMap['__CERT_TOKEN_' . $index . '__'] = '<strong>' . e((string) $value) . '</strong>';
        }

        $rendered = str_replace(array_keys($replacements), array_keys($tokenMap), $template);
        $paragraphs = preg_split('/\R{2,}/', trim($rendered)) ?: [];

        return collect($paragraphs)
            ->filter(fn ($paragraph) => trim((string) $paragraph) !== '')
            ->map(function ($paragraph) use ($tokenMap) {
                $escaped = nl2br(e(trim((string) $paragraph)));

                return '<p>' . str_replace(array_keys($tokenMap), array_values($tokenMap), $escaped) . '</p>';
            })
            ->implode("\n");
    }

    private function pdfDownloadResponse(\Mpdf\Mpdf $mpdf, string $filename)
    {
        return response($mpdf->Output($filename, 'S'))
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'attachment; filename="' . $filename . '"');
    }

    private function certificateTemplateHtml(string $type, Student $student, ?StudentAcademicInformation $academicInfo, SchoolSetting $setting): string
    {
        $defaults = $this->certificateTemplateDefaults();
        $settingText = $type === 'testimonial'
            ? ($setting->testimonial_template ?? null)
            : ($setting->transfer_certificate_template ?? null);

        $template = trim((string) $settingText) !== '' ? $settingText : $defaults[$type];

        $replacements = [
            '{{ student.full_name_en }}' => $student->full_name_en ?? '',
            '{{ student.full_name_bn }}' => $student->full_name_bn ?? '',
            '{{ student.student_cid }}' => $student->student_cid ?? '',
            '{{ student.father_name }}' => $student->father_name ?? '',
            '{{ student.mother_name }}' => $student->mother_name ?? '',
            '{{ student.date_of_birth }}' => $student->date_of_birth ? $student->date_of_birth->format('d F Y') : '',
            '{{ student.birth_certificate_number }}' => $student->birth_certificate_number ?? '',
            '{{ academicInfo.schoolClass.name_en }}' => $academicInfo?->schoolClass?->name_en ?? '',
            '{{ academicInfo.section.name_en }}' => $academicInfo?->section?->name_en ?? '',
            '{{ academicInfo.academicSession.name_en }}' => $academicInfo?->academicSession?->name_en ?? '',
            '{{ academicInfo.roll }}' => (string) ($academicInfo?->roll ?? ''),
            '{{ academicInfo.checkout_date }}' => $academicInfo?->checkout_date ? $academicInfo->checkout_date->format('d F Y') : '',
            '{{ academicInfo.academic_status }}' => $academicInfo?->academic_status ? ucfirst($academicInfo->academic_status) : '',
            '{{ issueDate }}' => now()->format('d F Y'),
            '{{ setting.name }}' => $setting->name ?? config('app.name'),
            '{{ setting.address }}' => $setting->address ?? '',
        ];

        return $this->renderTemplateText($template, $replacements);
    }

    private const PROMOTION_MODE_MERIT = 'final_term_merit_list';
    private const PROMOTION_MODE_FAIL = 'n_subjects_fail';
    private const PROMOTION_MODE_CUSTOM = 'custom';

    private function promotionModes(): array
    {
        return [
            self::PROMOTION_MODE_MERIT => 'Final Term Merit List',
            self::PROMOTION_MODE_FAIL => 'N Subjects Fail',
            self::PROMOTION_MODE_CUSTOM => 'Custom',
        ];
    }

    private function normalizePromotionMode(?string $mode): string
    {
        $mode = trim((string) $mode);

        return match ($mode) {
            'merit', 'merit_list' => self::PROMOTION_MODE_MERIT,
            'fail', 'fail_based' => self::PROMOTION_MODE_FAIL,
            self::PROMOTION_MODE_CUSTOM => self::PROMOTION_MODE_CUSTOM,
            default => self::PROMOTION_MODE_MERIT,
        };
    }

    private function promotionFilterDefaults(Request $request): array
    {
        $sourceSessionId = $request->input('source_session_id', $request->input('academic_session_id'));
        $sourceClassId = $request->input('source_class_id', $request->input('school_class_id'));
        $targetSessionId = $request->input('target_session_id');
        $targetClassId = $request->input('target_class_id');
        $studentId = trim((string) $request->input('student_id', $request->input('student_cid', '')));
        $mode = $this->normalizePromotionMode($request->input('promotion_mode'));
        $failThreshold = $request->input('fail_threshold', 1);
        $subjectSettingsApplied = $request->boolean('subject_settings_applied');
        $subjectIds = collect($request->input('subject_ids', []))->map(fn ($id) => (int) $id)->values()->all();

        return [
            'source_session_id' => $sourceSessionId !== null && $sourceSessionId !== '' ? (string) $sourceSessionId : null,
            'source_class_id' => $sourceClassId !== null && $sourceClassId !== '' ? (string) $sourceClassId : null,
            'target_session_id' => $targetSessionId !== null && $targetSessionId !== '' ? (string) $targetSessionId : null,
            'target_class_id' => $targetClassId !== null && $targetClassId !== '' ? (string) $targetClassId : null,
            'student_id' => $studentId !== '' ? $studentId : null,
            'promotion_mode' => $mode,
            'fail_threshold' => $failThreshold !== null && $failThreshold !== '' ? (int) $failThreshold : 1,
            'subject_settings_applied' => $subjectSettingsApplied,
            'subject_ids' => $subjectIds,
        ];
    }

    private function resolvePromotionStudent(?string $studentId): ?Student
    {
        $studentId = trim((string) $studentId);

        if ($studentId === '') {
            return null;
        }

        return Student::query()
            ->where('student_cid', $studentId)
            ->orWhere('id', is_numeric($studentId) ? (int) $studentId : -1)
            ->first();
    }

    private function promotionSubjectPool(int $classId): \Illuminate\Support\Collection
    {
        return SubjectClassAssignment::query()
            ->with(['subject' => fn ($query) => $query->with('papers')])
            ->where('school_class_id', $classId)
            ->where('is_active', true)
            ->get();
    }

    private function promotionSubjectsForAcademicInfo(StudentAcademicInformation $info, \Illuminate\Support\Collection $assignments): \Illuminate\Support\Collection
    {
        $student = $info->student;

        return $assignments
            ->filter(function (SubjectClassAssignment $assignment) use ($info, $student) {
                if ($assignment->group_id !== null && (int) $assignment->group_id !== (int) $info->group_id) {
                    return false;
                }

                return $assignment->appliesToStudent(
                    $student?->gender,
                    $student?->religion
                );
            })
            ->flatMap(function (SubjectClassAssignment $assignment) {
                $subject = $assignment->subject;

                if (! $subject) {
                    return [];
                }

                if ($subject->is_parent && $subject->papers->isNotEmpty()) {
                    return $subject->papers;
                }

                return [$subject];
            })
            ->unique('id')
            ->values();
    }

    private function promotionAvailableSubjects(int $classId): \Illuminate\Support\Collection
    {
        return $this->promotionSubjectPool($classId)
            ->flatMap(function (SubjectClassAssignment $assignment) {
                $subject = $assignment->subject;
                if (! $subject) {
                    return [];
                }
                return $subject->is_parent && $subject->papers->isNotEmpty()
                    ? $subject->papers
                    : [$subject];
            })
            ->unique('id')
            ->sortBy(fn (Subject $subject) => $subject->name)
            ->values();
    }

    private function promotionCurrentAcademicInfos(array $filters): \Illuminate\Support\Collection
    {
        $student = $this->resolvePromotionStudent($filters['student_id'] ?? null);

        $query = StudentAcademicInformation::query()
            ->with(['student', 'academicSession', 'schoolClass', 'section', 'group'])
            ->where('academic_session_id', $filters['source_session_id'])
            ->where('school_class_id', $filters['source_class_id'])
            ->where('is_current', true)
            ->where('academic_status', 'active')
            ->orderByDesc('id');

        if ($student) {
            $query->where('student_id', $student->id);
        }

        return $query->get()
            ->unique('student_id')
            ->values();
    }

    private function promotionMetrics(int $sourceSessionId, int $sourceClassId, \Illuminate\Support\Collection $infos, array $filters = []): array
    {
        $assignments = $this->promotionSubjectPool($sourceClassId);
        $exam = Exam::query()
            ->where('academic_session_id', $sourceSessionId)
            ->where('type', Exam::TYPE_TERMINAL)
            ->where('status', Exam::STATUS_PUBLISHED)
            ->orderByDesc('end_date')
            ->orderByDesc('id')
            ->first();

        if (! $exam) {
            return [
                'exam' => null,
                'metrics' => $infos->mapWithKeys(function (StudentAcademicInformation $info, int $index) {
                    return [$info->student_id => [
                        'source_rank' => $index + 1,
                        'source_total' => 0,
                        'failed_subjects' => 0,
                        'source_fail_status' => 'Pending result data',
                    ]];
                })->all(),
            ];
        }

        $studentIds = $infos->pluck('student_id')->all();
        $marks = ExamMark::query()
            ->where('exam_id', $exam->id)
            ->whereIn('student_id', $studentIds)
            ->get()
            ->groupBy('student_id');
        $attendanceData = $this->getMeritAttendanceData($exam, $sourceClassId, $studentIds);

        $metrics = [];
        foreach ($infos as $info) {
            $subjects = $this->promotionSubjectsForAcademicInfo($info, $assignments);
            if (! empty($filters['subject_settings_applied'])) {
                $subjects = $subjects->whereIn('id', $filters['subject_ids'] ?? [])->values();
            }
            $studentMarks = $marks->get($info->student_id, collect());

            $total = 0.0;
            $failedSubjects = 0;
            $subjectCount = 0;
            $gpas = [];

            foreach ($subjects as $subject) {
                $subjectCount++;
                $config = $subject->getEffectiveMarksForClass($sourceClassId);
                $passMark = (float) ($config['pass_mark'] ?? 33);
                $mark = $studentMarks->firstWhere('subject_id', $subject->id);
                $obtained = $mark ? (float) $mark->total : 0.0;
                $isAbsent = ! $mark || (bool) $mark->is_absent;
                $isFailed = $isAbsent || $obtained < $passMark || (($mark->letter_grade ?? null) === 'F');

                $total += $obtained;
                $gpas[] = $isFailed ? 0 : (float) ($mark?->gpa ?? 0);
                if ($isFailed) {
                    $failedSubjects++;
                }
            }

            $gpa = GradingService::calculateGpa($gpas, $failedSubjects > 0);

            $metrics[$info->student_id] = [
                'source_rank' => 0,
                'source_total' => round($total, 2),
                'failed_subjects' => $failedSubjects,
                'subject_count' => $subjectCount,
                'gpa' => $gpa,
                'attendance' => $attendanceData['present_by_student'][$info->student_id] ?? 0,
                'source_fail_status' => $failedSubjects > 0 ? 'Failed in ' . $failedSubjects . ' subject(s)' : 'Passed',
            ];
        }

        $rankRows = $infos->mapWithKeys(fn (StudentAcademicInformation $info) => [
            $info->student_id => [
                'student' => $info->student,
                'metrics' => $metrics[$info->student_id],
            ],
        ])->all();
        $ranked = app(ResultRankingService::class)->rank(
            $rankRows,
            fn (array $row) => [
                'failed_subjects' => $row['metrics']['failed_subjects'],
                'total' => $row['metrics']['source_total'],
                'gpa' => $row['metrics']['gpa'],
                'attendance' => $row['metrics']['attendance'],
            ],
            fn (array $row) => $row['student']->student_cid ?? $row['student']->id,
        );
        foreach ($ranked as $studentId => $row) {
            $metrics[$studentId]['source_rank'] = $row['rank'];
        }

        return [
            'exam' => $exam,
            'metrics' => $metrics,
        ];
    }

    private function getMeritAttendanceData(Exam $exam, int $classId, array $studentIds): array
    {
        if (! $exam->start_date || ! $exam->academic_session_id) {
            return ['present_by_student' => []];
        }

        $periodStart = Carbon::create((int) ($exam->year ?: $exam->start_date->year), 1, 1)->startOfDay();
        $pairNo = (int) ($exam->pair_no ?: 1);
        if ($pairNo > 1) {
            $previousExam = Exam::query()
                ->where('academic_session_id', $exam->academic_session_id)
                ->where('type', Exam::TYPE_TERMINAL)
                ->where('pair_no', $pairNo - 1)
                ->first();
            if (! $previousExam?->end_date) {
                return ['present_by_student' => []];
            }
            $periodStart = $previousExam->end_date->copy()->addDay()->startOfDay();
        }

        $periodEnd = $exam->start_date->copy()->subDay()->endOfDay();
        if ($periodStart->greaterThan($periodEnd) || empty($studentIds)) {
            return ['present_by_student' => []];
        }

        $attendanceIds = Attendance::query()
            ->where('session_id', $exam->academic_session_id)
            ->where('class_id', $classId)
            ->whereBetween('date', [$periodStart->toDateString(), $periodEnd->toDateString()])
            ->pluck('id');

        return [
            'present_by_student' => AttendanceItem::query()
                ->whereIn('attendance_id', $attendanceIds)
                ->whereIn('student_id', $studentIds)
                ->where('status', 'present')
                ->selectRaw('student_id, COUNT(*) as present_days')
                ->groupBy('student_id')
                ->pluck('present_days', 'student_id')
                ->map(fn ($days) => (int) $days)
                ->all(),
        ];
    }

    private function promotionRowsForView(array $filters): \Illuminate\Support\Collection
    {
        $infos = $this->promotionCurrentAcademicInfos($filters);
        $metricBundle = $this->promotionMetrics((int) $filters['source_session_id'], (int) $filters['source_class_id'], $infos, $filters);
        $metrics = $metricBundle['metrics'];
        $mode = $filters['promotion_mode'];
        $targetSessionId = $filters['target_session_id'] ? (int) $filters['target_session_id'] : null;
        $targetClassId = $filters['target_class_id'] ? (int) $filters['target_class_id'] : null;

        $rows = $infos->map(function (StudentAcademicInformation $info) use ($metrics, $mode, $targetSessionId, $targetClassId) {
            $metric = $metrics[$info->student_id] ?? [
                'source_rank' => null,
                'source_total' => 0,
                'failed_subjects' => 0,
                'source_fail_status' => '—',
            ];

            $row = [
                'academic_info' => $info,
                'student' => $info->student,
                'source_rank' => $metric['source_rank'],
                'source_total' => $metric['source_total'],
                'failed_subjects' => $metric['failed_subjects'],
                'source_fail_status' => $metric['source_fail_status'],
                'selected' => true,
                'target_session_id' => $targetSessionId,
                'target_class_id' => $targetClassId,
                'target_section_id' => $targetClassId ? $this->targetSectionId($info->section, $targetClassId) : $info->section_id,
                'target_group_id' => $info->group_id,
                'target_roll' => null,
            ];

            return $row;
        });

        if ($mode === self::PROMOTION_MODE_FAIL) {
            $threshold = max(1, (int) ($filters['fail_threshold'] ?? 1));

            $rows = $rows->filter(fn (array $row) => ($row['failed_subjects'] ?? 0) >= $threshold)->values();
        }

        return match ($mode) {
            self::PROMOTION_MODE_FAIL => $rows->sort(function (array $a, array $b) {
                if ($a['failed_subjects'] !== $b['failed_subjects']) {
                    return $b['failed_subjects'] <=> $a['failed_subjects'];
                }

                if ($a['source_rank'] !== $b['source_rank']) {
                    return $a['source_rank'] <=> $b['source_rank'];
                }

                return strcasecmp($a['student']?->full_name_en ?? '', $b['student']?->full_name_en ?? '');
            })->values(),
            default => $rows->sort(function (array $a, array $b) {
                if ($a['source_rank'] !== $b['source_rank']) {
                    return $a['source_rank'] <=> $b['source_rank'];
                }

                if ($a['source_total'] !== $b['source_total']) {
                    return $b['source_total'] <=> $a['source_total'];
                }

                return strcasecmp($a['student']?->full_name_en ?? '', $b['student']?->full_name_en ?? '');
            })->values(),
        };
    }

    /**
     * Sections belong to one class, so a promoted student moves to the target class's
     * section of the same name (same shift and version when there is one).
     */
    private function targetSectionId(?Section $source, int $targetClassId): ?int
    {
        if (! $source || (int) $source->school_class_id === $targetClassId) {
            return $source?->id;
        }

        $sameName = Section::query()
            ->where('school_class_id', $targetClassId)
            ->where('name_en', $source->name_en)
            ->orderBy('id')
            ->get();

        $exact = $sameName->first(fn (Section $section) => $section->shift_id === $source->shift_id && $section->version_id === $source->version_id);

        return ($exact ?? $sameName->first())?->id;
    }

    private function rollBucket(?int $sectionId, ?int $groupId): string
    {
        return $sectionId . ':' . $groupId;
    }

    /** Students already in one target section and group, in their current roll order. */
    private function targetRollHolders(int $sessionId, int $classId, ?int $sectionId, ?int $groupId): \Illuminate\Support\Collection
    {
        return StudentAcademicInformation::query()
            ->with(['student', 'section', 'group'])
            ->where('academic_session_id', $sessionId)
            ->where('school_class_id', $classId)
            ->where('section_id', $sectionId)
            ->where('group_id', $groupId)
            ->get()
            ->sortBy([
                fn ($a, $b) => (filled($a->roll) ? (int) $a->roll : PHP_INT_MAX) <=> (filled($b->roll) ? (int) $b->roll : PHP_INT_MAX),
                fn ($a, $b) => $a->id <=> $b->id,
            ])
            ->values();
    }

    /** Promoted students take rolls 1, 2, 3… within each section and group, in list order. */
    private function applySequentialTargetRolls(\Illuminate\Support\Collection $rows): \Illuminate\Support\Collection
    {
        $lastRolls = [];

        return $rows->values()->map(function (array $row) use (&$lastRolls) {
            $bucket = $this->rollBucket($row['target_section_id'], $row['target_group_id']);
            $row['target_roll'] = $lastRolls[$bucket] = ($lastRolls[$bucket] ?? 0) + 1;

            return $row;
        });
    }

    /** Students already in the target class, with the roll each moves to: after the promoted ones. */
    private function existingTargetStudents(\Illuminate\Support\Collection $rows, int $sessionId, int $classId): \Illuminate\Support\Collection
    {
        return $rows->groupBy(fn (array $row) => $this->rollBucket($row['target_section_id'], $row['target_group_id']))
            ->flatMap(function (\Illuminate\Support\Collection $bucketRows, string $bucket) use ($sessionId, $classId) {
                $first = $bucketRows->first();
                $next = (int) $bucketRows->max('target_roll');

                return $this->targetRollHolders($sessionId, $classId, $first['target_section_id'], $first['target_group_id'])
                    ->map(function (StudentAcademicInformation $info) use ($bucket, &$next) {
                        return ['academic_info' => $info, 'bucket' => $bucket, 'new_roll' => ++$next];
                    });
            })
            ->values();
    }

    private function applyPromotedStudentFees(StudentAcademicInformation $academicInfo): void
    {
        $student = $academicInfo->student;
        if (! $student) {
            return;
        }

        $feeSets = FeeSet::with('items.category')
            ->where('school_class_id', $academicInfo->school_class_id)
            ->where('academic_session_id', $academicInfo->academic_session_id)
            ->get();

        $studentType = $student->academicInformations()->count() > 1 ? 'old' : 'new';

        foreach ($feeSets as $feeSet) {
            $applicableAmount = $feeSet->items->filter(fn ($item) =>
                in_array($item->category->student_type ?? 'both', ['both', $studentType], true)
            )->sum('amount');

            if ($applicableAmount <= 0) {
                continue;
            }

            foreach ($this->generateFeeDueDates($feeSet->frequency, AcademicSession::yearFor($feeSet->academic_session_id), $feeSet->month, $feeSet->due_date) as $dueDate) {
                Fee::updateOrCreate(
                    [
                        'student_id' => $student->id,
                        'fee_set_id' => $feeSet->id,
                        'due_date' => $dueDate,
                    ],
                    [
                        'amount' => $applicableAmount,
                        'status' => 'pending',
                    ]
                );
            }
        }
    }

    private function applyPromotedStudentSubjects(StudentAcademicInformation $academicInfo): void
    {
        $student = $academicInfo->student;
        if (! $student) {
            return;
        }

        $gender = $student->gender == 1 ? 'male' : 'female';
        $religion = Student::religionTokenFromId($student->religion);

        $assignments = SubjectClassAssignment::query()
            ->where('school_class_id', $academicInfo->school_class_id)
            ->where(function ($query) use ($academicInfo) {
                $query->whereNull('group_id')
                    ->orWhere('group_id', $academicInfo->group_id);
            })
            ->where('is_compulsory', true)
            ->where('is_active', true)
            ->with('subject')
            ->get()
            ->filter(fn (SubjectClassAssignment $assignment) => $assignment->appliesToStudent($gender, $religion))
            ->values();

        foreach ($assignments as $assignment) {
            $subject = $assignment->subject;
            if (! $subject) {
                continue;
            }

            StudentSubject::updateOrCreate(
                [
                    'student_id' => $student->id,
                    'subject_id' => $subject->id,
                    'academic_session_id' => $academicInfo->academic_session_id,
                ],
                [
                    'school_class_id' => $academicInfo->school_class_id,
                    'is_optional' => false,
                    'is_mandatory' => true,
                ]
            );
        }
    }

    private function generateFeeDueDates(string $frequency, int $year, $month = null, $dueDate = null): array
    {
        $dates = [];

        switch ($frequency) {
            case 'monthly':
                for ($m = 1; $m <= 12; $m++) {
                    $dates[] = Carbon::create($year, $m, 1)->endOfMonth()->toDateString();
                }
                break;
            case 'yearly':
                $dates[] = $dueDate ? Carbon::parse($dueDate)->toDateString() : Carbon::create($year, 12, 31)->toDateString();
                break;
            case 'others':
                if (! empty($month)) {
                    $dates[] = Carbon::create($year, (int) $month, 1)->endOfMonth()->toDateString();
                }
                break;
        }

        return $dates;
    }

    private function applyPromotedStudentLifecycleData(StudentAcademicInformation $academicInfo): void
    {
        $this->applyPromotedStudentFees($academicInfo);
        $this->applyPromotedStudentSubjects($academicInfo);
    }

    private function promotionIndexValidationRules(): array
    {
        return [
            'source_session_id' => ['required_with:source_class_id', 'exists:academic_sessions,id'],
            'source_class_id'   => ['required_with:source_session_id', 'exists:school_classes,id'],
            'target_session_id' => ['nullable', 'exists:academic_sessions,id'],
            'target_class_id'   => ['nullable', 'exists:school_classes,id'],
            'student_id'        => ['nullable', 'string', 'max:255'],
            'promotion_mode'    => ['nullable'],
            'fail_threshold'    => ['nullable', 'integer', 'min:1'],
            'subject_settings_applied' => ['nullable', 'boolean'],
            'subject_ids'       => ['sometimes', 'array'],
            'subject_ids.*'     => ['integer'],
        ];
    }

    /** The highest roll already given in the class each student would repeat; repeaters are numbered after it. */
    private function withRepeatRollBases(\Illuminate\Support\Collection $rows, int $sessionId, int $classId): \Illuminate\Support\Collection
    {
        $bases = [];

        return $rows->map(function (array $row) use (&$bases, $sessionId, $classId) {
            $info = $row['academic_info'];
            $bucket = $this->rollBucket($info->section_id, $info->group_id);

            $row['repeat_bucket'] = $bucket;
            $row['repeat_base'] = $bases[$bucket] ??= $this->lastRoll($sessionId, $classId, $info->section_id, $info->group_id);

            return $row;
        });
    }

    private function lastRoll(int $sessionId, int $classId, ?int $sectionId, ?int $groupId): int
    {
        return (int) $this->targetRollHolders($sessionId, $classId, $sectionId, $groupId)->max(fn (StudentAcademicInformation $info) => (int) $info->roll);
    }

    private function selectedPromotionRows(array $rows): array
    {
        return array_values(array_filter($rows, fn (array $row) => ! empty($row['selected'])));
    }

    private function preparePromotionStorePayload(Request $request): array
    {
        return [
            'source_session_id' => $request->input('source_session_id', $request->input('academic_session_id')),
            'source_class_id' => $request->input('source_class_id', $request->input('school_class_id')),
            'target_session_id' => $request->input('target_session_id'),
            'target_class_id' => $request->input('target_class_id'),
            'student_id' => $request->input('student_id', $request->input('student_cid')),
            'promotion_mode' => $this->normalizePromotionMode($request->input('promotion_mode')),
            'fail_threshold' => $request->input('fail_threshold', 1),
            'promotions' => $request->input('promotions', []),
        ];
    }

    // ─── A. New Admission ────────────────────────────────────────────────────

    public function admissionForm()
    {
        return view('pages.students.lifecycle.admission', [
            'academicSessions' => AcademicSession::all(),
            'classes'          => SchoolClass::all(),
            'sections'         => Section::all(),
            'groups'           => Group::all(),
            'divisions'        => Division::all(),
            'addressOptions'   => \App\Support\AddressOptions::forSelections(\App\Support\AddressOptions::selectionsFrom(['present', 'permanent'], null)),
            'feeSets'          => FeeSet::all(),
            'professions'      => Profession::orderBy('name')->get(),
            'nextStudentCid'   => Student::generateNextCid(),
        ]);
    }

    public function admissionStore(Request $request)
    {
        return app(StudentController::class)->store($request);
    }

    // ─── B. Promote Students ─────────────────────────────────────────────────

    public function promoteIndex(Request $request)
    {
        $filters = $this->promotionFilterDefaults($request);

        if (filled($filters['source_session_id']) || filled($filters['source_class_id'])) {
            $validator = Validator::make($filters, $this->promotionIndexValidationRules());
            $validator->validate();
        }

        $students = collect();
        $existingStudents = collect();
        $canRepeat = false;
        $availableSubjects = ! empty($filters['source_class_id'])
            ? $this->promotionAvailableSubjects((int) $filters['source_class_id'])
            : collect();
        if (! empty($filters['source_session_id']) && ! empty($filters['source_class_id'])) {
            $students = $this->promotionRowsForView($filters);

            if ($students->isNotEmpty() && ! empty($filters['target_session_id']) && ! empty($filters['target_class_id'])) {
                $students = $this->applySequentialTargetRolls($students);
                $existingStudents = $this->existingTargetStudents($students, (int) $filters['target_session_id'], (int) $filters['target_class_id']);

                // A repeater stays in the source class, so there is nothing to tick when both classes are the same.
                $canRepeat = (int) $filters['target_class_id'] !== (int) $filters['source_class_id'];
                if ($canRepeat) {
                    $students = $this->withRepeatRollBases($students, (int) $filters['target_session_id'], (int) $filters['source_class_id']);
                }
            }
        }

        return view('pages.students.lifecycle.promote', array_merge($this->baseData(), [
            'students' => $students,
            'existingStudents' => $existingStudents,
            'canRepeat' => $canRepeat,
            'filters' => $filters,
            'promotionModes' => $this->promotionModes(),
            'availableSubjects' => $availableSubjects,
        ]));
    }

    public function promoteStore(Request $request)
    {
        $payload = $this->preparePromotionStorePayload($request);

        $validated = Validator::make($payload, [
            'source_session_id' => ['required', 'exists:academic_sessions,id'],
            'source_class_id'   => ['required', 'exists:school_classes,id'],
            'target_session_id' => ['required', 'exists:academic_sessions,id', 'different:source_session_id'],
            'target_class_id'   => ['required', 'exists:school_classes,id'],
            'student_id'        => ['nullable', 'string', 'max:255'],
            'promotion_mode'    => ['required', 'in:' . implode(',', array_keys($this->promotionModes()))],
            'fail_threshold'    => ['nullable', 'integer', 'min:1'],
            'promotions'        => ['required', 'array', 'min:1'],
        ])->validate();

        $selectedRows = $this->selectedPromotionRows($validated['promotions']);
        if (empty($selectedRows)) {
            return back()->withErrors(['promotions' => 'Select at least one student to promote.'])->withInput();
        }

        // Rows ticked "Repeat" stay in the source class and get their roll here, not from the form.
        $canRepeat = (int) $validated['target_class_id'] !== (int) $validated['source_class_id'];
        $selectedRows = array_map(fn (array $row) => ['repeat' => $canRepeat && ! empty($row['repeat'])] + $row, $selectedRows);

        foreach ($selectedRows as $index => $row) {
            Validator::make($row, [
                'selected' => ['nullable'],
                'source_academic_information_id' => ['required', 'exists:student_academic_information,id'],
                'student_id' => ['required'],
                'target_roll' => $row['repeat'] ? ['nullable'] : ['required', 'integer', 'min:1'],
                'target_section_id' => ['nullable', 'exists:sections,id'],
                'target_group_id' => ['nullable', 'exists:groups,id'],
            ])->validate();
        }

        // Rolls are numbered per section and group, and can be edited in any mode.
        $rollKeys = collect($selectedRows)->reject(fn (array $row) => $row['repeat'])->map(fn (array $row) => implode(':', [
            $row['target_section_id'] ?? '',
            $row['target_group_id'] ?? '',
            (int) $row['target_roll'],
        ]));

        if ($rollKeys->unique()->count() !== $rollKeys->count()) {
            return back()->withErrors(['promotions' => 'Target rolls must be unique within a section and group.'])->withInput();
        }

        $movedCount = 0;
        $retainedCount = count(array_filter($selectedRows, fn (array $row) => $row['repeat']));

        try {
            DB::transaction(function () use ($validated, $selectedRows, &$movedCount) {
                $promoted = collect();

                foreach ($selectedRows as $row) {
                    $source = StudentAcademicInformation::query()
                        ->with(['student', 'section'])
                        ->whereKey($row['source_academic_information_id'])
                        ->lockForUpdate()
                        ->firstOrFail();

                    if ((int) $source->academic_session_id !== (int) $validated['source_session_id'] || (int) $source->school_class_id !== (int) $validated['source_class_id']) {
                        throw ValidationException::withMessages([
                            'promotions' => 'One or more selected rows do not belong to the chosen source session/class.',
                        ]);
                    }

                    if (! $source->is_current) {
                        throw ValidationException::withMessages([
                            'promotions' => 'Only current academic information records can be promoted.',
                        ]);
                    }

                    $existingTarget = StudentAcademicInformation::query()
                        ->where('student_id', $source->student_id)
                        ->where('academic_session_id', $validated['target_session_id'])
                        ->lockForUpdate()
                        ->exists();

                    if ($existingTarget) {
                        throw ValidationException::withMessages([
                            'target_session_id' => 'One or more students already have a record for the target session.',
                        ]);
                    }

                    StudentAcademicInformation::query()
                        ->where('student_id', $source->student_id)
                        ->where('is_current', true)
                        ->lockForUpdate()
                        ->auditedUpdate(['is_current' => false]);

                    $classId = (int) ($row['repeat'] ? $source->school_class_id : $validated['target_class_id']);
                    $promotionStatus = $classId === (int) $source->school_class_id ? 'retained' : 'promoted';

                    if ($row['repeat']) {
                        $sectionId = $source->section_id;
                        $groupId = $source->group_id;
                        $roll = $this->lastRoll((int) $validated['target_session_id'], $classId, $sectionId, $groupId) + 1;
                    } else {
                        $sectionId = filled($row['target_section_id'] ?? null) ? $row['target_section_id'] : $this->targetSectionId($source->section, $classId);
                        $groupId = filled($row['target_group_id'] ?? null) ? $row['target_group_id'] : $source->group_id;
                        $roll = $row['target_roll'];
                    }

                    $newAcademicInfo = StudentAcademicInformation::create([
                        'student_id' => $source->student_id,
                        'academic_session_id' => $validated['target_session_id'],
                        'school_class_id' => $classId,
                        'section_id' => $sectionId,
                        'group_id' => $groupId,
                        'roll' => $roll,
                        'academic_status' => 'active',
                        'promotion_status' => $promotionStatus,
                        'is_current' => true,
                        'previous_academic_information_id' => $source->id,
                        'is_repeater' => StudentAcademicInformation::suggestRepeater($source->student_id, (int) $validated['target_session_id'], $classId, $source->id, $promotionStatus),
                    ]);

                    $newAcademicInfo->loadMissing('student');
                    $this->applyPromotedStudentLifecycleData($newAcademicInfo);
                    // Only those who join the target class push its existing students down.
                    if (! $row['repeat']) {
                        $promoted->push($newAcademicInfo);
                    }
                }

                $movedCount = $this->moveExistingStudentsAfter($promoted);
            });
        } catch (UniqueConstraintViolationException) {
            return back()->withErrors(['target_session_id' => 'One or more students already have a record for the target session.'])->withInput();
        }

        return redirect()->route('students.promote', array_filter([
            'source_session_id' => $validated['source_session_id'],
            'source_class_id' => $validated['source_class_id'],
            'target_session_id' => $validated['target_session_id'],
            'target_class_id' => $validated['target_class_id'],
            'student_id' => $validated['student_id'] ?? null,
            'promotion_mode' => $validated['promotion_mode'],
            'fail_threshold' => $validated['fail_threshold'] ?? null,
        ], fn ($value) => $value !== null && $value !== ''))
            ->with('success', (count($selectedRows) - $retainedCount) . ' student(s) promoted successfully.'
                . ($retainedCount ? ' ' . $retainedCount . ' student(s) retained in the same class.' : '')
                . ($movedCount ? ' ' . $movedCount . ' student(s) already in the class moved to later rolls.' : ''));
    }

    /** Renumbers everyone who was already in the class to follow the newly promoted students. */
    private function moveExistingStudentsAfter(\Illuminate\Support\Collection $promoted): int
    {
        $moved = 0;

        foreach ($promoted->groupBy(fn (StudentAcademicInformation $info) => $this->rollBucket($info->section_id, $info->group_id)) as $bucket) {
            $first = $bucket->first();
            $next = (int) $bucket->max(fn (StudentAcademicInformation $info) => (int) $info->roll);

            $existing = $this->targetRollHolders($first->academic_session_id, $first->school_class_id, $first->section_id, $first->group_id)
                ->whereNotIn('id', $bucket->pluck('id'));

            foreach ($existing as $info) {
                $next++;
                if ((string) $info->roll !== (string) $next) {
                    StudentAcademicInformation::whereKey($info->id)->auditedUpdate(['roll' => (string) $next]);
                    $moved++;
                }
            }
        }

        return $moved;
    }

    // ─── C. Mid-Year Correction ──────────────────────────────────────────────

    public function correctionIndex(Request $request)
    {
        $students = collect();
        if ($request->filled(['academic_session_id', 'school_class_id'])) {
            $students = StudentAcademicInformation::with(['student', 'section', 'group'])
                ->where('academic_session_id', $request->academic_session_id)
                ->where('school_class_id', $request->school_class_id)
                ->where('is_current', true)
                ->get();
        }

        return view('pages.students.lifecycle.correction', array_merge($this->baseData(), compact('students')));
    }

    public function correctionUpdate(Request $request, $id)
    {
        $request->validate([
            'school_class_id' => 'required|exists:school_classes,id',
            'section_id'      => 'required|exists:sections,id',
        ]);

        $record = StudentAcademicInformation::findOrFail($id);
        $record->update($request->only(['school_class_id', 'section_id', 'group_id', 'roll']));

        return back()->with('success', 'Record updated. No new session record was created.');
    }

    // ─── D. Student Checkout ─────────────────────────────────────────────────

    public function checkoutIndex(Request $request)
    {
        $students = collect();

        $studentCid = trim((string) $request->input('student_cid', ''));

        if ($studentCid !== '') {
            $students = StudentAcademicInformation::with(['student', 'section'])
                ->whereHas('student', function ($query) use ($studentCid) {
                    $query->where('student_cid', $studentCid);
                })
                ->where('is_current', true)
                ->where('academic_status', 'active')
                ->when($request->filled('academic_session_id'), function ($query) use ($request) {
                    $query->where('academic_session_id', $request->academic_session_id);
                })
                ->when($request->filled('school_class_id'), function ($query) use ($request) {
                    $query->where('school_class_id', $request->school_class_id);
                })
                ->get();
        } elseif ($request->filled(['academic_session_id', 'school_class_id'])) {
            $students = StudentAcademicInformation::with(['student', 'section'])
                ->where('academic_session_id', $request->academic_session_id)
                ->where('school_class_id', $request->school_class_id)
                ->where('is_current', true)
                ->where('academic_status', 'active')
                ->get();
        }

        $pendingFeesByStudent = Fee::with('feeSet')
            ->whereIn('student_id', $students->pluck('student_id')->all())
            ->where('is_active', 1)
            ->where('status', '!=', 'paid')
            ->whereRaw('(amount - COALESCE(scholarship_discount,0) - COALESCE(paid_amount,0)) > 0')
            ->orderBy('due_date')
            ->get()
            ->groupBy('student_id');

        $students = $students->map(function ($rec) use ($pendingFeesByStudent) {
            $rec->pendingFees = $pendingFeesByStudent->get($rec->student_id, collect());
            $rec->totalDue = $rec->pendingFees->sum(
                fn($f) => max(0, $f->amount - ($f->scholarship_discount ?? 0) - ($f->paid_amount ?? 0))
            );

            return $rec;
        });

        return view('pages.students.lifecycle.checkout', array_merge($this->baseData(), compact('students')));
    }

    public function checkoutStore(Request $request, $id)
    {
        $isDropout = $request->input('checkout_type') === 'dropout';

        $request->validate([
            'checkout_type' => ['required', Rule::in(StudentAcademicInformation::CHECKOUT_STATUSES)],
            'checkout_date' => 'required|date',
            'last_attended_date' => 'nullable|date|before_or_equal:checkout_date',
            'dropout_reason_id' => [$isDropout ? 'required' : 'nullable', 'integer', 'exists:dropout_reasons,id'],
            'notes'         => ['nullable', 'string', 'max:1000'],
            'immediate_checkout' => 'nullable|boolean',
        ], [
            'dropout_reason_id.required' => __('Choose why the student dropped out.'),
        ]);

        $record = StudentAcademicInformation::where('id', $id)
            ->where('is_current', true)
            ->where('academic_status', 'active')
            ->firstOrFail();

        if ($isDropout) {
            $switchedOff = DB::transaction(fn () => $this->markDropout($record, $request));

            return redirect()->route('students.checkout')->with(
                'success',
                'Student marked as a dropout. ' . $switchedOff . ' unpaid fee(s) due after ' . Carbon::parse($request->checkout_date)->format('d M Y') . ' were switched off; earlier dues stay on record.'
            );
        }

        $totalDue = Fee::where('student_id', $record->student_id)
            ->where('is_active', 1)
            ->where('status', '!=', 'paid')
            ->whereRaw('(amount - COALESCE(scholarship_discount,0) - COALESCE(paid_amount,0)) > 0')
            ->sum(DB::raw('amount - COALESCE(scholarship_discount,0) - COALESCE(paid_amount,0)'));

        $isImmediateCheckout = $request->boolean('immediate_checkout');

        if ($totalDue > 0 && ! $isImmediateCheckout) {
            return back()->withErrors([
                'checkout_type' => 'Cannot checkout: student has pending dues of ' . number_format($totalDue, 2) . '. Please clear all fees first or use Immediate Checkout.',
            ]);
        }

        DB::transaction(function () use ($record, $request, $isImmediateCheckout) {
            if ($isImmediateCheckout) {
                Fee::where('student_id', $record->student_id)
                    ->where('is_active', 1)
                    ->where('status', '!=', 'paid')
                    ->whereRaw('(amount - COALESCE(scholarship_discount,0) - COALESCE(paid_amount,0)) > 0')
                    ->auditedUpdate(['is_active' => 0]);
            }

            $this->checkOut($record, $request->checkout_type, $request->checkout_date, $request->notes);
        });

        return redirect()->route('students.checkout')->with('success', 'Student checked out. Record preserved for history.');
    }

    /**
     * A dropout stopped attending. Dues up to the dropout date stay owed; unpaid fees
     * due after it are switched off, and their ids are logged so a restore can switch
     * the same fees back on. Partly paid fees are left alone. Returns how many were switched off.
     */
    private function markDropout(StudentAcademicInformation $record, Request $request): int
    {
        $dropoutDate = Carbon::parse($request->checkout_date)->toDateString();

        $feeIds = Fee::where('student_id', $record->student_id)
            ->where('is_active', 1)
            ->where('status', '!=', 'paid')
            ->where(fn ($query) => $query->whereNull('paid_amount')->orWhere('paid_amount', '<=', 0))
            ->whereNotNull('due_date')
            ->whereDate('due_date', '>', $dropoutDate)
            ->pluck('id')
            ->all();

        if ($feeIds) {
            Fee::whereIn('id', $feeIds)->auditedUpdate(['is_active' => 0]);
        }

        $this->checkOut($record, 'dropout', $dropoutDate, $request->notes, $request->input('last_attended_date'), $feeIds, (int) $request->input('dropout_reason_id'));

        return count($feeIds);
    }

    private function checkOut(StudentAcademicInformation $record, string $status, string $date, ?string $notes, ?string $lastAttended = null, array $feeIds = [], ?int $dropoutReasonId = null): void
    {
        $record->update([
            'academic_status' => $status,
            'is_current'      => false,
            'checkout_date'   => $date,
            'notes'           => $notes,
        ]);

        Student::where('id', $record->student_id)->auditedUpdate([
            'status' => 0,
        ]);

        StudentStatusLog::create([
            'student_id' => $record->student_id,
            'student_academic_information_id' => $record->id,
            'action' => StudentStatusLog::ACTION_CHECKOUT,
            'status' => $status,
            'effective_date' => $date,
            'last_attended_date' => filled($lastAttended) ? $lastAttended : null,
            'reason' => $notes,
            'fee_ids' => $feeIds ?: null,
            'user_id' => auth()->id(),
            'dropout_reason_id' => $dropoutReasonId ?: null,
        ]);
    }

    public function restoreCheckedOut($id)
    {
        [$studentName, $reactivated, $wasDropout] = DB::transaction(function () use ($id) {
            $record = StudentAcademicInformation::query()
                ->whereKey($id)
                ->where('is_current', false)
                ->whereIn('academic_status', StudentAcademicInformation::CHECKOUT_STATUSES)
                ->lockForUpdate()
                ->firstOrFail();

            $student = Student::query()
                ->whereKey($record->student_id)
                ->lockForUpdate()
                ->firstOrFail();

            $hasAnotherCurrentRecord = StudentAcademicInformation::query()
                ->where('student_id', $record->student_id)
                ->where('is_current', true)
                ->exists();

            if ($hasAnotherCurrentRecord) {
                throw ValidationException::withMessages([
                    'student' => 'This student already has another current academic record. Review the student history before restoring this record.',
                ]);
            }

            $leftWith = $record->academic_status;
            $reactivated = 0;
            if ($leftWith === 'dropout') {
                $feeIds = $record->statusLogs()
                    ->where('action', StudentStatusLog::ACTION_CHECKOUT)
                    ->latest('id')
                    ->value('fee_ids');
                $feeIds = is_array($feeIds) ? $feeIds : (json_decode((string) $feeIds, true) ?: []);
                if ($feeIds) {
                    $reactivated = Fee::whereIn('id', $feeIds)->where('is_active', 0)->auditedUpdate(['is_active' => 1]);
                }
            }

            $record->update([
                'academic_status' => 'active',
                'is_current'      => true,
                'checkout_date'   => null,
            ]);

            $student->update(['status' => 1]);

            StudentStatusLog::create([
                'student_id' => $record->student_id,
                'student_academic_information_id' => $record->id,
                'action' => StudentStatusLog::ACTION_RESTORE,
                'status' => $leftWith,
                'effective_date' => now()->toDateString(),
                'fee_ids' => null,
                'user_id' => auth()->id(),
            ]);

            return [$student->full_name_en ?: $student->full_name_bn ?: $student->student_cid, $reactivated, $leftWith === 'dropout'];
        });

        $message = $wasDropout
            ? "{$studentName} was restored successfully. {$reactivated} fee(s) switched off at dropout were switched back on."
            : "{$studentName} was restored successfully. Existing fee records were left unchanged.";

        return redirect()->route('students.checked-out')->with('success', $message);
    }

    public function checkedOutIndex(Request $request)
    {
        $status = in_array($request->input('status'), StudentAcademicInformation::CHECKOUT_STATUSES, true) ? $request->input('status') : 'all';

        $base = StudentAcademicInformation::query()
            ->where('is_current', false)
            ->whereIn('academic_status', StudentAcademicInformation::CHECKOUT_STATUSES)
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = trim($request->search);
                $q->whereHas('student', function ($sq) use ($search) {
                    $sq->where('full_name_en', 'like', "%{$search}%")
                        ->orWhere('full_name_bn', 'like', "%{$search}%")
                        ->orWhere('student_cid', 'like', "%{$search}%");
                });
            });

        $statusCounts = (clone $base)->toBase()
            ->select('academic_status', DB::raw('COUNT(*) as total'))
            ->groupBy('academic_status')
            ->pluck('total', 'academic_status');

        $records = $base->with(['student', 'academicSession', 'schoolClass', 'section', 'group', 'statusLogs' => fn ($q) => $q->where('action', StudentStatusLog::ACTION_CHECKOUT)->latest('id')])
            ->when($status !== 'all', fn ($q) => $q->where('academic_status', $status))
            ->orderByDesc('checkout_date')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('pages.students.lifecycle.checked-out', compact('records', 'status', 'statusCounts'));
    }

    // ─── E. Academic History ─────────────────────────────────────────────────

    public function historyIndex(Request $request)
    {
        $students = collect();
        if ($request->filled('search')) {
            $q = $request->search;
            $students = Student::where('full_name_en', 'like', "%{$q}%")
                ->orWhere('full_name_bn', 'like', "%{$q}%")
                ->orWhere('student_cid', 'like', "%{$q}%")
                ->with(['latestAcademicInformation.schoolClass', 'latestAcademicInformation.academicSession'])
                ->limit(30)->get();
        }

        return view('pages.students.lifecycle.history-index', compact('students'));
    }

    public function historyShow(Student $student)
    {
        $records = StudentAcademicInformation::with(['academicSession', 'schoolClass', 'section', 'group'])
            ->where('student_id', $student->id)
            ->orderByDesc('academic_session_id')
            ->get();

        $statusLogs = StudentStatusLog::with(['user', 'dropoutReason', 'academicInformation.schoolClass', 'academicInformation.academicSession'])
            ->where('student_id', $student->id)
            ->latest('effective_date')
            ->latest('id')
            ->get();

        return view('pages.students.lifecycle.history-show', compact('student', 'records', 'statusLogs'));
    }

    // ─── F. Certificates ─────────────────────────────────────────────────────

    private function certificateData(Student $student, ?StudentAcademicInformation $academicInfo = null): array
    {
        $student->loadMissing([
            'presentDivision',
            'presentDistrict',
            'presentPoliceStation',
            'presentPostOffice',
            'permanentDivision',
            'permanentDistrict',
            'permanentPoliceStation',
            'permanentPostOffice',
        ]);

        $academicInfo ??= StudentAcademicInformation::with(['academicSession', 'schoolClass', 'section', 'group'])
            ->where('student_id', $student->id)
            ->orderByDesc('id')
            ->first();
        $setting = SchoolSetting::current();
        $principalPhone = trim((string) ($setting->principal_phone ?? ''));
        if ($principalPhone === '') {
            $principalPhone = trim((string) ($setting->contact_number_1 ?? ''))
                ?: trim((string) ($setting->contact_number_2 ?? ''));
        }

        return [
            'student'      => $student,
            'academicInfo' => $academicInfo,
            'leavingReason' => $this->certificateLeavingReason($academicInfo),
            'setting'      => $setting,
            'principal'    => [
                'designation' => trim((string) ($setting->principal_designation ?? '')) ?: 'Principal',
                'name'        => trim((string) ($setting->principal_name ?? '')),
                'school_name' => trim((string) ($setting->principal_school_name ?? '')) ?: trim((string) ($setting->name ?? config('app.name', 'School'))),
                'phone'       => $principalPhone,
            ],
            'issueDate'    => now()->format('d F Y'),
            'styles'       => $this->certificateStyles(),
            'isPdf'        => false,
        ];
    }

    private function certificateLeavingReason(?StudentAcademicInformation $academicInfo): string
    {
        $notes = trim((string) ($academicInfo?->notes ?? ''));
        if ($notes !== '') {
            return $notes;
        }

        return match ($academicInfo?->academic_status) {
            'transferred' => 'Transfer of residence',
            'graduated' => 'Promotion to another institution',
            'withdrawn' => 'Guardian request',
            'expelled' => 'Disciplinary action',
            'dropout' => 'Discontinued studies',
            default => 'No reason provided',
        };
    }

    public function certificateIndex(Request $request)
    {
        Certificate::ensureDefaults();

        if ($request->filled('search')) {
            $q = $request->search;
            $students = Student::where('full_name_en', 'like', "%{$q}%")
                ->orWhere('student_cid', $q)
                ->with(['latestAcademicInformation.schoolClass', 'latestAcademicInformation.academicSession'])
                ->limit(20)->get();
        } else {
            $students = collect();
        }

        return view('pages.students.lifecycle.certificates', [
            'students' => $students,
            'certificates' => Certificate::with(['templates', 'activeTemplate'])->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    private function certificateTemplateHtmlForCertificate(Certificate $certificate, Student $student, ?StudentAcademicInformation $academicInfo, SchoolSetting $setting): string
    {
        $template = $this->activeCertificateTemplate($certificate);
        $templateBody = trim((string) ($template?->body ?? ''));

        if ($templateBody === '') {
            $templateBody = $this->schoolCertificateFallback($certificate->slug ?? '');
        }

        $replacements = [
            '{{ student.full_name_en }}' => $student->full_name_en ?? '',
            '{{ student.full_name_bn }}' => $student->full_name_bn ?? '',
            '{{ student.student_cid }}' => $student->student_cid ?? '',
            '{{ student.father_name }}' => $student->father_name ?? '',
            '{{ student.mother_name }}' => $student->mother_name ?? '',
            '{{ student.date_of_birth }}' => $student->date_of_birth ? $student->date_of_birth->format('d F Y') : '',
            '{{ student.birth_certificate_number }}' => $student->birth_certificate_number ?? '',
            '{{ student.present_address }}' => $student->present_address ?? '',
            '{{ student.present_division.name }}' => $student->presentDivision?->name ?? '',
            '{{ student.present_district.name }}' => $student->presentDistrict?->name ?? '',
            '{{ student.present_police_station.name }}' => $student->presentPoliceStation?->name ?? '',
            '{{ student.present_post_office.name }}' => $student->presentPostOffice?->name ?? '',
            '{{ student.permanent_address }}' => $student->permanent_address ?? '',
            '{{ student.permanent_division.name }}' => $student->permanentDivision?->name ?? '',
            '{{ student.permanent_district.name }}' => $student->permanentDistrict?->name ?? '',
            '{{ student.permanent_police_station.name }}' => $student->permanentPoliceStation?->name ?? '',
            '{{ student.permanent_post_office.name }}' => $student->permanentPostOffice?->name ?? '',
            '{{ student.previous_school }}' => $student->previous_school ?? '',
            '{{ student.previous_class_appeared }}' => $student->previous_class_appeared ?? '',
            '{{ student.tc_number }}' => $student->tc_number ?? '',
            '{{ academicInfo.schoolClass.name_en }}' => $academicInfo?->schoolClass?->name_en ?? '',
            '{{ academicInfo.section.name_en }}' => $academicInfo?->section?->name_en ?? '',
            '{{ academicInfo.academicSession.name_en }}' => $academicInfo?->academicSession?->name_en ?? '',
            '{{ academicInfo.roll }}' => (string) ($academicInfo?->roll ?? ''),
            '{{ academicInfo.checkout_date }}' => $academicInfo?->checkout_date ? $academicInfo->checkout_date->format('d F Y') : '',
            '{{ academicInfo.academic_status }}' => $academicInfo?->academic_status ? ucfirst($academicInfo?->academic_status) : '',
            '{{ academicInfo.notes }}' => $academicInfo?->notes ?? '',
            '{{ issueYear }}' => now()->format('Y'),
            '{{ issueDate }}' => now()->format('d F Y'),
            '{{ setting.name }}' => $setting->name ?? config('app.name'),
            '{{ setting.address }}' => $setting->address ?? '',
        ];

        return $this->renderTemplateText($templateBody, $replacements);
    }

    public function certificatePreview(Request $request, Student $student, Certificate $certificate)
    {
        Certificate::ensureDefaults();
        $data = $this->certificateData($student);
        $data['certificate'] = $certificate->loadMissing(['templates', 'activeTemplate']);
        $data['certificateTextHtml'] = $this->certificateTemplateHtmlForCertificate(
            $certificate,
            $student,
            $data['academicInfo'],
            $data['setting']
        );

        return view('pages.students.lifecycle.certificate-preview', $data);
    }

    private function newCertificatePdfRenderer(): \Mpdf\Mpdf
    {
        $defaultConfig = (new \Mpdf\Config\ConfigVariables())->getDefaults();
        $defaultFontConfig = (new \Mpdf\Config\FontVariables())->getDefaults();

        return new \Mpdf\Mpdf([
            'fontDir' => array_merge($defaultConfig['fontDir'], [resource_path('fonts')]),
            'fontdata' => $defaultFontConfig['fontdata'] + [
                'lohitbengali' => ['R' => 'Lohit-Bengali.ttf'],
            ],
            'margin_top' => 0,
            'margin_bottom' => 0,
            'margin_left' => 0,
            'margin_right' => 0,
        ]);
    }

    /** The saved design filled with a made-up student, for the editor's Preview PDF. Saves nothing. */
    public function certificateSamplePdf(Certificate $certificate)
    {
        $samples = Certificate::sampleValues(SchoolSetting::current());
        $sample = fn (string $key) => $samples['{{ '.$key.' }}'];

        $student = (new Student())->forceFill(collect([
            'full_name_en', 'full_name_bn', 'student_cid', 'father_name', 'mother_name', 'birth_certificate_number',
            'present_address', 'permanent_address', 'previous_school', 'previous_class_appeared', 'tc_number',
        ])->mapWithKeys(fn (string $key) => [$key => $sample("student.{$key}")])->all() + [
            'date_of_birth' => Carbon::parse($sample('student.date_of_birth')),
        ]);
        foreach (['present', 'permanent'] as $type) {
            foreach (['division' => 'Division', 'district' => 'District', 'police_station' => 'PoliceStation', 'post_office' => 'PostOffice'] as $key => $relation) {
                $student->setRelation($type.$relation, (object) ['name' => $sample("student.{$type}_{$key}.name")]);
            }
        }

        $academicInfo = (new StudentAcademicInformation())->forceFill([
            'roll' => $sample('academicInfo.roll'),
            'checkout_date' => Carbon::parse($sample('academicInfo.checkout_date')),
            'academic_status' => strtolower($sample('academicInfo.academic_status')),
            'notes' => $sample('academicInfo.notes'),
        ]);
        foreach (['schoolClass', 'section', 'academicSession'] as $relation) {
            $academicInfo->setRelation($relation, (object) ['name_en' => $sample("academicInfo.{$relation}.name_en")]);
        }

        $data = $this->certificateData($student, $academicInfo);
        $data['certificate'] = $certificate;
        $data['certificateTextHtml'] = $this->certificateTemplateHtmlForCertificate($certificate, $student, $academicInfo, $data['setting']);

        $mpdf = $this->newCertificatePdfRenderer();
        $mpdf->WriteHTML(view('pages.students.lifecycle.certificate-pdf', $data)->render());

        return response($mpdf->Output($certificate->slug.'-sample.pdf', 'S'))
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename="'.$certificate->slug.'-sample.pdf"');
    }

    public function certificatePdf(Request $request, Student $student, Certificate $certificate)
    {
        Certificate::ensureDefaults();
        $data = $this->certificateData($student);
        $data['certificate'] = $certificate->loadMissing(['templates', 'activeTemplate']);
        $data['certificateTextHtml'] = $this->certificateTemplateHtmlForCertificate(
            $certificate,
            $student,
            $data['academicInfo'],
            $data['setting']
        );

        $html = view('pages.students.lifecycle.certificate-pdf', $data)->render();
        $mpdf = $this->newCertificatePdfRenderer();
        $mpdf->WriteHTML($html);

        return $this->pdfDownloadResponse(
            $mpdf,
            Str::slug($certificate->name) . '-' . $student->student_cid . '.pdf'
        );
    }

    public function transferCertificate(Request $request, Student $student)
    {
        Certificate::ensureDefaults();
        $style = $this->normalizeCertificateStyle($request->get('style'));
        $data  = $this->certificateData($student);
        $data['style'] = $style;
        $certificate = $this->certificateBySlug('transfer-certificate')->loadMissing(['templates', 'activeTemplate']);
        $data['certificate'] = $certificate;
        $data['certificateTextHtml'] = $this->certificateTemplateHtmlForCertificate(
            $certificate,
            $student,
            $data['academicInfo'],
            $data['setting']
        );

        return view('pages.students.lifecycle.certificate-preview', $data);
    }

    public function transferCertificatePdf(Request $request, Student $student)
    {
        Certificate::ensureDefaults();
        $style = $this->normalizeCertificateStyle($request->get('style'), 'standard');
        $data = $this->certificateData($student);
        $data['isPdf'] = true;
        $certificate = $this->certificateBySlug('transfer-certificate')->loadMissing(['templates', 'activeTemplate']);
        $data['certificate'] = $certificate;
        $data['certificateTextHtml'] = $this->certificateTemplateHtmlForCertificate(
            $certificate,
            $student,
            $data['academicInfo'],
            $data['setting']
        );
        $html = view('pages.students.lifecycle.certificate-pdf', $data)->render();

        $mpdf = $this->newCertificatePdfRenderer();
        $mpdf->WriteHTML($html);

        return $this->pdfDownloadResponse(
            $mpdf,
            'TC-' . $student->student_cid . '-' . $style . '.pdf'
        );
    }

    public function testimonial(Request $request, Student $student)
    {
        Certificate::ensureDefaults();
        $style = $this->normalizeCertificateStyle($request->get('style'));
        $data  = $this->certificateData($student);
        $data['style'] = $style;
        $certificate = $this->certificateBySlug('testimonial')->loadMissing(['templates', 'activeTemplate']);
        $data['certificate'] = $certificate;
        $data['certificateTextHtml'] = $this->certificateTemplateHtmlForCertificate(
            $certificate,
            $student,
            $data['academicInfo'],
            $data['setting']
        );

        return $style === 'standard'
            ? view('pages.students.lifecycle.certificate-preview', $data)
            : view("pages.students.lifecycle.testimonial-{$style}", $data);
    }

    public function testimonialPdf(Request $request, Student $student)
    {
        Certificate::ensureDefaults();
        $style = $this->normalizeCertificateStyle($request->get('style'), 'standard');
        $data = $this->certificateData($student);
        $data['isPdf'] = true;
        $certificate = $this->certificateBySlug('testimonial')->loadMissing(['templates', 'activeTemplate']);
        $data['certificate'] = $certificate;
        $data['certificateTextHtml'] = $this->certificateTemplateHtmlForCertificate(
            $certificate,
            $student,
            $data['academicInfo'],
            $data['setting']
        );
        $html = ($style === 'standard'
            ? view('pages.students.lifecycle.certificate-pdf', $data)
            : view("pages.students.lifecycle.testimonial-{$style}", $data)
        )->render();

        $mpdf = $this->newCertificatePdfRenderer();
        $mpdf->WriteHTML($html);

        return $this->pdfDownloadResponse(
            $mpdf,
            'Testimonial-' . $student->student_cid . '-' . $style . '.pdf'
        );
    }
}
