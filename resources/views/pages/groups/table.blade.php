<x-page-header title="Groups" :subtitle="__('Study groups such as Science, Commerce and Humanities.')">
    @if(auth()->user()?->hasPermission('create_groups'))
        <a href="{{ route('groups.create') }}" class="btn btn-primary btn-sm">
            + Add Group
        </a>
    @endif
</x-page-header>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Name (EN)</th>
                    <th>Name (BN)</th>
                    <th>Status</th>
                    <th width="160">Action</th>
                </tr>
            </thead>

            <tbody>
                @foreach ($groups as $group)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $group->name_en }}</td>
                        <td>{{ $group->name_bn }}</td>
                        <td>
                            @if(auth()->user()?->hasPermission('edit_groups'))
                                <form action="{{ route('groups.toggle-status', $group->id) }}" method="POST">
                                    @csrf
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input"
                                            id="statusSwitch{{ $group->id }}" onchange="this.form.submit()"
                                            {{ $group->status ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="statusSwitch{{ $group->id }}"><span class="sr-only">{{ __('Active') }}</span></label>
                                    </div>
                                </form>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td class="text-center">
                            <x-row-actions :label="__('Actions for :name', ['name' => $group->name_en])">
                                @if(auth()->user()?->hasPermission('edit_groups'))
                                    <x-row-actions.item :href="route('groups.edit', $group->id)" icon="fa-pen">{{ __('Edit') }}</x-row-actions.item>
                                @endif
                                @if(auth()->user()?->hasPermission('delete_groups'))
                                    <x-row-actions.item :action="route('groups.delete', $group->id)" method="DELETE" icon="fa-trash" danger
                                        :confirm="__('Delete this group?')" :confirm-action="__('Delete group')" :confirm-cancel="__('Keep group')">{{ __('Delete') }}</x-row-actions.item>
                                @endif
                            </x-row-actions>
                        </td>
                    </tr>
                @endforeach

                @if ($groups->isEmpty())
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">
                            No Group found
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
</div>
