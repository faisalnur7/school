<x-page-header :title="__('Bank Accounts')" :subtitle="__('Bank accounts the school receives and pays money through.')">
    <a href="{{ route('bank-accounts.create') }}" class="btn btn-primary btn-sm">
        {{ __('+ Add Bank Account') }}
    </a>
</x-page-header>

<div class="card">

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>#</th>
                    <th>{{ __('Bank Name') }}</th>
                    <th>{{ __('Account Name') }}</th>
                    <th>{{ __('Account Number') }}</th>
                    <th>{{ __('Branch') }}</th>
                    <th>{{ __('Opening Balance') }}</th>
                    <th>{{ __('Opening Date') }}</th>
                    <th>{{ __('Status') }}</th>
                    <th width="120">{{ __('Action') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($bankAccounts as $account)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td class="fw-semibold">{{ $account->bank_name }}</td>
                        <td>{{ $account->account_name }}</td>
                        <td><code style="font-size:12px;background:#f1f5f9;padding:2px 7px;border-radius:5px">{{ $account->account_number }}</code></td>
                        <td class="text-muted">{{ $account->branch_name ?? '—' }}</td>
                        <td class="mono fw-bold" style="color:#4338ca">{{ number_format($account->opening_balance, 2) }}</td>
                        <td class="mono" style="font-size:13px">{{ $account->opening_date->format('d/m/Y') }}</td>
                        <td>
                            <span class="badge badge-{{ $account->is_active ? 'success' : 'secondary' }}">
                                {{ $account->is_active ? __('Active') : __('Inactive') }}
                            </span>
                        </td>
                        <td class="text-center">
                            <x-row-actions>
                                <x-row-actions.item href="{{ route('bank-accounts.edit', $account->id) }}" icon="fa-pen">{{ __('Edit') }}</x-row-actions.item>
                                <x-row-actions.item action="{{ route('bank-accounts.destroy', $account->id) }}" method="DELETE" icon="fa-trash" danger confirm="{{ __('Delete this bank account?') }}" confirm-action="{{ __('Delete bank account') }}" confirm-cancel="{{ __('Keep bank account') }}">{{ __('Delete') }}</x-row-actions.item>
                            </x-row-actions>
                        </td>
                    </tr>
                @endforeach

                @if ($bankAccounts->isEmpty())
                    <tr>
                        <td colspan="9" class="text-center text-muted py-4">{{ __('No bank accounts found') }}</td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
    <div class="px-3 pt-3">{{ $bankAccounts->links() }}</div>
</div>
