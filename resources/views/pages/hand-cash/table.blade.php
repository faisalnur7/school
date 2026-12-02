<x-page-header title="Hand Cash" :subtitle="__('Cash kept on hand, with transfers to bank accounts.')">
    @if($pettyCash)
    <button type="button" class="btn btn-warning btn-sm" data-toggle="modal" data-target="#transferModal">
        <i class="fas fa-exchange-alt"></i> Transfer to Bank
    </button>
    @endif
    <a href="{{ route('hand-cash.create') }}" class="btn btn-primary btn-sm">
        + Add Hand Cash
    </a>
</x-page-header>

<div class="card">

    @if($pettyCash)
    <div class="px-3 pt-3">
        <div class="alert alert-info mb-0 d-flex justify-content-between align-items-center">
            <span><strong>Petty Cash Balance ({{ $pettyCash->label }}):</strong></span>
            <span class="font-weight-bold" style="font-size:1.1rem">{{ number_format($pettyCash->balance, 2) }}</span>
        </div>
    </div>
    @endif

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Label</th>
                    <th>Opening Amount</th>
                    <th>Opening Date</th>
                    <th>Recorded By</th>
                    <th>Status</th>
                    <th>Notes</th>
                    <th width="120">Action</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($handCashes as $cash)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td class="fw-semibold">{{ $cash->label }}</td>
                        <td class="mono fw-bold" style="color:#4338ca">{{ number_format($cash->opening_amount, 2) }}</td>
                        <td class="mono" style="font-size:13px">{{ $cash->opening_date->format('d/m/Y') }}</td>
                        <td class="text-muted" style="font-size:13px">{{ $cash->recorder->name ?? '—' }}</td>
                        <td>
                            <span class="badge badge-{{ $cash->is_active ? 'success' : 'secondary' }}">
                                {{ $cash->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td class="text-muted" style="font-size:13px">{{ Str::limit($cash->notes, 40) ?? '—' }}</td>
                        <td class="text-center d-flex flex-column flex-sm-row justify-content-center align-items-stretch align-items-sm-center gap-1">
                            <x-row-actions>
                                <x-row-actions.item href="{{ route('hand-cash.edit', $cash->id) }}" icon="fa-pen">{{ __('Edit') }}</x-row-actions.item>
                                <x-row-actions.item action="{{ route('hand-cash.destroy', $cash->id) }}" method="DELETE" icon="fa-trash" danger confirm="{{ __('Delete this hand cash entry?') }}" confirm-action="{{ __('Delete hand cash entry') }}" confirm-cancel="{{ __('Keep hand cash entry') }}">{{ __('Delete') }}</x-row-actions.item>
                            </x-row-actions>
                        </td>
                    </tr>
                @endforeach

                @if ($handCashes->isEmpty())
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">No hand cash entries found</td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
    <div class="px-3 pt-3">{{ $handCashes->links() }}</div>
</div>

@if($pettyCash && $bankAccounts->isNotEmpty())
<div class="modal fade" id="transferModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Transfer from Petty Cash to Bank</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <form action="{{ route('hand-cash.transfer-to-bank') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="form-group">
                        <label for="hand-cash-table-bank-account-id">Bank Account</label>
                        <select id="hand-cash-table-bank-account-id" name="bank_account_id" class="form-control" required>
                            <option value="">— Select Bank —</option>
                            @foreach($bankAccounts as $bank)
                            <option value="{{ $bank->id }}">{{ $bank->bank_name }} — {{ $bank->account_number }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="hand-cash-table-amount">Amount <small class="text-muted">(Available: {{ number_format($pettyCash->balance, 2) }})</small></label>
                        <input id="hand-cash-table-amount" type="number" name="amount" class="form-control" step="0.01" min="0.01" max="{{ $pettyCash->balance }}" required>
                    </div>
                    <div class="form-group">
                        <label for="hand-cash-table-description">Description <small class="text-muted">(optional)</small></label>
                        <input id="hand-cash-table-description" type="text" name="description" class="form-control" maxlength="255">
                    </div>
                </div>
                <div class="modal-footer flex-column flex-sm-row">
                    <button type="button" class="btn btn-secondary w-100 w-sm-auto" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning w-100 w-sm-auto">Transfer</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
