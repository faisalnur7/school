{{-- One-click active switch for a list row. Needs $route, $switchId and $active; $canEdit false shows a plain tag. --}}
@if($canEdit)
    <form action="{{ $route }}" method="POST" class="ds-status-switch">
        @csrf
        <div class="custom-control custom-switch">
            <input type="checkbox" class="custom-control-input" id="{{ $switchId }}" onchange="this.form.submit()" {{ $active ? 'checked' : '' }}>
            <label class="custom-control-label" for="{{ $switchId }}">{{ $active ? __('Active') : __('Inactive') }}</label>
        </div>
    </form>
@else
    <span class="ds-tag {{ $active ? 'ds-tag--success' : '' }}">{{ $active ? __('Active') : __('Inactive') }}</span>
@endif
