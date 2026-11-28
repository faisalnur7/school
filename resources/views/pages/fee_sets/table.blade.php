@php
    $showHeader = $showHeader ?? true;
@endphp

@if($showHeader)
    <x-page-header title="Fee Sets" :subtitle="__('Fee categories bundled with amounts for each class and session.')">
        <a href="{{ route('fee-sets.index') }}" class="btn btn-primary btn-sm">
            + Add Fee Set
        </a>
    </x-page-header>
@endif

<div class="card fee-set-table-card {{ $showHeader ? '' : 'fee-set-table-card--embedded' }}">

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Class</th>
                    <th>Categories & Amounts</th>
                    <th>Name (EN)</th>
                    <th>Frequency</th>
                    <th>Description</th>
                    <th width="180">Action</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($feeSets as $feeSet)
                    <tr>
                        <td>{{ $loop->iteration }}</td>

                        <td>{{ $feeSet->schoolClass->name_en ?? 'All Classes' }}</td>

                        <td>
                            @if ($feeSet->items->isNotEmpty())
                                <ul class="mb-0">
                                    @foreach ($feeSet->items as $item)
                                        @php
                                            $isTransport = ($item->category->is_transport ?? 0) || (($item->category->name ?? '') === 'Transport Fee');
                                        @endphp
                                        <li>
                                            {{ $item->category->name ?? '-' }}
                                            @unless($isTransport)
                                                : {{ number_format($item->amount, 2) }}
                                            @endunless
                                        </li>
                                    @endforeach
                                </ul>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>

                        <td>{{ $feeSet->name }}</td>

                        <td>
                            <span class="badge badge-info text-capitalize">
                                {{ $feeSet->frequency }}
                            </span>
                        </td>

                        <td>{{ Str::limit($feeSet->description, 30) }}</td>

                        <td class="text-center">
                            <x-row-actions :label="__('Actions for :name', ['name' => $feeSet->name])">
                                <x-row-actions.item href="{{ route('fee-sets.edit', $feeSet->id) }}" icon="fa-pen">{{ __('Edit') }}</x-row-actions.item>
                                <x-row-actions.item action="{{ route('fee-sets.destroy', $feeSet->id) }}" method="DELETE" icon="fa-trash" danger confirm="{{ __('Delete this fee set?') }}" confirm-action="{{ __('Delete fee set') }}" confirm-cancel="{{ __('Keep fee set') }}">{{ __('Delete') }}</x-row-actions.item>
                            </x-row-actions>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">
                            No fee sets found
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
