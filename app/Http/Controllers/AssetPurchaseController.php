<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetPurchase;
use App\Models\AssetPurchaseItem;
use App\Models\BankAccount;
use App\Models\MobileBankingAccount;
use App\Models\HandCash;
use App\Models\ExpenseCategory;
use App\Models\SchoolSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AssetPurchaseController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->input('q', ''));
        $type = in_array($request->input('type'), ['hand_cash', 'bank', 'mobile'], true) ? $request->input('type') : 'all';
        $from = $this->parseFilterDate($request->input('from'));
        $to = $this->parseFilterDate($request->input('to'));

        $filtered = AssetPurchase::query()
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search) {
                $sub->where('reference_no', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%")
                    ->orWhereHas('items.asset', fn ($a) => $a->where('name', 'like', "%{$search}%"));
            }))
            ->when($from, fn ($q) => $q->whereDate('purchase_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('purchase_date', '<=', $to));

        $counts = (clone $filtered)->toBase()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN payment_type = 'hand_cash' THEN 1 ELSE 0 END) as hand_cash")
            ->selectRaw("SUM(CASE WHEN payment_type = 'bank' THEN 1 ELSE 0 END) as bank")
            ->selectRaw("SUM(CASE WHEN payment_type = 'mobile' THEN 1 ELSE 0 END) as mobile")
            ->selectRaw('COALESCE(SUM(total_amount), 0) as spent')
            ->first();

        $tabCounts = [
            'all' => (int) $counts->total,
            'hand_cash' => (int) $counts->hand_cash,
            'bank' => (int) $counts->bank,
            'mobile' => (int) $counts->mobile,
        ];
        $totalSpent = (float) $counts->spent;

        $purchases = $filtered
            ->with(['items.asset', 'recorder'])
            ->when($type !== 'all', fn ($q) => $q->where('payment_type', $type))
            ->orderByDesc('purchase_date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $hasFilters = $search !== '' || $from || $to;

        return view('pages.assets.purchases.index', compact('purchases', 'tabCounts', 'totalSpent', 'type', 'search', 'hasFilters'));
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

    public function create()
    {
        $assets      = Asset::where('status', 'active')->with('category')->get();
        $bankAccounts   = BankAccount::where('is_active', true)->get();
        $mobileAccounts = MobileBankingAccount::where('is_active', true)->get();
        $handCashes     = HandCash::where('is_active', true)->get();
        return view('pages.assets.purchases.create', compact('assets', 'bankAccounts', 'mobileAccounts', 'handCashes'));
    }

    public function store(Request $request)
    {
        $accountTables = ['hand_cash' => 'hand_cashes', 'bank' => 'bank_accounts', 'mobile' => 'mobile_banking_accounts'];
        $accountTable = $accountTables[$request->input('payment_type')] ?? null;

        $request->validate([
            'purchase_date'  => 'required|date',
            'payment_type'   => 'required|in:hand_cash,bank,mobile',
            // The account must exist and be active in the table that matches the payment type.
            'account_id'     => $accountTable
                ? ['required', 'integer', \Illuminate\Validation\Rule::exists($accountTable, 'id')->where('is_active', true)->whereNull('deleted_at')]
                : ['required', 'integer'],
            'notes'          => 'nullable|string',
            'items'          => 'required|array|min:1',
            'items.*.asset_id'   => 'required|exists:assets,id',
            'items.*.quantity'   => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
        ], [
            'account_id.exists' => 'Choose an active account for this payment type.',
            'items.required' => 'Add at least one asset to the purchase.',
        ]);

        DB::beginTransaction();

        try {
            $accountType = match($request->payment_type) {
                'bank'      => \App\Models\BankAccount::class,
                'mobile'    => \App\Models\MobileBankingAccount::class,
                'hand_cash' => \App\Models\HandCash::class,
            };

            $totalAmount = collect($request->items)->sum(fn($i) => $i['quantity'] * $i['unit_price']);

            $reference = 'PUR-' . now()->format('Ymd') . '-' . str_pad(AssetPurchase::whereDate('created_at', today())->count() + 1, 4, '0', STR_PAD_LEFT);

            $purchase = AssetPurchase::create([
                'reference_no'  => $reference,
                'purchase_date' => $request->purchase_date,
                'total_amount'  => $totalAmount,
                'payment_type'  => $request->payment_type,
                'account_type'  => $accountType,
                'account_id'    => $request->account_id,
                'notes'         => $request->notes,
                'recorded_by'   => auth()->id(),
            ]);

            foreach ($request->items as $item) {
                $totalPrice = $item['quantity'] * $item['unit_price'];

                AssetPurchaseItem::create([
                    'asset_purchase_id' => $purchase->id,
                    'asset_id'          => $item['asset_id'],
                    'quantity'          => $item['quantity'],
                    'unit_price'        => $item['unit_price'],
                    'total_price'       => $totalPrice,
                ]);

                // Add the units, and remember the last price paid so the next purchase starts from it.
                Asset::where('id', $item['asset_id'])->increment('quantity', $item['quantity'], ['purchase_price' => $item['unit_price']]);
            }

            // Record as expense transaction
            // Without a category the old code crashed on ->id and the page showed nothing.
            $expenseCategory = ExpenseCategory::where('slug', 'asset-purchase')->first()
                ?? ExpenseCategory::where('slug', 'maintenance')->first()
                ?? ExpenseCategory::firstOrCreate(['slug' => 'asset-purchase'], ['name' => 'Asset Purchase', 'is_active' => true]);

            $paymentMethodMap = [
                'hand_cash' => 'Cash',
                'bank'      => 'Bank Transfer',
                'mobile'    => 'Mobile Banking',
            ];

            $expensePaymentMethod = $paymentMethodMap[$request->payment_type] ?? 'Other';

            $purchase->recordExpense($expenseCategory->id, 'Asset Purchase - ' . $reference, [
                'amount'         => $totalAmount,
                'payment_method' => $expensePaymentMethod,
                'description'    => 'Asset purchase ref: ' . $reference,
                'account_type'   => $accountType,
                'account_id'     => $request->account_id,
            ]);

            DB::commit();

            return redirect()->route('asset-purchases.index')->with('success', 'Purchase recorded successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    public function show(AssetPurchase $assetPurchase)
    {
        $assetPurchase->load(['items.asset.category', 'recorder']);
        return view('pages.assets.purchases.show', compact('assetPurchase'));
    }

    public function voucher(AssetPurchase $assetPurchase)
    {
        $setting = SchoolSetting::current();

        $fromAccountName = $assetPurchase->payment_type ? ucfirst(str_replace('_', ' ', $assetPurchase->payment_type)) : 'Cash / Petty Cash';

        $assetPurchase->loadMissing(['items.asset.category']);

        $rows = $assetPurchase->items->map(function ($item) {
            return [
                'description' => $item->asset->name . ' (' . ($item->asset->category->name ?? 'Uncategorized') . ')',
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
                'amount' => $item->total_price,
            ];
        })->toArray();

        return view('pages.vouchers.print', [
            'setting' => $setting,
            'voucherType' => 'Credit Voucher',
            'record' => $assetPurchase,
            'fromAccountName' => $fromAccountName,
            'rows' => $rows,
            'total' => $assetPurchase->total_amount,
        ]);
    }

    public function getAccounts(Request $request)
    {
        $accounts = match($request->type) {
            'bank'      => BankAccount::where('is_active', true)->get()->map(fn($a) => ['id' => $a->id, 'label' => $a->bank_name . ' - ' . $a->account_number]),
            'mobile'    => MobileBankingAccount::where('is_active', true)->get()->map(fn($a) => ['id' => $a->id, 'label' => $a->provider . ' - ' . $a->account_number]),
            'hand_cash' => HandCash::where('is_active', true)->get()->map(fn($a) => ['id' => $a->id, 'label' => $a->label]),
            default     => collect(),
        };

        return response()->json($accounts);
    }
}
