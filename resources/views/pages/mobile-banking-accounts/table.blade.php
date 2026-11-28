<x-page-header :title="__('Mobile Banking Accounts')" :subtitle="__('bKash, Nagad and other mobile wallets used to collect payments.')">
    <a href="{{ route('mobile-banking-accounts.create') }}" class="btn btn-primary btn-sm">
        {{ __('+ Add Mobile Account') }}
    </a>
</x-page-header>

<div class="card">

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>#</th>
                    <th>{{ __('Provider') }}</th>
                    <th>{{ __('Account Name') }}</th>
                    <th>{{ __('Account Number') }}</th>
                    <th>{{ __('Type') }}</th>
                    <th>{{ __('Opening Balance') }}</th>
                    <th>{{ __('Opening Date') }}</th>
                    <th>{{ __('Status') }}</th>
                    <th width="120">{{ __('Action') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($accounts as $account)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>
                            <span class="badge badge-info" style="font-size:11px">
                                {{ $account->provider }}
                            </span>
                        </td>
                        <td class="fw-semibold">{{ $account->account_name }}</td>
                        <td><code
                                style="font-size:12px;background:#f1f5f9;padding:2px 7px;border-radius:5px">{{ $account->account_number }}</code>
                        </td>
                        <td class="text-muted" style="font-size:13px">{{ $account->account_type }}</td>
                        <td class="mono fw-bold" style="color:#4338ca">
                            {{ number_format($account->opening_balance, 2) }}</td>
                        <td class="mono" style="font-size:13px">{{ $account->opening_date->format('d/m/Y') }}</td>
                        <td>
                            <span class="badge badge-{{ $account->is_active ? 'success' : 'secondary' }}">
                                {{ $account->is_active ? __('Active') : __('Inactive') }}
                            </span>
                        </td>
                        <td class="text-center">
                            <x-row-actions>
                                <x-row-actions.item href="{{ route('mobile-banking-accounts.edit', $account->id) }}" icon="fa-pen">{{ __('Edit') }}</x-row-actions.item>
                                <x-row-actions.item action="{{ route('mobile-banking-accounts.destroy', $account->id) }}" method="DELETE" icon="fa-trash" danger confirm="{{ __('Delete this account?') }}" confirm-action="{{ __('Delete account') }}" confirm-cancel="{{ __('Keep account') }}">{{ __('Delete') }}</x-row-actions.item>
                            </x-row-actions>
                        </td>
                    </tr>
                @endforeach

                @if ($accounts->isEmpty())
                    <tr>
                        <td colspan="9" class="text-center text-muted py-4">{{ __('No mobile banking accounts found') }}</td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
    <div class="px-3 pt-3">{{ $accounts->links() }}</div>
</div>
