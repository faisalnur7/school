<x-page-header title="Fee Categories" :subtitle="__('Types of fee the school charges, such as tuition, exam and transport.')">
    <a href="{{ route('fee-categories.create') }}" class="btn btn-primary btn-sm">
        + Add Fee Category
    </a>
</x-page-header>

<div class="card">

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 ds-table--stack">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Name (EN)</th>
                    <th>Name (BN)</th>
                    <th>Description</th>
                    <th>Applicable For</th>
                    <th>Status</th>
                    <th width="180">Action</th>
                </tr>
            </thead>

            <tbody>
                @foreach ($feeCategories as $feeCategory)
                    <tr>
                        <td class="ds-hide-sm">{{ $loop->iteration }}</td>
                        <td class="ds-stack-title">{{ $feeCategory->name }}</td>
                        <td data-label="{{ __('Name (BN)') }}">{{ $feeCategory->bn_name }}</td>
                        <td class="ds-hide-sm">
                            {{ Str::limit($feeCategory->description, 40) }}
                        </td>

                        <td data-label="{{ __('Applicable For') }}">
                            @php
                                $badgeClass = match($feeCategory->student_type) {
                                    'new'  => 'badge-success',
                                    'old'  => 'badge-warning',
                                    default => 'badge-secondary',
                                };
                                $badgeLabel = match($feeCategory->student_type) {
                                    'new'  => 'New Only',
                                    'old'  => 'Returning Only',
                                    default => 'All Students',
                                };
                            @endphp
                            <span class="badge {{ $badgeClass }}">{{ $badgeLabel }}</span>
                        </td>

                        <td data-label="{{ __('Status') }}">
                            <form action="{{ route('fee-categories.toggle-status', $feeCategory->id) }}"
                                method="POST">
                                @csrf
                                <div class="custom-control custom-switch">
                                    <input type="checkbox" class="custom-control-input"
                                        id="statusSwitch{{ $feeCategory->id }}" onchange="this.form.submit()"
                                        {{ $feeCategory->status ? 'checked' : '' }}>
                                    <label class="custom-control-label" for="statusSwitch{{ $feeCategory->id }}"><span class="sr-only">{{ __('Active') }}</span></label>
                                </div>
                            </form>
                        </td>

                        <td class="text-center ds-stack-actions">
                            <x-row-actions :label="__('Actions for :name', ['name' => $feeCategory->name])">
                                <x-row-actions.item href="{{ route('fee-categories.edit', $feeCategory->id) }}" icon="fa-pen">{{ __('Edit') }}</x-row-actions.item>
                                <x-row-actions.item action="{{ route('fee-categories.delete', $feeCategory->id) }}" method="DELETE" icon="fa-trash" danger confirm="{{ __('Delete fee category “:name”?', ['name' => $feeCategory->name]) }}" confirm-action="{{ __('Delete fee category') }}" confirm-cancel="{{ __('Keep fee category') }}">{{ __('Delete') }}</x-row-actions.item>
                            </x-row-actions>
                        </td>
                    </tr>
                @endforeach

                @if ($feeCategories->isEmpty())
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">
                            No fee categories found
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
</div>
