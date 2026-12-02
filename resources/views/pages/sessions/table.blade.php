<x-page-header :title="__('Academic Sessions')" :subtitle="__('Academic years, and which one is currently active.')">
    @if(auth()->user()?->hasPermission('create_sessions'))
        <a href="{{ route('sessions.create') }}" class="btn btn-primary btn-sm">
            {{ __('+ Add Session') }}
        </a>
    @endif
</x-page-header>

<div class="card">

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>#</th>
                    <th>{{ __('Name (EN)') }}</th>
                    <th>{{ __('Name (BN)') }}</th>
                    <th class="text-center">{{ __('Status') }}</th>
                    <th width="180">{{ __('Action') }}</th>
                </tr>
            </thead>

            <tbody>
                @foreach ($sessions as $session)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $session->name_en }}</td>
                        <td>{{ $session->name_bn }}</td>
                        <td class="text-center">
                            @if(auth()->user()?->hasPermission('edit_sessions'))
                                <form action="{{ route('sessions.toggle-status', $session->id) }}" method="POST">
                                    @csrf
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input"
                                            id="statusSwitch{{ $session->id }}" onchange="this.form.submit()"
                                            {{ $session->status ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="statusSwitch{{ $session->id }}"><span class="sr-only">{{ __('Active') }}</span></label>
                                    </div>
                                </form>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td class="text-center">
                            <x-row-actions :label="__('Actions for :name', ['name' => $session->name_en])">
                                @if(auth()->user()?->hasPermission('edit_sessions'))
                                    <x-row-actions.item href="{{ route('sessions.edit', $session->id) }}" icon="fa-pen">{{ __('Edit') }}</x-row-actions.item>
                                @endif
                                @if(auth()->user()?->hasPermission('delete_sessions'))
                                    <x-row-actions.item action="{{ route('sessions.delete', $session->id) }}" method="DELETE" icon="fa-trash" danger confirm="{{ __('Delete this session?') }}" confirm-action="{{ __('Delete session') }}" confirm-cancel="{{ __('Keep session') }}">{{ __('Delete') }}</x-row-actions.item>
                                @endif
                            </x-row-actions>
                        </td>
                    </tr>
                @endforeach

                @if ($sessions->isEmpty())
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">
                            {{ __('No Session found') }}
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
</div>
