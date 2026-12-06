<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Models\AdmissionExam;
use App\Models\AdmissionFormSale;
use App\Models\SchoolClass;
use App\Models\SchoolSetting;
use App\Services\AdmissionFormIncomeService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Mpdf\Mpdf;

/**
 * Paper admission forms sold at the office counter. Each sale is numbered per
 * session, recorded as "Admission Form" income, and counted by class in the
 * Student Strength Report.
 */
class AdmissionFormSaleController extends Controller
{
    public function __construct(private AdmissionFormIncomeService $incomes)
    {
    }

    public function index(Request $request)
    {
        $activeExam = $this->activeExam();
        $sessions = AcademicSession::orderByDesc('id')->get(['id', 'name_en']);
        $sessionId = $request->integer('academic_session_id') ?: ($activeExam?->academic_session_id ?? $sessions->first()?->id);
        $classId = $request->integer('school_class_id');
        $search = trim((string) $request->input('search', ''));
        $soldOn = $this->parseDate($request->input('sold_on'));

        $filtered = AdmissionFormSale::query()
            ->where('academic_session_id', $sessionId)
            ->when($classId, fn ($query) => $query->where('school_class_id', $classId))
            ->when($soldOn, fn ($query) => $query->whereDate('sold_at', $soldOn))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('form_number', 'like', "%{$search}%")
                        ->orWhere('buyer_name', 'like', "%{$search}%")
                        ->orWhere('buyer_phone', 'like', "%{$search}%");
                });
            });

        $totals = (clone $filtered)->toBase()
            ->whereNull('cancelled_at')
            ->selectRaw('COUNT(*) as sold')
            ->selectRaw('COALESCE(SUM(amount), 0) as collected')
            ->first();
        $today = (clone $filtered)->whereNull('cancelled_at')->whereDate('sold_at', today())->count();

        $byClass = (clone $filtered)->toBase()
            ->whereNull('cancelled_at')
            ->select('school_class_id', DB::raw('COUNT(*) as sold'))
            ->groupBy('school_class_id')
            ->pluck('sold', 'school_class_id');

        $sales = $filtered->with(['schoolClass', 'seller'])
            ->orderByDesc('sold_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $classes = SchoolClass::where('status', 1)->orderBy('order')->get(['id', 'name_en']);
        $soldSale = session('sold_sale_id') ? AdmissionFormSale::with('schoolClass')->find(session('sold_sale_id')) : null;
        $hasFilters = $classId || $search !== '' || $soldOn;

        return view('pages.admissions.form-sales.index', [
            'sales' => $sales,
            'sessions' => $sessions,
            'sessionId' => $sessionId,
            'classId' => $classId,
            'search' => $search,
            'soldOn' => $soldOn,
            'classes' => $classes,
            'byClass' => $byClass,
            'soldCount' => (int) $totals->sold,
            'collected' => (float) $totals->collected,
            'todayCount' => $today,
            'activeExam' => $activeExam,
            'nextFormNumber' => $activeExam ? AdmissionFormSale::formNumber($activeExam->academicSession, $this->nextSequence($activeExam->academic_session_id)) : null,
            'soldSale' => $soldSale,
            'hasFilters' => $hasFilters,
        ]);
    }

    public function store(Request $request)
    {
        $exam = $this->activeExam();
        if (! $exam || (float) $exam->form_fee <= 0) {
            return back()->withErrors(['sale' => __('Set up an active admission exam with a form fee before selling forms.')]);
        }

        $grossAmount = round((float) $exam->form_fee, 2);
        $data = $request->validate([
            'school_class_id' => ['required', 'integer', Rule::exists('school_classes', 'id')->where('status', 1)],
            'buyer_name' => 'nullable|string|max:255',
            'buyer_phone' => 'nullable|string|max:30',
            'discount_amount' => 'nullable|integer|min:0|max:' . (int) floor($grossAmount),
        ], [
            'school_class_id.required' => __('Pick a class. The report counts forms by class.'),
        ]);

        $cash = $this->incomes->activeHandCash();
        if (! $cash) {
            return back()->withInput()->withErrors(['sale' => AdmissionFormIncomeService::NO_HAND_CASH_MESSAGE]);
        }

        $discount = (int) ($data['discount_amount'] ?? 0);
        $amount = round($grossAmount - $discount, 2);
        $className = SchoolClass::whereKey($data['school_class_id'])->value('name_en');

        $sale = DB::transaction(function () use ($exam, $data, $grossAmount, $discount, $amount, $cash, $className) {
            // Lock the session's rows so two counters can't take the same number.
            $sequence = $this->nextSequence($exam->academic_session_id, true);
            $formNumber = AdmissionFormSale::formNumber($exam->academicSession, $sequence);

            $income = $this->incomes->record(
                $cash,
                'Admission form sale - ' . $formNumber,
                $amount,
                $formNumber,
                trim('Counter sale · ' . $className . ($discount ? ' · ৳' . $discount . ' discount' : '')),
                'Admission form sale.',
            );

            return AdmissionFormSale::create([
                'academic_session_id' => $exam->academic_session_id,
                'admission_exam_id' => $exam->id,
                'school_class_id' => $data['school_class_id'],
                'sequence' => $sequence,
                'form_number' => $formNumber,
                'buyer_name' => filled($data['buyer_name'] ?? null) ? trim($data['buyer_name']) : null,
                'buyer_phone' => filled($data['buyer_phone'] ?? null) ? trim($data['buyer_phone']) : null,
                'gross_amount' => $grossAmount,
                'discount_amount' => $discount,
                'amount' => $amount,
                'income_id' => $income->id,
                'sold_by' => auth()->id(),
                'sold_at' => now(),
            ]);
        });

        return redirect()
            ->route('admissions.form-sales', ['academic_session_id' => $sale->academic_session_id])
            ->with('sold_sale_id', $sale->id);
    }

    public function receipt(AdmissionFormSale $sale)
    {
        $sale->loadMissing(['academicSession', 'schoolClass', 'seller', 'exam']);

        $pdf = new Mpdf(['format' => 'A5-L', 'margin_top' => 10, 'margin_bottom' => 10, 'margin_left' => 12, 'margin_right' => 12]);
        $pdf->WriteHTML(view('pages.admissions.form-sales.receipt', [
            'sale' => $sale,
            'school' => SchoolSetting::current(),
            'amountInWords' => $this->amountInWords((float) $sale->amount),
        ])->render());

        return response($pdf->Output('', 'S'))
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename="form-receipt-' . $sale->form_number . '.pdf"');
    }

    public function cancel(Request $request, AdmissionFormSale $sale)
    {
        if ($sale->isCancelled()) {
            return back()->withErrors(['sale' => __('Form :number is already cancelled.', ['number' => $sale->form_number])]);
        }

        $data = $request->validate(['cancel_reason' => 'required|string|max:500']);

        DB::transaction(function () use ($sale, $data) {
            $sale = AdmissionFormSale::whereKey($sale->id)->lockForUpdate()->firstOrFail();
            if ($sale->isCancelled()) {
                return;
            }
            if ($sale->income) {
                $this->incomes->reverse($sale->income);
            }
            $sale->update([
                'cancelled_at' => now(),
                'cancelled_by' => auth()->id(),
                'cancel_reason' => trim($data['cancel_reason']),
            ]);
        });

        return back()->with('success', __('Form :number cancelled and its income reversed.', ['number' => $sale->form_number]));
    }

    private function activeExam(): ?AdmissionExam
    {
        return AdmissionExam::with('academicSession')->where('status', true)->latest('id')->first();
    }

    private function nextSequence(int $sessionId, bool $lock = false): int
    {
        $query = AdmissionFormSale::where('academic_session_id', $sessionId);
        if ($lock) {
            $query->lockForUpdate();
        }

        return ((int) $query->max('sequence')) + 1;
    }

    private function parseDate(?string $value): ?string
    {
        if (! filled($value)) {
            return null;
        }
        try {
            return Carbon::parse($value)->toDateString();
        } catch (\Exception) {
            return null;
        }
    }

    private function amountInWords(float $amount): string
    {
        $taka = (int) floor($amount);
        if (! class_exists(\NumberFormatter::class)) {
            return number_format($taka) . ' taka only';
        }
        $words = (new \NumberFormatter('en_IN', \NumberFormatter::SPELLOUT))->format($taka);

        return ucfirst(str_replace('-', ' ', $words)) . ' taka only';
    }
}
