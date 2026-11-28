<x-page-header title="Classes" :subtitle="__('Classes offered by the school and the order they appear in.')">
    @if(auth()->user()?->hasPermission('create_classes'))
        <a href="{{ route('classes.create') }}" class="btn btn-primary btn-sm">
            + Add Class
        </a>
    @endif
</x-page-header>

<div class="card">

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 ds-table--stack">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Order</th>
                    <th>Name (EN)</th>
                    <th>Name (BN)</th>
                    <th class="text-center">Status</th>
                    <th width="180">Action</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($classes as $class)
                    <tr>
                        <td class="ds-hide-sm">{{ $loop->iteration }}</td>
                        <td class="ds-hide-sm">{{ $class->order }}</td>
                        <td class="ds-stack-title">{{ $class->name_en }}</td>
                        <td data-label="{{ __('Name (BN)') }}">{{ $class->name_bn }}</td>
                        <td class="text-center" data-label="{{ __('Status') }}">
                            @if(auth()->user()?->hasPermission('edit_classes'))
                                <form action="{{ route('classes.toggle-status', $class->id) }}" method="POST">
                                    @csrf
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input"
                                            id="statusSwitch{{ $class->id }}" onchange="this.form.submit()"
                                            {{ $class->status ? 'checked' : '' }}>
                                        <label class="custom-control-label"
                                            for="statusSwitch{{ $class->id }}"><span class="sr-only">{{ __('Active') }}</span></label>
                                    </div>
                                </form>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td class="text-center ds-stack-actions">
                            <x-row-actions :label="__('Actions for :name', ['name' => $class->name_en])">
                                @if(auth()->user()?->hasPermission('edit_classes'))
                                    <x-row-actions.item href="{{ route('classes.edit', $class->id) }}" icon="fa-pen">{{ __('Edit') }}</x-row-actions.item>
                                @endif
                                @if(auth()->user()?->hasPermission('delete_classes'))
                                    <x-row-actions.item action="{{ route('classes.delete', $class->id) }}" method="DELETE" icon="fa-trash" danger confirm="{{ __('Delete class “:name”?', ['name' => $class->name_en]) }}" confirm-action="{{ __('Delete class') }}" confirm-cancel="{{ __('Keep class') }}">{{ __('Delete') }}</x-row-actions.item>
                                @endif
                            </x-row-actions>
                        </td>
                    </tr>
                @endforeach

                @if($classes->isEmpty())
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">
                            No Class found
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
</div>
