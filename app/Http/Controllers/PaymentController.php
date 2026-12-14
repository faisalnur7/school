<?php

namespace App\Http\Controllers;

use App\Support\AuditRecorder;
use Carbon\Carbon;
use App\Models\AccountTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Income;
use App\Models\JournalEntry;
use App\Models\Payment;
use App\Models\PaymentItem;
use App\Models\PaymentInventoryItem;
use App\Models\InventorySale;
use App\Models\InventorySaleItem;
use App\Models\StockMovement;
use App\Models\Transaction;
use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Group;
use App\Models\SchoolSetting;
use Mpdf\Mpdf;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $query = Payment::with([
            'student.academicInformations.schoolClass',
            'student.academicInformations.section',
            'student.academicInformations.group',
            'items.fee.feeSet',
            'inventorySale.items.inventoryItem',
            'inventoryDueItems.inventorySaleItem.inventoryItem.category',
            'collector',
        ]);

        if ($request->filled('from')) {
            $query->whereDate('payment_date', '>=', $request->from);
        }

        if ($request->filled('to')) {
            $query->whereDate('payment_date', '<=', $request->to);
        }

        if ($request->filled('q')) {
            $term = trim((string) $request->q);
            $query->where(function ($q) use ($term) {
                $q->where('receipt_no', 'like', "%{$term}%")
                  ->orWhereHas('student', fn ($s) => $s
                      ->where('student_cid', 'like', "%{$term}%")
                      ->orWhere('full_name_en', 'like', "%{$term}%"));
            });
        }

        // Paginated: the list used to load every payment ever made (1,100+ rows).
        $data['payments'] = $query->orderByDesc('payment_date')->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();
        $data['from']     = $request->from;
        $data['to']       = $request->to;
        $data['q']        = $request->q;

        return view('pages.payments.index', $data);
    }
    
    public function receipt(Payment $payment){
        $payment->load([
            'items.fee.feeSet.items.category',
            'student.latestAcademicInformation.academicSession',
            'student.latestAcademicInformation.schoolClass',
            'student.latestAcademicInformation.section',
            'collector',
            'inventorySale.items.inventoryItem.category',
            'inventoryDueItems.inventorySaleItem.inventoryItem.category',
        ]);
        $setting = SchoolSetting::current();
        $receiptSummary = $this->buildReceiptSummary($payment);
        $inventorySaleItems = $payment->inventory_sale_id
            ? InventorySale::with('items.inventoryItem.category')
                ->find($payment->inventory_sale_id)
                ?->items ?? collect()
            : collect();

        return view('pages.payments.receipt', compact('payment', 'setting', 'receiptSummary', 'inventorySaleItems'));
    }

    public function receiptPdf(Payment $payment)
    {
        $payment->load([
            'items.fee.feeSet.items.category',
            'student.latestAcademicInformation.academicSession',
            'student.latestAcademicInformation.schoolClass',
            'student.latestAcademicInformation.section',
            'collector',
            'inventorySale.items.inventoryItem.category',
            'inventoryDueItems.inventorySaleItem.inventoryItem.category',
        ]);
        $setting = SchoolSetting::current();
        $receiptSummary = $this->buildReceiptSummary($payment);
        $inventorySaleItems = $payment->inventory_sale_id
            ? InventorySale::with('items.inventoryItem.category')->find($payment->inventory_sale_id)?->items ?? collect()
            : collect();

        $html = view('pages.payments.receipt-pdf', compact('payment', 'setting', 'receiptSummary', 'inventorySaleItems'))->render();
        $pdf = new Mpdf(['mode' => 'utf-8', 'format' => 'A4', 'margin_top' => 10, 'margin_bottom' => 10]);
        $pdf->WriteHTML($html);

        return response($pdf->Output('', 'S'), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="receipt-' . ($payment->receipt_no ?: $payment->id) . '.pdf"',
        ]);
    }

    public function buildReceiptSummary(Payment $payment): array
    {
        $payment->loadMissing('items.fee');

        $feeRecords = $payment->items
            ->map(fn ($item) => $item->fee)
            ->filter()
            ->unique('id')
            ->values();

        $feeSubtotal = (float) $feeRecords->sum(fn ($fee) => (float) ($fee->amount ?? 0));
        $inventorySaleTotal = (float) ($payment->inventorySale?->total_amount ?? 0);
        $validDueItems = $payment->validInventoryDueItems();
        $inventoryDueTotal = (float) $validDueItems->sum(fn ($item) => (float) ($item->inventorySaleItem?->subtotal ?? 0));
        $discountAmt = round((float) ($payment->discount_amount ?? 0), 2);
        $subtotal = round($feeSubtotal + $inventorySaleTotal + $inventoryDueTotal, 2);

        // Payment items of the same fees on this payment and on the ones collected before it.
        $feeItemsSoFar = $feeRecords->isEmpty()
            ? collect()
            : $this->paymentsUpTo($payment, PaymentItem::query()->select('payment_items.*'))
                ->whereIn('payment_items.fee_id', $feeRecords->pluck('id')->all())
                ->join('payments', 'payments.id', '=', 'payment_items.payment_id')
                ->get();

        // A fee's waiver is recorded once, on the first payment that collected it, so add up
        // what this and earlier payments recorded. Very old payments only have the total on
        // payments.scholarship_amount; use it when no payment item carries a breakdown.
        $scholarshipAmt = round((float) $feeItemsSoFar->sum('scholarship_amount'), 2);
        $freeStudentshipAmt = round((float) $feeItemsSoFar->sum('free_studentship_amount'), 2);
        if ($scholarshipAmt <= 0 && $freeStudentshipAmt <= 0) {
            $scholarshipAmt = round((float) $payment->scholarship_received_amount, 2);
        }

        $previouslyPaid = (float) $feeItemsSoFar
            ->where('payment_id', '!=', $payment->id)
            ->sum(fn ($item) => (float) $item->amount);

        // Inventory dues: the part of each sale item settled before this payment.
        foreach ($validDueItems as $dueItem) {
            $saleItem = $dueItem->inventorySaleItem;
            $paidHereOrLater = (float) $this->paymentsUpTo($payment, PaymentInventoryItem::query(), true)
                ->join('payments', 'payments.id', '=', 'payment_inventory_items.payment_id')
                ->where('payment_inventory_items.inventory_sale_item_id', $saleItem->id)
                ->sum('payment_inventory_items.amount');
            $previouslyPaid += max(0, (float) ($saleItem->paid_amount ?? 0) - $paidHereOrLater);
        }
        $previouslyPaid = round($previouslyPaid, 2);

        $totalDue = round(max(0, $subtotal - $scholarshipAmt - $freeStudentshipAmt - $discountAmt - $previouslyPaid), 2);
        $totalPaid = round((float) $payment->amount, 2);
        $balanceDue = round(max(0, $totalDue - $totalPaid), 2);

        return [
            'feeSubtotal' => $feeSubtotal,
            'subtotal' => $subtotal,
            'scholarshipAmt' => $scholarshipAmt,
            'freeStudentshipAmt' => $freeStudentshipAmt,
            'discountAmt' => $discountAmt,
            'previouslyPaid' => $previouslyPaid,
            'totalDue' => $totalDue,
            'totalPaid' => $totalPaid,
            'balanceDue' => $balanceDue,
        ];
    }

    /**
     * Limit a query joined to payments to the payments collected up to and including this one
     * (or, with $fromHere, to this one and the ones collected after it), in the order the
     * receipts were issued: by payment date, then by id.
     */
    private function paymentsUpTo(Payment $payment, $query, bool $fromHere = false)
    {
        $date = Carbon::parse($payment->payment_date ?: $payment->created_at)->toDateString();

        return $query->where(function ($q) use ($payment, $date, $fromHere) {
            $q->whereDate('payments.payment_date', $fromHere ? '>' : '<', $date)
                ->orWhere(function ($same) use ($payment, $date, $fromHere) {
                    $same->whereDate('payments.payment_date', '=', $date)
                        ->where('payments.id', $fromHere ? '>=' : '<=', $payment->id);
                });
        });
    }

    public function edit(Payment $payment)
    {
        $payment->load([
            'items.fee.feeSet.items.category',
            'student',
            'collector',
            'inventorySale.items.inventoryItem.category',
            'inventoryDueItems.inventorySaleItem.inventoryItem.category',
        ]);
        
        return view('pages.payments.edit', compact('payment'));
    }

    public function update(Request $request, Payment $payment)
    {
        $request->validate([
            'amount' => 'nullable|numeric|min:0',
            'payment_date' => 'required|date',
            'payment_method' => 'required|string',
            'description' => 'nullable|string',
            'items' => 'nullable|array',
            'items.*.amount' => 'nullable|numeric|min:0',
            'sale_items' => 'nullable|array',
            'sale_items.*.quantity' => 'nullable|integer|min:1',
            'sale_items.*.unit_price' => 'nullable|numeric|min:0',
            'sale_items.*.paid_amount' => 'nullable|numeric|min:0',
        ]);

        $itemsInput = $request->input('items', []);
        $saleItemsInput = $request->input('sale_items', []);
        $hasStructuredItems = (is_array($itemsInput) && count($itemsInput)) || (is_array($saleItemsInput) && count($saleItemsInput));
        $paymentDate = Carbon::parse($request->payment_date)->toDateString();

        DB::transaction(function () use ($payment, $request, $itemsInput, $saleItemsInput, $hasStructuredItems, $paymentDate) {
            $payment->refresh();
            $payment->loadMissing(['items.fee', 'inventorySale.items.inventoryItem', 'inventoryDueItems.inventorySaleItem.inventoryItem']);

            $payment->update([
                'payment_date' => $paymentDate,
                'payment_method' => $request->payment_method,
                'description' => $request->description,
            ]);
            $this->syncPaymentBusinessDates($payment, $paymentDate);

            if ($hasStructuredItems) {
                $affectedFeeIds = [];

                foreach ((array) $itemsInput as $id => $vals) {
                    $item = PaymentItem::where('id', $id)
                        ->where('payment_id', $payment->id)
                        ->with('fee')
                        ->first();
                    if (!$item) {
                        continue;
                    }

                    $fee = $item->fee;
                    $newItemAmount = round((float) ($vals['amount'] ?? $item->amount), 2);
                    $newItemAmount = min(max(0, $newItemAmount), max(0, $fee ? $this->feeNetAmount($fee) : $newItemAmount));
                    $item->amount = $newItemAmount;
                    $item->save();

                    if ($fee) {
                        $affectedFeeIds[$fee->id] = true;
                    }
                }

                if (is_array($saleItemsInput) && count($saleItemsInput) && $payment->inventorySale) {
                    foreach ($saleItemsInput as $id => $vals) {
                        $si = InventorySaleItem::where('id', $id)
                            ->where('inventory_sale_id', $payment->inventory_sale_id)
                            ->lockForUpdate()
                            ->first();
                        if (!$si) {
                            continue;
                        }

                        $oldQty = (int) $si->quantity;
                        $oldSubtotal = (float) $si->subtotal;
                        $oldPaid = (float) ($si->paid_amount ?? $oldSubtotal);

                        $qty = (int) ($vals['quantity'] ?? $oldQty);
                        $unit = round((float) ($vals['unit_price'] ?? $si->unit_price), 2);
                        $subtotal = round($qty * $unit, 2);
                        $paidAmount = round((float) ($vals['paid_amount'] ?? $oldPaid), 2);
                        $paidAmount = min(max(0, $paidAmount), $subtotal);

                        $stockDelta = $qty - $oldQty;
                        if ($stockDelta !== 0) {
                            $inventoryItem = $si->inventoryItem()->lockForUpdate()->first();
                            if ($inventoryItem && !$inventoryItem->isMadeToOrder()) {
                                if ($stockDelta > 0) {
                                    $inventoryItem->decrement('current_stock', $stockDelta);
                                } else {
                                    $inventoryItem->increment('current_stock', abs($stockDelta));
                                }

                                \App\Models\StockMovement::create([
                                    'inventory_item_id' => $inventoryItem->id,
                                    'type' => $stockDelta > 0 ? 'sale_adjustment' : 'sale_return',
                                    'quantity_change' => -$stockDelta,
                                    'unit_price' => $unit,
                                    'created_by' => auth()->id(),
                                    'note' => 'Inventory sale edit for receipt ' . $payment->receipt_no,
                                ]);
                            }
                        }

                        $si->quantity = $qty;
                        $si->unit_price = $unit;
                        $si->subtotal = $subtotal;
                        $si->paid_amount = $paidAmount;
                        $si->save();
                    }

                    $payment->inventorySale->total_amount = (float) $payment->inventorySale->items()->sum('subtotal');
                    $payment->inventorySale->save();
                }

                foreach (array_keys($affectedFeeIds) as $feeId) {
                    $this->syncFeePaymentState($feeId);
                }

                $payment->amount = $payment->fee_received_amount + $payment->inventory_received_amount;
                $payment->gross_amount = $payment->calculated_gross_amount;
                $payment->save();

                return;
            }

            $newAmount = (float) $request->amount;
            $payment->update([
                'amount' => $newAmount,
                'gross_amount' => $newAmount,
                'payment_date' => $paymentDate,
                'payment_method' => $request->payment_method,
                'description' => $request->description,
            ]);

            $items = $payment->items()->with('fee')->get();
            $itemTotal = (float) $items->sum('amount');

            if ($items->isNotEmpty() && $itemTotal > 0 && $newAmount !== $itemTotal) {
                $scale = $newAmount / $itemTotal;
                $lastItem = $items->last();
                $runningTotal = 0.0;

                foreach ($items as $item) {
                    $oldItemAmount = (float) $item->amount;
                    $updatedAmount = round($oldItemAmount * $scale, 2);
                    $runningTotal += $updatedAmount;

                    if ($item->is($lastItem)) {
                        $updatedAmount += round($newAmount - $runningTotal, 2);
                    }

                    $item->amount = $updatedAmount;
                    $item->save();

                    $fee = $item->fee;
                    $fee->paid_amount += round($updatedAmount - $oldItemAmount, 2);
                    $netAmount = $this->feeNetAmount($fee);
                    $fee->paid_amount = max(0, min($fee->paid_amount, $netAmount));
                    $fee->status = $fee->paid_amount <= 0 ? 'pending' : ($fee->paid_amount >= $netAmount ? 'paid' : 'partial');
                    $fee->save();
                }
            }

            $payment->gross_amount = $newAmount;
            $payment->save();
        });

        return redirect()->back()->with('success', 'Payment updated successfully');
    }

    private function syncPaymentBusinessDates(Payment $payment, string $paymentDate): void
    {
        $references = Transaction::withTrashed()
            ->where('transactionable_type', Payment::class)
            ->where('transactionable_id', $payment->id)
            ->pluck('reference_no')
            ->filter()
            ->values();

        Transaction::withTrashed()
            ->where('transactionable_type', Payment::class)
            ->where('transactionable_id', $payment->id)
            ->auditedUpdate(['transaction_date' => $paymentDate]);

        Income::withTrashed()
            ->whereIn('reference_no', $references)
            ->get()
            ->each(function (Income $income) use ($paymentDate): void {
                $income->income_date = $paymentDate;
                $income->save();
            });

        JournalEntry::withTrashed()
            ->where('source_type', Payment::class)
            ->where('source_id', $payment->id)
            ->auditedUpdate(['date' => $paymentDate]);
    }

    public function destroy(Payment $payment)
    {
        $payment->loadMissing([
            'items.fee',
            'inventorySale.items.inventoryItem',
            'inventoryDueItems.inventorySaleItem.inventoryItem',
        ]);

        $studentId = $payment->student_id;
        $receiptNo = $payment->receipt_no;
        $affectedFeeIds = $payment->items->pluck('fee_id')->filter()->unique()->values()->all();
        $inventorySaleItems = $payment->inventorySale?->items ?? collect();
        $inventoryDueItems = $payment->inventoryDueItems ?? collect();

        DB::transaction(function () use ($payment, $receiptNo, $affectedFeeIds, $inventorySaleItems, $inventoryDueItems) {
            foreach ($inventoryDueItems as $paymentDueItem) {
                $saleItem = $paymentDueItem->inventorySaleItem()->lockForUpdate()->first();
                if (!$saleItem) {
                    continue;
                }

                $paidAmount = round((float) ($paymentDueItem->amount ?? 0), 2);
                if ($paidAmount <= 0) {
                    continue;
                }

                $saleItem->paid_amount = max(0, (float) ($saleItem->paid_amount ?? 0) - $paidAmount);
                $saleItem->save();
            }

            foreach ($inventorySaleItems as $saleItem) {
                $inventoryItem = $saleItem->inventoryItem()->lockForUpdate()->first();
                if ($inventoryItem && !$inventoryItem->isMadeToOrder() && (int) $saleItem->quantity > 0) {
                    $inventoryItem->increment('current_stock', (int) $saleItem->quantity);
                }

                if ($inventoryItem && filled($receiptNo)) {
                    StockMovement::where('inventory_item_id', $inventoryItem->id)
                        ->where('note', 'like', '%' . $receiptNo . '%')
                        ->auditedDelete();
                }
            }

            $this->deletePaymentIncomeTrail($payment, $receiptNo);

            Transaction::withTrashed()
                ->where('transactionable_type', Payment::class)
                ->where('transactionable_id', $payment->id)
                ->get()
                ->each
                ->forceDelete();

            JournalEntry::withTrashed()
                ->where('source_type', Payment::class)
                ->where('source_id', $payment->id)
                ->get()
                ->each
                ->forceDelete();

            $this->moveWaiversToNextPayment($payment->items);
            $payment->delete();

            foreach ($affectedFeeIds as $feeId) {
                $this->syncFeePaymentState((int) $feeId, true);
            }
        });

        return redirect()
            ->route('fees.collect_payment', ['student_id' => $studentId])
            ->with('success', 'Payment deleted successfully.');
    }

    public function removeItem(\App\Models\PaymentItem $paymentItem)
    {
        DB::transaction(function () use ($paymentItem) {
            $payment = $paymentItem->payment;
            $feeId = $paymentItem->fee_id;
            $this->moveWaiversToNextPayment(collect([$paymentItem]));
            $paymentItem->delete();

            if ($feeId) {
                $this->syncFeePaymentState($feeId);
            }

            $this->syncPaymentTotals($payment->fresh(['items.fee', 'inventorySale.items', 'inventoryDueItems.inventorySaleItem']));
        });

        if (request()->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Payment item removed successfully']);
        }

        return redirect()->back()->with('success', 'Payment item removed successfully');
    }

    public function removeInventoryItem(InventorySaleItem $saleItem)
    {
        DB::transaction(function () use ($saleItem) {
            $saleItem->loadMissing('inventoryItem', 'inventorySale.payment');
            $sale = $saleItem->inventorySale;
            $payment = $sale?->payment;
            $inventoryItem = $saleItem->inventoryItem;

            if ($inventoryItem && !$inventoryItem->isMadeToOrder() && $saleItem->quantity) {
                $inventoryItem->increment('current_stock', (int) $saleItem->quantity);

                \App\Models\StockMovement::create([
                    'inventory_item_id' => $inventoryItem->id,
                    'type' => 'sale_return',
                    'quantity_change' => (int) $saleItem->quantity,
                    'unit_price' => (float) $saleItem->unit_price,
                    'created_by' => auth()->id(),
                    'note' => 'Inventory sale item removed from receipt ' . ($payment?->receipt_no ?? 'N/A'),
                ]);
            }

            $saleItem->delete();

            if ($sale) {
                $remainingItems = $sale->items()->get();
                if ($remainingItems->isNotEmpty()) {
                    $sale->total_amount = (float) $remainingItems->sum('subtotal');
                    $sale->save();
                } else {
                    $payment?->forceFill(['inventory_sale_id' => null])->save();
                    $sale->delete();
                }
            }

            if ($payment) {
            $this->syncPaymentTotals($payment->fresh(['items.fee', 'inventorySale.items', 'inventoryDueItems.inventorySaleItem']));
            }
        });

        if (request()->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Inventory item removed successfully']);
        }

        return redirect()->back()->with('success', 'Inventory item removed successfully');
    }

    /**
     * What the student has to pay for a fee: its amount less the scholarship and free
     * studentship recorded on its payment items (each recorded once per fee).
     */
    private function feeNetAmount(\App\Models\Fee $fee): float
    {
        $waivers = (float) PaymentItem::where('fee_id', $fee->id)
            ->sum(DB::raw('COALESCE(scholarship_amount, 0) + COALESCE(free_studentship_amount, 0)'));

        return max(0, round((float) $fee->net_amount - $waivers, 2));
    }

    /**
     * A fee's waiver is recorded only on the first payment that collected it. Before such a
     * payment item is deleted, hand its waiver to the fee's next remaining payment item, so the
     * later receipts and the fee's balance still account for it.
     */
    private function moveWaiversToNextPayment($items): void
    {
        foreach ($items as $item) {
            $scholarship = round((float) ($item->scholarship_amount ?? 0), 2);
            $freeStudentship = round((float) ($item->free_studentship_amount ?? 0), 2);
            if (! $item->fee_id || ($scholarship <= 0 && $freeStudentship <= 0)) {
                continue;
            }

            $next = PaymentItem::query()
                ->select('payment_items.*')
                ->join('payments', 'payments.id', '=', 'payment_items.payment_id')
                ->where('payment_items.fee_id', $item->fee_id)
                ->where('payment_items.payment_id', '!=', $item->payment_id)
                ->orderBy('payments.payment_date')
                ->orderBy('payments.id')
                ->lockForUpdate()
                ->first();
            if (! $next) {
                continue;
            }

            $next->scholarship_amount = round((float) $next->scholarship_amount + $scholarship, 2);
            $next->free_studentship_amount = round((float) $next->free_studentship_amount + $freeStudentship, 2);
            $next->save();

            if ($scholarship > 0) {
                Payment::whereKey($next->payment_id)->increment('scholarship_amount', $scholarship);
            }
        }
    }

    private function syncFeePaymentState(int $feeId, bool $deactivateWhenUnpaid = false): void
    {
        $fee = \App\Models\Fee::find($feeId);
        if (!$fee) {
            return;
        }

        $paid = (float) PaymentItem::where('fee_id', $feeId)->sum('amount');
        $netAmount = $this->feeNetAmount($fee);
        $fee->paid_amount = max(0, min($paid, $netAmount));
        $fee->status = $fee->paid_amount <= 0 ? 'pending' : ($fee->paid_amount >= $netAmount ? 'paid' : 'partial');
        if ($deactivateWhenUnpaid && $paid <= 0) {
            $fee->is_active = false;
        }
        $fee->save();
    }

    private function syncPaymentTotals(Payment $payment): void
    {
        $payment->loadMissing(['items.fee', 'inventorySale.items', 'inventoryDueItems.inventorySaleItem.inventoryItem.category']);
        $feeReceived = (float) $payment->items->sum('amount');
        $feeGross = (float) $payment->items->sum(fn ($item) => (float) ($item->fee?->amount ?? $item->amount));
        $validDueItems = method_exists($payment, 'validInventoryDueItems')
            ? $payment->validInventoryDueItems()
            : ($payment->inventoryDueItems ?? collect())->filter(fn ($item) => $item->inventorySaleItem?->inventoryItem);
        $inventoryReceived = (float) ($payment->inventorySale?->paid_amount ?? 0) + (float) $validDueItems->sum('amount');
        $inventoryGross = (float) ($payment->inventorySale?->total_amount ?? 0);
        $inventoryGross += (float) $validDueItems->sum(fn ($item) => (float) ($item->inventorySaleItem?->subtotal ?? 0));

        $payment->amount = round($feeReceived + $inventoryReceived, 2);
        $payment->gross_amount = round($feeGross + $inventoryGross, 2);
        $payment->save();
    }

    private function deletePaymentIncomeTrail(Payment $payment, ?string $receiptNo): void
    {
        $incomes = Income::withTrashed()
            ->where(function ($query) use ($payment, $receiptNo) {
                $query->where('payment_id', $payment->id);

                if (filled($receiptNo)) {
                    $query->orWhere(function ($legacy) use ($receiptNo) {
                        $legacy->whereIn('title', ['Student Payment', 'Transport Fee', 'Inventory Sale', 'Inventory Sales'])
                            ->where(function ($match) use ($receiptNo) {
                                $match->where('description', 'like', '%' . $receiptNo . '%')
                                    ->orWhere('reference_no', $receiptNo);
                            });
                    });
                }
            })
            ->get();

        // Events are off below, so note the deleted incomes first.
        $incomes->each(fn ($income) => app(AuditRecorder::class)->record('deleted', $income));

        Income::withoutEvents(function () use ($incomes) {
            foreach ($incomes as $income) {
                $accountTransactions = AccountTransaction::where('transactionable_type', Income::class)
                    ->where('transactionable_id', $income->id)
                    ->get();

                foreach ($accountTransactions as $accountTransaction) {
                    $accountType = $accountTransaction->account_type;
                    $accountId = (int) $accountTransaction->account_id;
                    $amount = (float) $accountTransaction->amount;

                    if ($accountType && $accountId && class_exists($accountType)) {
                        if ($accountTransaction->type === 'credit') {
                            $accountType::where('id', $accountId)->decrement('balance', $amount);
                        } else {
                            $accountType::where('id', $accountId)->increment('balance', $amount);
                        }
                    }

                    $accountTransaction->delete();
                }

                Transaction::withTrashed()
                    ->where('transactionable_type', Income::class)
                    ->where('transactionable_id', $income->id)
                    ->get()
                    ->each
                    ->forceDelete();

                JournalEntry::withTrashed()
                    ->where('source_type', Income::class)
                    ->where('source_id', $income->id)
                    ->get()
                    ->each
                    ->forceDelete();

                $income->forceDelete();
            }
        });
    }
}
