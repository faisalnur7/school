<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\Fee;
use Illuminate\Http\Request;
use App\Models\FeeSet;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Group;
use App\Models\FeeCategory;
use App\Models\AcademicSession;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Payment;
use App\Models\PaymentItem;
use App\Services\FeeWaiverService;
use App\Models\Income;
use App\Models\IncomeCategory;
use App\Models\Transport;
use App\Models\Scholarship;
use App\Models\FreeStudentship;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Services\PettyCashService;
use App\Models\InventorySale;
use App\Models\InventorySaleItem;
use App\Models\PaymentInventoryItem;
use App\Models\PaymentRequest;
use App\Models\StockMovement;

class FeeCollectionController extends Controller
{
    private function currentAcademicInformation(Student $student)
    {
        return $student->academicInformations
            ->firstWhere('is_current', true)
            ?? $student->academicInformations->sortByDesc('id')->first();
    }

    /** New or old as the student was in that session, so promotion doesn't hide a new-student fee. */
    private function studentTypeFor(Student $student, $sessionId): string
    {
        $records = $student->academicInformations;
        $lastOfSession = $records->where('academic_session_id', $sessionId)->max('id');
        // A session the student isn't enrolled in (fees set up ahead, say) goes by the current enrolment.
        if ($lastOfSession && (int) $sessionId !== (int) $this->currentAcademicInformation($student)?->academic_session_id) {
            $records = $records->where('id', '<=', $lastOfSession);
        }

        return $records->count() > 1 ? 'old' : 'new';
    }

    private function feeAppliesTo(Fee $fee, string $studentType): bool
    {
        $items = $fee->feeSet->items;

        return $items->isEmpty()
            || $items->contains(fn ($item) => in_array($item->category->student_type ?? 'both', ['both', $studentType]));
    }

    /** What is still owed, after waivers, in each session the student was in before the current one. */
    private function previousSessionDues(Student $student): \Illuminate\Support\Collection
    {
        $current = $this->currentAcademicInformation($student);

        return $student->academicInformations
            ->where('id', '<', $current?->id)
            ->where('academic_session_id', '!=', $current?->academic_session_id)
            ->pluck('academic_session_id')
            ->filter()
            ->unique()
            ->mapWithKeys(function ($sessionId) use ($student) {
                $type = $this->studentTypeFor($student, $sessionId);
                $fees = Fee::with(['feeSet.items.category', 'scholarship'])
                    ->where('student_id', $student->id)
                    ->where('is_active', true)
                    ->whereIn('status', ['pending', 'partial'])
                    ->whereHas('feeSet', fn ($set) => $set->where('academic_session_id', $sessionId))
                    ->get()
                    ->filter(fn (Fee $fee) => $this->feeAppliesTo($fee, $type))
                    ->values();

                return [$sessionId => round((float) app(FeeWaiverService::class)->forFees($fees)->sum('due'), 2)];
            })
            ->filter(fn ($due) => $due > 0);
    }

    /** The session a payment is listed under: its fees' session, else the one named after its year. */
    private function paymentSessionId($payment, $sessions, $fallback)
    {
        $fromFees = $payment->items->toBase()
            ->map(fn ($item) => $item->fee?->feeSet?->academic_session_id)
            ->filter()
            ->first();
        $year = Carbon::parse($payment->payment_date)->format('Y');

        return $fromFees
            ?? $sessions->first(fn ($session) => str_contains((string) $session->name_en, $year))?->id
            ?? $fallback;
    }

    private function discountSourceLabel(bool $hasScholarship, bool $hasFreeStudentship): string
    {
        if ($hasScholarship && $hasFreeStudentship) {
            return 'Scholarship + Free Studentship';
        }

        if ($hasFreeStudentship) {
            return 'Free Studentship';
        }

        if ($hasScholarship) {
            return 'Scholarship';
        }

        return 'Fee Discount';
    }

    private function normalizePaymentMethod(?string $method): string
    {
        return match (strtolower((string) $method)) {
            'cash' => 'Cash',
            'bank', 'bank transfer', 'bank_transfer' => 'Bank Transfer',
            'mobile', 'mobile banking', 'mobile_banking', 'mobile wallet', 'mobile_wallet' => 'Mobile Banking',
            'cheque', 'check' => 'Cheque',
            default => 'Cash',
        };
    }

    private function buildStudentFeeDescription(Student $student): string
    {
        $info = $this->currentAcademicInformation($student);

        $studentName = $student->full_name_en ?: 'Student';
        $studentCid = $student->student_cid ?: $student->id;
        $className = $info?->schoolClass?->name_en ?? 'N/A';
        $sectionName = $info?->section?->name_en ?? 'N/A';
        $groupName = $info?->group?->name_en ?? 'N/A';

        return sprintf(
            'Student fee payment for %s (ID %s) | Class: %s | Section: %s | Group: %s',
            $studentName,
            $studentCid,
            $className,
            $sectionName,
            $groupName
        );
    }

    private function nextReceiptNumber(): string
    {
        $date = now();

        // Create the daily counter once; the primary key makes concurrent creation safe.
        DB::table('payment_sequences')->insertOrIgnore([
            'sequence_date' => $date->toDateString(),
            'last_number' => 0,
            'created_at' => $date,
            'updated_at' => $date,
        ]);

        $sequence = DB::table('payment_sequences')
            ->where('sequence_date', $date->toDateString())
            ->lockForUpdate()
            ->first();

        if (!$sequence) {
            throw new \RuntimeException('Unable to initialize the payment receipt sequence.');
        }

        $nextNumber = $sequence->last_number + 1;

        DB::table('payment_sequences')
            ->where('sequence_date', $date->toDateString())
            ->update([
                'last_number' => $nextNumber,
                'updated_at' => $date,
            ]);

        return 'R-' . $date->format('Ymd') . '-' . str_pad(
            $nextNumber,
            4,
            '0',
            STR_PAD_LEFT
        );
    }

    private function buildStudentSearchQuery(Request $request)
    {
        $studentCid = trim((string) $request->input('student_id', ''));

        return Student::with([
            'academicInformations' => function ($q) {
                $q->where('is_current', true)
                    ->where('academic_status', 'active')
                    ->with(['schoolClass', 'section', 'group', 'academicSession']);
            },
        ])
            ->where('status', 1)
            ->when($studentCid !== '', function ($query) use ($studentCid) {
                $query->where('student_cid', 'like', '%' . $studentCid . '%');
            })
            ->whereHas('academicInformations', function ($q) use ($request) {
                $q->where('is_current', true)
                    ->where('academic_status', 'active')
                    ->when($request->filled('academic_session_id'), function ($subQuery) use ($request) {
                        $subQuery->where('academic_session_id', $request->academic_session_id);
                    })
                    ->when($request->filled('school_class_id'), function ($subQuery) use ($request) {
                        $subQuery->where('school_class_id', $request->school_class_id);
                    })
                    ->when($request->filled('section_id'), function ($subQuery) use ($request) {
                        $subQuery->where('section_id', $request->section_id);
                    })
                    ->when($request->filled('group_id'), function ($subQuery) use ($request) {
                        $subQuery->where('group_id', $request->group_id);
                    });
            });
    }

    public function index(Request $request)
    {
        $classes = SchoolClass::all();
        $sections = Section::all();
        $groups = Group::all();
        $sessions = AcademicSession::all(); // NEW

        $student = null;
        $students = collect();
        $pendingFees = collect();

        // ===========================
        // FILTER STUDENTS
        // ===========================
        $studentQuery = $this->buildStudentSearchQuery($request);

        // Only search if filters applied
        if (
            $request->filled('student_id') ||
            $request->filled('school_class_id') ||
            $request->filled('section_id') ||
            $request->filled('group_id') ||
            $request->filled('academic_session_id')
        ) {
            $students = $studentQuery->get();
        }

        // ===========================
        // LOAD FEES FOR SINGLE STUDENT
        // ===========================

        return view('pages.fees.collect', compact(
            'classes',
            'sections',
            'groups',
            'sessions', // NEW
            'students',
            'student',
            'pendingFees'
        ));
    }

    public function switchStudent(Request $request)
    {
        $studentCid = trim((string) $request->input('student_cid', ''));

        if ($studentCid === '') {
            return response()->json([
                'success' => false,
                'message' => 'Please enter a valid student CID.',
            ], 422);
        }

        $student = Student::where('student_cid', $studentCid)
            ->where('status', 1)
            ->first();

        if (!$student) {
            return response()->json([
                'success' => false,
                'message' => 'No student found with CID: ' . $studentCid . '. Please check and try again.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'student_id' => $student->id,
            'student_name' => $student->full_name_en,
            'redirect_url' => route('fees.collect_payment', ['student_id' => $student->id])
        ]);
    }

    public function collect_payment(Request $request)
    {
        $classes = SchoolClass::all();
        $sections = Section::all();
        $groups = Group::all();
        $sessions = AcademicSession::all();
        $studentId = $request->query('student_id', $request->query('id'));
        $paymentRequest = null;

        if ($request->filled('payment_request')) {
            abort_unless(auth()->user()?->hasPermission('collect_payment_requests'), 403);
            abort_unless($request->hasValidSignature(), 403);
            $paymentRequest = PaymentRequest::with('items')
                ->whereKey($request->integer('payment_request'))
                ->where('status', PaymentRequest::STATUS_PENDING)
                ->where('expires_at', '>', now())
                ->firstOrFail();

            abort_unless((int) $paymentRequest->student_id === (int) $studentId, 403);
        }

        if (blank($studentId)) {
            return view('pages.fees.collect_fee', [
                'student' => null,
                'payments' => collect(),
                'pendingFees' => collect(),
                'assignedFees' => collect(),
                'inventoryCategories' => collect(),
                'inventoryDueItems' => collect(),
                'classes' => $classes,
                'sections' => $sections,
                'groups' => $groups,
                'sessions' => $sessions,
                'feeCategories' => FeeCategory::where('status', 1)->where('is_transport', 0)->orderBy('name')->get(),
                'paymentRequest' => null,
            ]);
        }

        $student = Student::with([
            'academicInformations.schoolClass',
            'academicInformations.section',
            'academicInformations.group',
            'academicInformations.academicSession',
            'fees' => function ($query) {
                $query->with(['feeSet.items.category', 'scholarship']);
            },
            'payments' => function ($query) {
                $query->orderByDesc('payment_date')->orderByDesc('id');
            },
            'payments.items.fee.feeSet',
            'payments.inventorySale.items.inventoryItem.category',
            'payments.inventoryDueItems.inventorySaleItem.inventoryItem.category',
            'payments.collector',
        ])->findOrFail($studentId);

        $payments = $student->payments;

        $currentSessionId = optional($this->currentAcademicInformation($student))->academic_session_id;
        $previousDues = $this->previousSessionDues($student);
        $requestedFeeIds = $paymentRequest
            ? $paymentRequest->items->where('item_type', 'fee')->pluck('fee_id')->all()
            : [];

        // Sessions the cashier can switch to: the current one, any the student was enrolled in,
        // and any holding fees for the student (next year's, set up early).
        $sessionOptionIds = collect([$currentSessionId])
            ->merge($student->academicInformations->pluck('academic_session_id'))
            ->merge(FeeSet::whereIn('id', Fee::where('student_id', $student->id)->select('fee_set_id'))->pluck('academic_session_id'))
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->sort()
            ->values();

        // Always the current session unless another one is picked.
        $askedSessionId = $paymentRequest
            ? Fee::with('feeSet')->whereIn('id', $requestedFeeIds)->get()->pluck('feeSet.academic_session_id')->unique()->pipe(fn ($ids) => $ids->count() === 1 ? $ids->first() : null)
            : $request->integer('session_id');
        $sessionId = $sessionOptionIds->contains((int) $askedSessionId) ? (int) $askedSessionId : $currentSessionId;
        $viewingPreviousSession = (int) $sessionId !== (int) $currentSessionId;

        $paymentSessionIds = $payments->mapWithKeys(
            fn ($payment) => [$payment->id => $this->paymentSessionId($payment, $sessions, $currentSessionId)]
        );
        $historySessions = $sessions
            ->whereIn('id', $student->academicInformations->pluck('academic_session_id')->merge($paymentSessionIds->values())->filter()->all())
            ->sortBy('id')
            ->values();

        $feeCategories = FeeCategory::where('status', 1)
            ->where('is_transport', 0)
            ->orderBy('name')
            ->get();

        $pendingFees = Fee::with(['feeSet.items.category', 'scholarship'])
            ->where('student_id', $student->id)
            ->where('is_active', true)
            ->whereIn('status', ['pending','partial'])
            ->when($sessionId, function($q) use ($sessionId, $requestedFeeIds) {
                // A payment request's fees are listed whichever session they belong to.
                $q->where(fn ($either) => $either
                    ->whereHas('feeSet', fn ($set) => $set->where('academic_session_id', $sessionId))
                    ->orWhereIn('id', $requestedFeeIds));
            })
            ->orderBy('due_date')
            ->get();

        // Filter fees by student type
        $studentType = $this->studentTypeFor($student, $sessionId);
        $pendingFees = $pendingFees
            ->filter(fn ($fee) => in_array($fee->id, $requestedFeeIds) || $this->feeAppliesTo($fee, $studentType))
            ->values();

        $assignedFees = Fee::with(['feeSet.items.category', 'scholarship', 'amountHistories.editor'])
            ->where('student_id', $student->id)
            ->when($sessionId, function ($q) use ($sessionId) {
                $q->whereHas('feeSet', function ($subQ) use ($sessionId) {
                    $subQ->where('academic_session_id', $sessionId);
                });
            })
            ->orderBy('due_date')
            ->orderBy('id')
            ->get()
            ->filter(fn ($fee) => $this->feeAppliesTo($fee, $studentType))
            ->values();

        // Due amounts after scholarships and free studentships, as collection charges them.
        app(FeeWaiverService::class)->apply($assignedFees);

        $assignedFeeGroups = $assignedFees
            ->groupBy(function ($fee) {
                return $fee->feeSet?->items?->first()?->category?->id ?? 'uncategorized';
            })
            ->map(function ($fees, $groupKey) {
                $fees = $fees->values();
                $firstFee = $fees->first();
                $categoryNames = $firstFee?->feeSet?->items
                    ?->map(function ($item) {
                        return $item->category?->name_en
                            ?? $item->category?->name
                            ?? null;
                    })
                    ->filter()
                    ->unique()
                    ->values() ?? collect();

                return [
                    'key' => (string) $groupKey,
                    'label' => $categoryNames->first() ?? ($firstFee?->feeSet?->name ?? 'Uncategorized'),
                    'fees' => $fees,
                    'count' => $fees->count(),
                    'total_amount' => round($fees->sum(fn ($fee) => (float) ($fee->amount ?? 0)), 2),
                    // Shown beside the gross amount so Amount, Paid and Due can be reconciled.
                    // Display only: it does not feed any total below.
                    'total_waived' => round($fees->sum(fn ($fee) => (float) $fee->waiver_amount), 2),
                    'total_paid' => round($fees->sum(fn ($fee) => (float) ($fee->paid_amount ?? 0)), 2),
                    // Switched-off fees are excluded from collection, so they are not due.
                    'total_due' => round($fees->where('is_active', true)->sum(function ($fee) {
                        return max(
                            0,
                            (float) ($fee->due_amount ?? max(0, (float) ($fee->amount ?? 0) - (float) ($fee->paid_amount ?? 0)))
                        );
                    }), 2),
                    'active_count' => $fees->where('is_active', true)->count(),
                    'locked_count' => $fees->where('status', 'paid')->count(),
                ];
            })
            ->values();

        // Get active scholarships for this student
        $scholarships = Scholarship::where('student_id', $student->id)
            ->where('status', 'active')
            ->when($sessionId, fn($q) => $q->where('academic_session_id', $sessionId))
            ->get();

        // Index scholarships by fee_category_id (null = applies to all)
        $scholarshipsByCategory = [];
        $scholarshipsForAll = [];
        foreach ($scholarships as $s) {
            if ($s->fee_category_id === null) {
                $scholarshipsForAll[] = $s;
            } else {
                $scholarshipsByCategory[$s->fee_category_id] = $s;
            }
        }

        // Get active free studentships for this student
        $freeStudentships = FreeStudentship::where('student_id', $student->id)
            ->where('status', 'active')
            ->when($sessionId, fn($q) => $q->where('academic_session_id', $sessionId))
            ->get();

        // Index free studentships by fee_category_id (null = applies to all)
        $freeStudentshipsByCategory = [];
        $freeStudentshipsForAll = [];
        foreach ($freeStudentships as $fs) {
            if ($fs->fee_category_id === null) {
                $freeStudentshipsForAll[] = $fs;
            } else {
                $freeStudentshipsByCategory[$fs->fee_category_id] = $fs;
            }
        }

        // Get active transports for this student
        $transports = Transport::where('student_id', $student->id)
            ->where('status', 'active')
            ->when($sessionId, fn($q) => $q->where('academic_session_id', $sessionId))
            ->get()
            ->keyBy('fee_category_id');

        // Calculate category-specific discounts and transport fees for each fee
        foreach ($pendingFees as $fee) {
            $categoryDiscounts = [];
            $categoryTransports = [];
            $totalDiscount = 0;
            $totalTransport = 0;
            $hasScholarship = false;
            $hasFreeStudentship = false;

            $feeGross = max(0, $fee->amount - $fee->paid_amount);
            // Waivers for all categories are worked out on the whole fee (as FeeWaiverService
            // does), so a part payment does not change them.
            $feeBase = (float) $fee->amount - (float) $fee->scholarship_discount;

            foreach ($fee->feeSet->items as $item) {
                // Scholarships - specific category
                if (isset($scholarshipsByCategory[$item->fee_category_id])) {
                    $scholarship = $scholarshipsByCategory[$item->fee_category_id];
                    $discount = $scholarship->calculateDiscount($item->amount);
                    $categoryDiscounts[] = [
                        'category' => $item->category->name_en . ' (Scholarship)',
                        'amount' => $item->amount,
                        'discount' => $discount,
                        'net' => $item->amount - $discount,
                    ];
                    $totalDiscount += $discount;
                    $hasScholarship = true;
                }

                // Free Studentships - specific category
                if (isset($freeStudentshipsByCategory[$item->fee_category_id])) {
                    $freeStudentship = $freeStudentshipsByCategory[$item->fee_category_id];
                    $discount = $freeStudentship->calculateDiscount($item->amount);
                    $categoryDiscounts[] = [
                        'category' => $item->category->name_en . ' (Free Studentship)',
                        'amount' => $item->amount,
                        'discount' => $discount,
                        'net' => $item->amount - $discount,
                    ];
                    $totalDiscount += $discount;
                    $hasFreeStudentship = true;
                }
            }

            // Scholarships - applies to all categories (once per fee)
            if (!empty($scholarshipsForAll)) {
                foreach ($scholarshipsForAll as $scholarship) {
                    $discount = $scholarship->calculateDiscount($feeBase - $totalDiscount);
                    if ($discount > 0) {
                        $categoryDiscounts[] = [
                            'category' => 'Scholarship (All Categories)',
                            'amount' => $feeBase - $totalDiscount,
                            'discount' => $discount,
                            'net' => ($feeBase - $totalDiscount) - $discount,
                        ];
                        $totalDiscount += $discount;
                        $hasScholarship = true;
                    }
                }
            }

            // Free Studentships - applies to all categories (once per fee)
            if (!empty($freeStudentshipsForAll)) {
                foreach ($freeStudentshipsForAll as $freeStudentship) {
                    $discount = $freeStudentship->calculateDiscount($feeBase - $totalDiscount);
                    if ($discount > 0) {
                        $categoryDiscounts[] = [
                            'category' => 'Free Studentship (All Categories)',
                            'amount' => $feeBase - $totalDiscount,
                            'discount' => $discount,
                            'net' => ($feeBase - $totalDiscount) - $discount,
                        ];
                        $totalDiscount += $discount;
                        $hasFreeStudentship = true;
                    }
                }
            }

            $fee->category_discounts = $categoryDiscounts;
            $fee->total_scholarship_discount = $totalDiscount;
            $fee->discount_label = $this->discountSourceLabel($hasScholarship, $hasFreeStudentship);
            $fee->total_transport_fee = $totalTransport;
            $fee->remaining_gross = $feeGross;
            $fee->calculated_net_amount = max(0, $feeGross - $totalDiscount + $totalTransport);
        }

        $studentClassId = optional($this->currentAcademicInformation($student))->school_class_id;

        $inventoryCategories = InventoryCategory::with(['items' => function ($q) use ($studentClassId) {
            $q->where('is_active', true)
              ->where(function ($sub) use ($studentClassId) {
                  $sub->where('item_type', 'common')
                      ->orWhere(function ($cls) use ($studentClassId) {
                          $cls->where('item_type', 'classwise')
                              ->where('school_class_id', $studentClassId);
                      });
              })
              ->orderByRaw("CASE WHEN stock_type = 'made_to_order' THEN 0 WHEN current_stock > 0 THEN 1 ELSE 2 END, name ASC");
        }])->where('is_active', true)->get()
          ->filter(fn($cat) => $cat->items->isNotEmpty())
          ->values();

        $inventoryDueItems = InventorySaleItem::with(['inventorySale.payment', 'inventoryItem.category'])
            ->whereHas('inventorySale', fn($q) => $q->where('student_id', $student->id))
            ->whereRaw('(subtotal - COALESCE(paid_amount,0)) > 0')
            ->get()
            ->map(function ($item) {
                $due = max(0, (float) $item->subtotal - (float) ($item->paid_amount ?? 0));
                $item->due_amount = $due;
                return $item;
            })
            ->groupBy(fn($item) => $item->inventoryItem?->category_id ?? 0)
            ->map(fn($items) => $items->values())
            ->filter()
            ->values();

        // Inventory isn't tied to a session, so it is handled in the current one.
        if ($viewingPreviousSession && ! $paymentRequest) {
            $inventoryCategories = collect();
            $inventoryDueItems = collect();
        }
        $selectedSessionId = $sessionId;

        return view('pages.fees.collect_fee', compact(
            'previousDues',
            'currentSessionId',
            'selectedSessionId',
            'sessionOptionIds',
            'viewingPreviousSession',
            'paymentSessionIds',
            'historySessions',
            'pendingFees',
            'assignedFees',
            'assignedFeeGroups',
            'student',
            'payments',
            'inventoryCategories',
            'inventoryDueItems',
            'classes',
            'sections',
            'groups',
            'sessions',
            'feeCategories',
            'paymentRequest'
        ));

    }

    public function storeIndividualFee(Request $request, Student $student)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'fee_category_id' => ['required', 'integer', 'exists:fee_categories,id'],
            'month' => ['required', 'integer', 'between:1,12'],
            'academic_session_id' => ['nullable', 'integer', 'exists:academic_sessions,id'],
            'description' => ['nullable', 'string', 'max:1000'],
            'amount' => ['required', 'numeric', 'min:0'],
        ]);

        $category = FeeCategory::where('status', 1)
            ->where('is_transport', 0)
            ->findOrFail($validated['fee_category_id']);
        // The chosen session, else the current one.
        $currentSessionId = $this->currentAcademicInformation($student)?->academic_session_id;
        $sessionId = $validated['academic_session_id'] ?? $currentSessionId;

        if (!$sessionId) {
            return back()->withInput()->with('error', 'This student has no active academic session.');
        }

        // New or old as in that session; a session without an enrolment counts as the current one.
        $studentType = $this->studentTypeFor(
            $student,
            $student->academicInformations->contains('academic_session_id', (int) $sessionId) ? $sessionId : $currentSessionId
        );
        if (!in_array($category->student_type ?? 'both', ['both', $studentType], true)) {
            return back()->withInput()->with('error', 'The selected fee category is not applicable to this student.');
        }

        // Due at the end of the month, in the session's year ("2026" → 2026).
        $dueDate = Carbon::create(AcademicSession::find($sessionId)->year(), (int) $validated['month'], 1)
            ->endOfMonth()
            ->toDateString();

        $duplicate = Fee::where('student_id', $student->id)
            ->where('due_date', $dueDate)
            ->whereHas('feeSet', function ($query) use ($sessionId, $validated) {
                $query->where('scope', 'individual')
                    ->where('academic_session_id', $sessionId)
                    ->whereHas('items', fn ($items) => $items->where('fee_category_id', $validated['fee_category_id']));
            })
            ->exists();

        if ($duplicate) {
            return back()->withInput()->with('error', 'An individual fee for this category and month already exists for this student.');
        }

        DB::transaction(function () use ($validated, $student, $sessionId, $category, $dueDate) {
            $feeSet = FeeSet::create([
                'name' => $validated['name'],
                'academic_session_id' => $sessionId,
                'student_id' => $student->id,
                'scope' => 'individual',
                'frequency' => 'others',
                'month' => $validated['month'],
                'description' => $validated['description'] ?? null,
            ]);

            $feeSet->items()->create([
                'fee_category_id' => $category->id,
                'amount' => $validated['amount'],
            ]);

            Fee::create([
                'student_id' => $student->id,
                'fee_set_id' => $feeSet->id,
                'amount' => $validated['amount'],
                'due_date' => $dueDate,
                'status' => 'pending',
                'remarks' => $validated['description'] ?? null,
            ]);
        });

        // The page opens on the current session; a fee for another session is there under the Session switch.
        $sessionName = AcademicSession::find($sessionId)?->name_en;

        return redirect()->route('fees.collect_payment', ['student_id' => $student->id])
            ->with('success', (int) $sessionId === (int) $currentSessionId
                ? 'Individual fee added successfully.'
                : "Individual fee added to {$sessionName}. Pick {$sessionName} in the Session switch to see it.");
    }

    public function searchStudents(Request $request)
    {
        $students = $this->buildStudentSearchQuery($request)
            ->orderBy('student_cid')
            ->limit(50)
            ->get();

        return view('pages.fees.partials.student_search_results', compact('students'))->render();
    }

    public function pay(Request $request)
    {
        $feesInput = collect($request->input('fees', []));
        if ($feesInput->isNotEmpty() && ! is_array($feesInput->first())) {
            $request->merge([
                'fees' => $feesInput
                    ->map(fn ($feeId) => ['fee_id' => $feeId])
                    ->all(),
            ]);
        }

        $request->validate([
            'fees'           => 'nullable|array',
            'fees.*.fee_id'   => 'required_with:fees|exists:fees,id',
            'fees.*.amount'   => 'nullable|numeric|min:0',
            'items'          => 'nullable|array',
            'items.*.inventory_item_id' => 'required_with:items|exists:inventory_items,id',
            'items.*.quantity'          => 'required_with:items|integer|min:1',
            'items.*.unit_price'        => 'nullable|numeric|min:0',
            'items.*.paid_amount'       => 'nullable|numeric|min:0',
            'inventory_dues'            => 'nullable|array',
            'inventory_dues.*.inventory_sale_item_id' => 'required_with:inventory_dues|exists:inventory_sale_items,id',
            'inventory_dues.*.paid_amount'            => 'nullable|numeric|min:0',
            'student_id'     => 'nullable|exists:students,id',
            'payment_amount' => 'nullable|numeric|min:0',
            'discount_amount' => 'nullable|numeric|min:0',
            'payment_date'   => 'required|date',
            'payment_method' => 'nullable|string|in:Cash,Bank Transfer,Cheque,Mobile Banking,Other,cash,bank,mobile_wallet',
            'account_type'   => 'nullable|in:App\\Models\\HandCash,App\\Models\\BankAccount,App\\Models\\MobileBankingAccount',
            'account_id'     => 'nullable|integer',
            'description'    => 'nullable|string|max:1000',
            'payment_request_id' => 'nullable|integer|exists:payment_requests,id',
        ]);

        if (empty($request->fees) && empty($request->items) && empty($request->inventory_dues)) {
            return response()->json(['message' => 'Please select at least one fee, inventory item, or inventory due item'], 422);
        }

        DB::beginTransaction();

        try {
            $paymentRequest = null;
            if ($request->filled('payment_request_id')) {
                abort_unless(auth()->user()?->hasPermission('collect_payment_requests'), 403);
            }
            $requestedFees = collect($request->input('fees', []))
                ->filter(fn ($fee) => is_array($fee) && !empty($fee['fee_id']))
                ->values();
            $requestedItems = collect($request->input('items', []))
                ->filter(fn ($item) => is_array($item) && !empty($item['inventory_item_id']))
                ->values();
            $requestedInventoryDues = collect($request->input('inventory_dues', []))
                ->filter(fn ($item) => is_array($item) && !empty($item['inventory_sale_item_id']))
                ->values();

            $fees = Fee::with(['feeSet.items.category'])
                ->whereIn('id', $requestedFees->pluck('fee_id')->all())
                ->lockForUpdate()
                ->get();

            $studentId = $fees->isNotEmpty() ? $fees->first()->student_id : null;
            if (!$studentId) {
                // items-only sale — student_id must be passed in payload
                $studentId = (int) $request->student_id;
            }

            $inventoryItems = $requestedItems->isNotEmpty()
                ? InventoryItem::whereIn('id', $requestedItems->pluck('inventory_item_id'))->lockForUpdate()->get()->keyBy('id')
                : collect();

            $inventoryDueItems = $requestedInventoryDues->isNotEmpty()
                ? InventorySaleItem::with(['inventorySale'])
                    ->whereIn('id', $requestedInventoryDues->pluck('inventory_sale_item_id'))
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id')
                : collect();

            // Validate stock before any writes
            foreach ($requestedItems as $ri) {
                $invItem = $inventoryItems->get($ri['inventory_item_id']);
                if (!$invItem) {
                    DB::rollBack();
                    return response()->json(['message' => 'Invalid inventory item selected'], 422);
                }

                if (!$invItem->isMadeToOrder() && $invItem->current_stock < $ri['quantity']) {
                    DB::rollBack();
                    return response()->json(['message' => 'Insufficient stock for: ' . ($invItem->name ?? 'item')], 422);
                }
            }

            foreach ($requestedInventoryDues as $ri) {
                $saleItem = $inventoryDueItems->get($ri['inventory_sale_item_id']);
                if (!$saleItem || $saleItem->inventorySale?->student_id != $studentId) {
                    DB::rollBack();
                    return response()->json(['message' => 'Invalid inventory due item selected'], 422);
                }
            }

            if ($fees->isEmpty() && $requestedItems->isEmpty() && $requestedInventoryDues->isEmpty()) {
                return response()->json(['message' => 'No fees, items, or due items selected'], 422);
            }

            if ($fees->where('student_id', '!=', $studentId)->count()) {
                return response()->json(['message' => 'Fees must belong to the same student'], 422);
            }

            // A payment request is already fixed; otherwise each session is collected on its own.
            if (! $request->filled('payment_request_id')
                && $fees->pluck('feeSet.academic_session_id')->filter()->unique()->count() > 1) {
                DB::rollBack();
                return response()->json(['message' => 'Collect each session in a separate payment.'], 422);
            }

            if ($request->filled('payment_request_id')) {
                $paymentRequest = PaymentRequest::with('items')
                    ->whereKey($request->integer('payment_request_id'))
                    ->lockForUpdate()
                    ->first();

                if (! $paymentRequest || ! $paymentRequest->isPending() || $paymentRequest->isExpired() || (int) $paymentRequest->student_id !== (int) $studentId) {
                    DB::rollBack();
                    return response()->json(['message' => 'This payment request is no longer available.'], 422);
                }

                $requestError = $this->paymentRequestCartError($paymentRequest, $requestedFees, $requestedItems, $requestedInventoryDues, $request);
                if ($requestError) {
                    DB::rollBack();
                    return response()->json(['message' => $requestError], 422);
                }
            }

            $student = Student::with(['academicInformations.schoolClass', 'academicInformations.section', 'academicInformations.group'])->find($studentId);
            // ── Pass 1: per-fee scholarship / free studentship & totals ──
            $waivers                  = app(FeeWaiverService::class)->forStudent($student, $fees);
            $grossAmount              = 0;
            $totalScholarshipDiscount = 0;
            $feeNetAmounts            = []; // fee_id => net after scholarship/discount
            $feeScholarshipAmounts    = [];
            $feeFreeStudentshipAmounts = [];
            $requestedFeeAmounts      = [];

            foreach ($requestedFees as $feeLine) {
                $requestedFeeAmounts[(int) $feeLine['fee_id']] = isset($feeLine['amount'])
                    ? max(0, (float) $feeLine['amount'])
                    : null;
            }

            foreach ($fees as $fee) {
                $waiver = $waivers[$fee->id];
                $feeNetAmounts[$fee->id]             = $waiver->due;
                $feeScholarshipAmounts[$fee->id]     = $waiver->scholarship;
                $feeFreeStudentshipAmounts[$fee->id] = $waiver->free_studentship;
                $grossAmount                        += $waiver->remaining;
                $totalScholarshipDiscount           += $waiver->remaining - $waiver->due;
            }

            $inventorySaleTotal   = 0.0;
            $inventoryPaidTotal   = 0.0;
            $inventoryGrossTotal  = 0.0;
            $inventoryPaidAmounts = [];
            $resolvedInventoryItems = [];

            foreach ($requestedItems as $ri) {
                $invItem = $inventoryItems->get($ri['inventory_item_id']);
                $qty     = (int) $ri['quantity'];
                $unitPrice = $invItem->is_flexible_price
                    ? round((float) ($ri['unit_price'] ?? $invItem->selling_price), 2)
                    : round((float) $invItem->selling_price, 2);
                $subtotal = round($unitPrice * $qty, 2);
                $paidAmount = isset($ri['paid_amount'])
                    ? max(0, (float) $ri['paid_amount'])
                    : $subtotal;

                $resolvedInventoryItems[] = [
                    'item' => $invItem,
                    'qty' => $qty,
                    'unit_price' => $unitPrice,
                    'subtotal' => $subtotal,
                    'paid_amount' => $paidAmount,
                ];

                $inventoryGrossTotal += $subtotal;
                $inventorySaleTotal += $subtotal;
                $inventoryPaidAmounts[(int) $ri['inventory_item_id']] = min($paidAmount, $subtotal);
                $inventoryPaidTotal += $inventoryPaidAmounts[(int) $ri['inventory_item_id']];
            }

            $inventoryDueGrossTotal = 0.0;
            $inventoryDuePaidTotal = 0.0;
            $inventoryDuePaidAmounts = [];

            foreach ($requestedInventoryDues as $ri) {
                $saleItem = $inventoryDueItems->get($ri['inventory_sale_item_id']);
                $dueAmount = max(0, (float) $saleItem->subtotal - (float) ($saleItem->paid_amount ?? 0));
                $inventoryDueGrossTotal += $dueAmount;
                $inventoryDuePaidAmounts[(int) $ri['inventory_sale_item_id']] = isset($ri['paid_amount'])
                    ? max(0, (float) $ri['paid_amount'])
                    : $dueAmount;
                $inventoryDuePaidAmounts[(int) $ri['inventory_sale_item_id']] = min(
                    $inventoryDuePaidAmounts[(int) $ri['inventory_sale_item_id']],
                    $dueAmount
                );
                $inventoryDuePaidTotal += $inventoryDuePaidAmounts[(int) $ri['inventory_sale_item_id']];
            }

            $totalAfterScholarship = $grossAmount - $totalScholarshipDiscount;
            // The cart discount only applies to fees, so it can never exceed what is still owed on
            // them. Without fees (an inventory-only cart) there is nothing to discount.
            $cartDiscount          = round(min(max(0, (float) ($request->discount_amount ?? 0)), max(0, $totalAfterScholarship)), 2);
            $feePaymentDefault = max(0, $totalAfterScholarship - $cartDiscount);
            $finalAmount       = $feePaymentDefault + $inventoryPaidTotal + $inventoryDuePaidTotal;

            if ($finalAmount < 0) {
                return response()->json(['message' => 'Payment amount cannot be negative.'], 422);
            }

            // A fee's waiver is recomputed on every instalment, but it is recorded only once:
            // on later instalments record just the part no earlier payment has recorded yet.
            $recordedWaivers = PaymentItem::query()
                ->whereIn('fee_id', $fees->pluck('id')->all())
                ->selectRaw('fee_id, SUM(scholarship_amount) as scholarship, SUM(free_studentship_amount) as free_studentship')
                ->groupBy('fee_id')
                ->get()
                ->keyBy('fee_id');
            foreach ($fees as $fee) {
                $recorded = $recordedWaivers->get($fee->id);
                $feeScholarshipAmounts[$fee->id] = round(max(0, ($feeScholarshipAmounts[$fee->id] ?? 0) - (float) ($recorded->scholarship ?? 0)), 2);
                $feeFreeStudentshipAmounts[$fee->id] = round(max(0, ($feeFreeStudentshipAmounts[$fee->id] ?? 0) - (float) ($recorded->free_studentship ?? 0)), 2);
            }

            $paymentMethod = $this->normalizePaymentMethod($request->payment_method);
            $paymentDate = Carbon::parse($request->payment_date)->toDateString();
            $paymentAmount = 0.0;

            foreach ($fees as $fee) {
                $netAfterScholarship = $feeNetAmounts[$fee->id] ?? 0;
                $feeCartDiscount = $totalAfterScholarship > 0
                    ? round($cartDiscount * ($netAfterScholarship / $totalAfterScholarship), 2)
                    : 0;
                $netAmount = max(0, $netAfterScholarship - $feeCartDiscount);
                $lineAmount = $requestedFeeAmounts[$fee->id] ?? $netAmount;
                $lineAmount = min(max(0, (float) $lineAmount), $netAmount);
                $requestedFeeAmounts[$fee->id] = $lineAmount;
                $paymentAmount += $lineAmount;
            }

            $paymentAmount += $inventoryPaidTotal + $inventoryDuePaidTotal;
            $paymentDescription = trim($this->buildStudentFeeDescription($student) . (
                filled($request->description) ? ' | Note: ' . trim((string) $request->description) : ''
            ));

            $payment = Payment::create([
                'student_id'         => $studentId,
                'amount'             => $paymentAmount,
                'gross_amount'       => $grossAmount + $inventorySaleTotal + $inventoryDueGrossTotal,
                // Scholarship only; free studentship is kept per fee on the payment items.
                'scholarship_amount' => round(array_sum($feeScholarshipAmounts), 2),
                'discount_type'      => $cartDiscount > 0 ? ($request->discount_type ?? 'flat') : null,
                'discount_amount'    => $cartDiscount,
                'payment_date'    => $paymentDate,
                'payment_method'  => $paymentMethod,
                'account_type'    => $request->account_type ?? null,
                'account_id'      => $request->account_id ?? null,
                'description'     => $paymentDescription,
                'receipt_no'      => $this->nextReceiptNumber(),
                'collected_by'    => auth()->id(),
            ]);

            foreach ($fees as $fee) {
                $netAfterScholarship = $feeNetAmounts[$fee->id] ?? 0;
                $feeCartDiscount = $totalAfterScholarship > 0
                    ? round($cartDiscount * ($netAfterScholarship / $totalAfterScholarship), 2)
                    : 0;
                $netAmount = max(0, $netAfterScholarship - $feeCartDiscount);
                $paidAmount = min($netAmount, (float) ($requestedFeeAmounts[$fee->id] ?? $netAmount));

                PaymentItem::create([
                    'payment_id'              => $payment->id,
                    'fee_id'                  => $fee->id,
                    'amount'                  => $paidAmount,
                    'scholarship_amount'      => $feeScholarshipAmounts[$fee->id] ?? 0,
                    'free_studentship_amount' => $feeFreeStudentshipAmounts[$fee->id] ?? 0,
                ]);

                $transportBase = 0.0;
                $regularBase   = 0.0;
                foreach ($fee->feeSet->items as $item) {
                    if (($item->category->is_transport ?? 0) == 1) {
                        $transportBase += (float) $item->amount;
                    } else {
                        $regularBase += (float) $item->amount;
                    }
                }

                $totalBase = $transportBase + $regularBase;
                if ($totalBase > 0) {
                    $transportShare = round($paidAmount * ($transportBase / $totalBase), 2);
                    $regularShare   = round($paidAmount - $transportShare, 2);
                } else {
                    $transportShare = 0.0;
                    $regularShare   = (float) $paidAmount;
                }

                $feeScholarship = ($fee->amount - $fee->paid_amount) - $netAfterScholarship;
                $netDue = max(0, $fee->amount - $feeScholarship - $feeCartDiscount);
                $fee->paid_amount += $paidAmount;
                $fee->paid_amount = max(0, min($fee->paid_amount, $netDue));
                $fee->status = $fee->paid_amount <= 0 ? 'pending' : ($fee->paid_amount >= $netDue ? 'paid' : 'partial');
                $fee->save();
            }

            $studentPaymentAmount   = 0.0;
            $transportPaymentAmount = 0.0;
            foreach ($fees as $fee) {
                $feePaid = (float) ($requestedFeeAmounts[$fee->id] ?? 0);
                if ($feePaid <= 0) {
                    continue;
                }

                $transportBase = 0.0;
                $regularBase   = 0.0;
                foreach ($fee->feeSet->items as $item) {
                    if (($item->category->is_transport ?? 0) == 1) {
                        $transportBase += (float) $item->amount;
                    } else {
                        $regularBase += (float) $item->amount;
                    }
                }

                $totalBase = $transportBase + $regularBase;
                if ($totalBase > 0) {
                    $transportShare = round($feePaid * ($transportBase / $totalBase), 2);
                    $regularShare   = round($feePaid - $transportShare, 2);
                } else {
                    $transportShare = 0.0;
                    $regularShare   = (float) $feePaid;
                }

                $transportPaymentAmount += $transportShare;
                $studentPaymentAmount   += $regularShare;
            }

            if ($studentPaymentAmount > 0) {
                $category = IncomeCategory::where('slug', 'student-payment')->first();
                if ($category) {
                    $payment->recordIncome($category->id, 'Student Payment', [
                        'amount'         => $studentPaymentAmount,
                        'income_date'    => $paymentDate,
                        'transaction_date' => $paymentDate,
                        'payment_method' => $paymentMethod,
                        'account_type'   => $payment->account_type,
                        'account_id'     => $payment->account_id,
                        'description'    => $paymentDescription,
                    ]);
                }
            }

            if ($transportPaymentAmount > 0) {
                $category = IncomeCategory::where('slug', 'transport-fee')->first();
                if ($category) {
                    $payment->recordIncome($category->id, 'Transport Fee', [
                        'amount'         => $transportPaymentAmount,
                        'income_date'    => $paymentDate,
                        'transaction_date' => $paymentDate,
                        'payment_method' => $paymentMethod,
                        'account_type'   => $payment->account_type,
                        'account_id'     => $payment->account_id,
                        'description'    => $paymentDescription,
                    ]);
                }
            }

            if ($inventoryDuePaidTotal > 0 && (!$request->account_type || !$request->account_id)) {
                PettyCashService::credit(
                    (float) $inventoryDuePaidTotal,
                    'inventory_sale',
                    $payment->receipt_no,
                    'Inventory due settlement — ' . $payment->receipt_no,
                    now(),
                    Payment::class,
                    $payment->id
                );
            }

            foreach ($requestedInventoryDues as $ri) {
                $saleItem = $inventoryDueItems->get($ri['inventory_sale_item_id']);
                if (!$saleItem) {
                    continue;
                }

                $paidAmount = (float) ($inventoryDuePaidAmounts[(int) $saleItem->id] ?? 0);
                if ($paidAmount <= 0) {
                    continue;
                }

                PaymentInventoryItem::create([
                    'payment_id' => $payment->id,
                    'inventory_sale_item_id' => $saleItem->id,
                    'amount' => $paidAmount,
                ]);

                $saleItem->paid_amount = min(
                    (float) $saleItem->subtotal,
                    (float) ($saleItem->paid_amount ?? 0) + $paidAmount
                );
                $saleItem->save();
            }

            // ── Inventory sale ──
            if ($requestedItems->isNotEmpty()) {
                $sale = InventorySale::create([
                    'payment_id'   => $payment->id,
                    'student_id'   => $studentId,
                    'total_amount' => $inventorySaleTotal,
                    'created_by'   => auth()->id(),
                ]);

                foreach ($resolvedInventoryItems as $line) {
                    $invItem = $line['item'];
                    $qty     = $line['qty'];
                    $price   = $line['unit_price'];
                    $subtotal = $line['subtotal'];
                    $paidAmount = (float) $line['paid_amount'];

                    InventorySaleItem::create([
                        'inventory_sale_id'  => $sale->id,
                        'inventory_item_id'  => $invItem->id,
                        'quantity'           => $qty,
                        'unit_price'         => $price,
                        'subtotal'           => $subtotal,
                        'paid_amount'        => min($subtotal, max(0, $paidAmount)),
                    ]);

                    if (!$invItem->isMadeToOrder()) {
                        $invItem->decrement('current_stock', $qty);

                        StockMovement::create([
                            'inventory_item_id' => $invItem->id,
                            'type'              => 'sale',
                            'quantity_change'   => -$qty,
                            'unit_price'        => $price,
                            'created_by'        => auth()->id(),
                            'note'              => 'Sale via payment ' . $payment->receipt_no,
                        ]);
                    }
                }

                $payment->inventory_sale_id = $sale->id;
                $payment->save();

                if ($inventoryPaidTotal > 0) {
                    $category = IncomeCategory::firstOrCreate(
                        ['slug' => 'inventory-sale'],
                        ['name' => 'Inventory Sale']
                    );

                    $payment->recordIncome($category->id, 'Inventory Sale', [
                        'amount'         => round((float) $inventoryPaidTotal, 2),
                        'income_date'    => Carbon::parse($payment->payment_date ?? now())->toDateString(),
                        'transaction_date' => Carbon::parse($payment->payment_date ?? now())->toDateString(),
                        'payment_method' => $paymentMethod,
                        'account_type'   => $payment->account_type,
                        'account_id'     => $payment->account_id,
                        'description'    => 'Inventory sale payment for receipt ' . $payment->receipt_no . ' | ' . $paymentDescription,
                    ]);
                }
            }

            if ($paymentRequest) {
                $paymentRequest->update([
                    'status' => PaymentRequest::STATUS_COMPLETED,
                    'completed_at' => now(),
                    'completed_payment_id' => $payment->id,
                ]);
            }

            DB::commit();

            return response()->json([
                'success'    => true,
                'payment_id' => $payment->id,
                'receipt_no' => $payment->receipt_no,
                'message'    => 'Payment collected successfully',
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    private function paymentRequestCartError(PaymentRequest $paymentRequest, $requestedFees, $requestedItems, $requestedInventoryDues, Request $request): ?string
    {
        if ((float) $request->input('discount_amount', 0) !== 0.0 || $requestedInventoryDues->isNotEmpty()) {
            return 'A mobile payment request cannot be edited.';
        }

        $requestFees = $paymentRequest->items->where('item_type', 'fee')->keyBy('fee_id');
        $requestItems = $paymentRequest->items->where('item_type', 'inventory')->keyBy('inventory_item_id');
        $submittedFees = $requestedFees->keyBy(fn ($item) => (int) ($item['fee_id'] ?? 0));
        $submittedItems = $requestedItems->keyBy(fn ($item) => (int) ($item['inventory_item_id'] ?? 0));

        if ($requestFees->keys()->map(fn ($id) => (int) $id)->sort()->values()->all() !== $submittedFees->keys()->sort()->values()->all()) {
            return 'A mobile payment request cannot be edited.';
        }

        if ($requestItems->keys()->map(fn ($id) => (int) $id)->sort()->values()->all() !== $submittedItems->keys()->sort()->values()->all()) {
            return 'A mobile payment request cannot be edited.';
        }

        foreach ($requestFees as $feeId => $snapshot) {
            if (round((float) ($submittedFees->get($feeId)['amount'] ?? -1), 2) !== round((float) $snapshot->requested_amount, 2)) {
                return 'A mobile payment request cannot be edited.';
            }
        }

        foreach ($requestItems as $itemId => $snapshot) {
            $submitted = $submittedItems->get($itemId);
            if ((int) ($submitted['quantity'] ?? 0) !== (int) $snapshot->quantity
                || round((float) ($submitted['unit_price'] ?? -1), 2) !== round((float) $snapshot->unit_price, 2)
                || round((float) ($submitted['paid_amount'] ?? -1), 2) !== round((float) $snapshot->requested_amount, 2)) {
                return 'A mobile payment request cannot be edited.';
            }
        }

        return null;
    }


    public function categoryPay()
    {
        return view('pages.fees.category_pay');
    }

    // Load unpaid fee by month & category
    public function loadCategoryFees(Request $request)
    {
        $request->validate([
            'student_id' => 'required',
            'month'      => 'required',
            'frequency'  => 'required'
        ]);

        $date = Carbon::createFromFormat('Y-m', $request->month)->endOfMonth();

        $fees = Fee::with('feeSet')
                ->where('student_id', $request->student_id)
                ->where('status','!=','paid')
                ->whereDate('due_date', $date)
                ->get();

        return view('pages.fees.partials.category_fee_rows', compact('fees'));
    }

    // Store payment
    public function storeCategoryPayment(Request $request)
    {
        $fee = Fee::findOrFail($request->fee_id);
        $fee->status = 'paid';
        $fee->save();

        return back()->with('success','Fee paid successfully');
    }
}
