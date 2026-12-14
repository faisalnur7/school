<?php

namespace App\Http\Controllers;

use App\Models\FacilityBooking;
use App\Models\IncomeCategory;
use App\Models\BankAccount;
use App\Models\HandCash;
use App\Models\MobileBankingAccount;
use App\Models\Transaction;
use App\Models\AccountTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FacilityBookingController extends Controller
{
    public function hub()
    {
        $cards = [
            ['icon' => 'fa-calendar-plus',  'title' => 'New Booking',    'subtitle' => 'Create a facility booking',  'route' => 'facilities.bookings.create', 'from' => '#059669', 'to' => '#047857'],
            ['icon' => 'fa-list',           'title' => 'All Bookings',   'subtitle' => 'View all bookings',          'route' => 'facilities.bookings.index',  'from' => '#4f46e5', 'to' => '#7c3aed'],
        ];
        return view('pages.facilities.hub', compact('cards'));
    }

    public function index(Request $request)
    {
        $search = trim((string) $request->input('q', ''));
        $status = in_array($request->input('status'), ['upcoming', 'pending', 'confirmed', 'cancelled'], true) ? $request->input('status') : 'all';
        $facility = trim((string) $request->input('facility', ''));
        $from = $this->parseFilterDate($request->input('from'));
        $to = $this->parseFilterDate($request->input('to'));
        $today = now()->toDateString();

        $filtered = FacilityBooking::query()
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search) {
                $sub->where('title', 'like', "%{$search}%")
                    ->orWhere('facility_name', 'like', "%{$search}%")
                    ->orWhere('booked_by', 'like', "%{$search}%")
                    ->orWhere('reference_no', 'like', "%{$search}%");
            }))
            ->when($facility !== '', fn ($q) => $q->where('facility_name', $facility))
            ->when($from, fn ($q) => $q->whereDate('booking_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('booking_date', '<=', $to));

        $counts = (clone $filtered)->toBase()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN status <> 'cancelled' AND booking_date >= ? THEN 1 ELSE 0 END) as upcoming", [$today])
            ->selectRaw("SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending")
            ->selectRaw("SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) as confirmed")
            ->selectRaw("SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled")
            ->selectRaw("COALESCE(SUM(CASE WHEN status = 'confirmed' THEN amount ELSE 0 END), 0) as confirmed_amount")
            ->selectRaw("COALESCE(SUM(CASE WHEN status = 'pending' THEN amount ELSE 0 END), 0) as pending_amount")
            ->first();

        $tabCounts = [
            'all' => (int) $counts->total,
            'upcoming' => (int) $counts->upcoming,
            'pending' => (int) $counts->pending,
            'confirmed' => (int) $counts->confirmed,
            'cancelled' => (int) $counts->cancelled,
        ];
        $total = (float) $counts->confirmed_amount;
        $pendingAmount = (float) $counts->pending_amount;

        $bookings = $filtered
            ->when($status === 'upcoming', fn ($q) => $q->where('status', '<>', 'cancelled')->whereDate('booking_date', '>=', $today))
            ->when(in_array($status, ['pending', 'confirmed', 'cancelled'], true), fn ($q) => $q->where('status', $status))
            // Upcoming reads soonest first; every other tab newest first.
            ->when($status === 'upcoming',
                fn ($q) => $q->orderBy('booking_date')->orderBy('start_time'),
                fn ($q) => $q->orderByDesc('booking_date')->orderByDesc('id'))
            ->paginate(20)
            ->withQueryString();

        $facilities = FacilityBooking::query()->whereNotNull('facility_name')->distinct()->orderBy('facility_name')->pluck('facility_name');
        $hasFilters = $search !== '' || $facility !== '' || $from || $to;

        return view('pages.facilities.index', compact(
            'bookings', 'total', 'pendingAmount', 'tabCounts', 'status', 'search', 'facilities', 'hasFilters'
        ));
    }

    private function parseFilterDate($value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return \Carbon\Carbon::createFromFormat('d/m/Y', trim($value))->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    /** Which account table each payment method pays into; methods not listed take no account. */
    private const ACCOUNT_TYPES = [
        'Cash'           => HandCash::class,
        'Bank Transfer'  => BankAccount::class,
        'Cheque'         => BankAccount::class,
        'Mobile Banking' => MobileBankingAccount::class,
    ];

    public function create()
    {
        $bankAccounts   = BankAccount::where('is_active', true)->get(['id', 'bank_name', 'account_number']);
        $mobileAccounts = MobileBankingAccount::where('is_active', true)->get(['id', 'provider', 'account_number']);
        $handCashes     = HandCash::where('is_active', true)->get(['id', 'label']);
        $facilities     = FacilityBooking::query()->whereNotNull('facility_name')->distinct()->orderBy('facility_name')->pluck('facility_name');

        return view('pages.facilities.create', compact('bankAccounts', 'mobileAccounts', 'handCashes', 'facilities'));
    }

    public function store(Request $request)
    {
        // The account's table comes from the payment method, never from the form: the old form
        // posted "App\\Models\\…" with doubled backslashes, which crashed AccountTransaction::record().
        $accountType = self::ACCOUNT_TYPES[$request->input('payment_method')] ?? null;

        $request->validate([
            'title'          => 'required|string|max:255',
            'facility_name'  => 'required|string|max:255',
            'booking_date'   => 'required|date_format:d/m/Y',
            'start_time'     => 'nullable|date_format:H:i,H:i:s',
            'end_time'       => 'nullable|date_format:H:i,H:i:s',
            'booked_by'      => 'nullable|string|max:255',
            'amount'         => 'required|numeric|min:0',
            'payment_method' => 'required|in:Cash,Bank Transfer,Cheque,Mobile Banking,Other',
            'account_id'     => $accountType
                ? ['nullable', 'integer', \Illuminate\Validation\Rule::exists((new $accountType)->getTable(), 'id')->where('is_active', true)->whereNull('deleted_at')]
                : ['nullable'],
            'status'         => 'required|in:pending,confirmed,cancelled',
            'notes'          => 'nullable|string',
        ], [
            'account_id.exists' => 'Choose an active account for this payment method.',
        ]);

        // "HH:MM" strings compare correctly as text.
        if ($request->filled('start_time') && $request->filled('end_time')
            && substr((string) $request->input('end_time'), 0, 5) <= substr((string) $request->input('start_time'), 0, 5)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['end_time' => 'The end time must be after the start time.']);
        }

        $accountId = $accountType && $request->filled('account_id') ? (int) $request->input('account_id') : null;
        $accountType = $accountId ? $accountType : null;

        DB::transaction(function () use ($request, $accountType, $accountId) {
            $booking = FacilityBooking::create([
                'title'          => $request->title,
                'facility_name'  => $request->facility_name,
                'booking_date'   => \Carbon\Carbon::createFromFormat('d/m/Y', $request->booking_date)->format('Y-m-d'),
                'start_time'     => $request->start_time,
                'end_time'       => $request->end_time,
                'booked_by'      => $request->booked_by,
                'amount'         => $request->amount,
                'payment_method' => $request->payment_method,
                'account_type'   => $accountType,
                'account_id'     => $accountId,
                'status'         => $request->status,
                'notes'          => $request->notes,
                'recorded_by'    => auth()->id(),
            ]);

            if ($booking->status === 'confirmed' && $booking->amount > 0) {
                $category = IncomeCategory::firstOrCreate(
                    ['slug' => 'facility-booking'],
                    ['name' => 'Facility Booking', 'is_active' => true]
                );

                $booking->recordIncome($category->id, $booking->title, [
                    'amount'       => $booking->amount,
                    'account_type' => $booking->account_type,
                    'account_id'   => $booking->account_id,
                    'income_date'  => $booking->booking_date->toDateString(),
                    'payment_method' => $booking->payment_method,
                ]);

                // No AccountTransaction::record() here: saving the Income already credits the account
                // (Income::booted), so recording it again doubled the balance.
            }
        });

        return redirect()->route('facilities.bookings.index')->with('success', 'Booking created successfully.');
    }

    public function show(FacilityBooking $facilityBooking)
    {
        return view('pages.facilities.show', ['booking' => $facilityBooking]);
    }

    public function edit(FacilityBooking $facilityBooking)
    {
        $bankAccounts   = BankAccount::all();
        $mobileAccounts = MobileBankingAccount::all();
        $handCashes     = HandCash::all();
        return view('pages.facilities.edit', [
            'booking'        => $facilityBooking,
            'bankAccounts'   => $bankAccounts,
            'mobileAccounts' => $mobileAccounts,
            'handCashes'     => $handCashes,
        ]);
    }

    public function update(Request $request, FacilityBooking $facilityBooking)
    {
        $request->validate([
            'title'          => 'required|string|max:255',
            'facility_name'  => 'required|string|max:255',
            'booking_date'   => 'required|date_format:d/m/Y',
            'amount'         => 'required|numeric|min:0',
            'payment_method' => 'required|in:Cash,Bank Transfer,Cheque,Mobile Banking,Other',
            'status'         => 'required|in:pending,confirmed,cancelled',
        ]);

        $facilityBooking->update([
            'title'          => $request->title,
            'facility_name'  => $request->facility_name,
            'booking_date'   => \Carbon\Carbon::createFromFormat('d/m/Y', $request->booking_date)->format('Y-m-d'),
            'start_time'     => $request->start_time,
            'end_time'       => $request->end_time,
            'booked_by'      => $request->booked_by,
            'amount'         => $request->amount,
            'payment_method' => $request->payment_method,
            'account_type'   => $request->account_type,
            'account_id'     => $request->account_id,
            'status'         => $request->status,
            'notes'          => $request->notes,
        ]);

        return redirect()->route('facilities.bookings.index')->with('success', 'Booking updated successfully.');
    }

    public function destroy(FacilityBooking $facilityBooking)
    {
        AccountTransaction::removeSource(FacilityBooking::class, $facilityBooking->id);
        Transaction::where('transactionable_type', FacilityBooking::class)
            ->where('transactionable_id', $facilityBooking->id)
            ->auditedDelete();
        $facilityBooking->delete();

        return redirect()->route('facilities.bookings.index')->with('success', 'Booking deleted.');
    }
}
