<x-page-header title="Sections" :subtitle="__('Sections within each class.')">
    @if(auth()->user()?->hasPermission('create_sections'))
        <a href="{{ route('sections.create') }}" class="btn btn-primary btn-sm">
            + Add Section
        </a>
    @endif
</x-page-header>

<div class="card">

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Class</th>
                    <th>Name (EN)</th>
                    <th>Name (BN)</th>
                    <th>{{ __('Shift') }}</th>
                    <th>{{ __('Version') }}</th>
                    <th>Status</th>
                    <th width="180">Action</th>
                </tr>
            </thead>

            <tbody>
                @foreach ($sections as $section)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $section->schoolClass->name_en }}</td>
                        <td>{{ $section->name_en }}</td>
                        <td>{{ $section->name_bn }}</td>
                        <td>{{ $section->shift?->label() ?? '—' }}</td>
                        <td>{{ $section->version?->label() ?? '—' }}</td>
                        <td>
                            @if(auth()->user()?->hasPermission('edit_sections'))
                                <form action="{{ route('sections.toggle-status', $section->id) }}" method="POST">
                                    @csrf
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input"
                                            id="statusSwitch{{ $section->id }}" onchange="this.form.submit()"
                                            {{ $section->status ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="statusSwitch{{ $section->id }}"><span class="sr-only">{{ __('Active') }}</span></label>
                                    </div>
                                </form>
                            @else
                                <span class="text-muted">-</span>
                            @endif

                        </td>
                        <td class="text-center">
                            <x-row-actions :label="__('Actions for :name', ['name' => $section->name_en])">
                                @if(auth()->user()?->hasPermission('edit_sections'))
                                    <x-row-actions.item href="{{ route('sections.edit', $section->id) }}" icon="fa-pen">{{ __('Edit') }}</x-row-actions.item>
                                @endif
                                @if(auth()->user()?->hasPermission('delete_sections'))
                                    <x-row-actions.item action="{{ route('sections.delete', $section->id) }}" method="DELETE" icon="fa-trash" danger confirm="{{ __('Delete section “:name”?', ['name' => $section->schoolClass?->name_en . ' · ' . $section->name_en]) }}" confirm-action="{{ __('Delete section') }}" confirm-cancel="{{ __('Keep section') }}">{{ __('Delete') }}</x-row-actions.item>
                                @endif
                            </x-row-actions>
                        </td>
                    </tr>
                @endforeach

                @if ($sections->isEmpty())
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">
                            No sections found
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
</div>
