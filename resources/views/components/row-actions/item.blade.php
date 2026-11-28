{{--
    One entry in <x-row-actions>.
      href="…"                      → a link
      action="…" method="DELETE"    → a form button (CSRF + method spoofing included);
                                      confirm / confirm-text / confirm-action / confirm-cancel /
                                      confirm-tone="primary" (non-destructive OK button)
                                      feed the shared confirm dialog (components/confirm-dialog)
      neither                       → a plain button; pass data-* (e.g. data-toggle="modal") through,
                                      or form="<form id>" to submit a form that lives elsewhere
      danger                        → red, separated from the items above
--}}
@props([
    'href' => null,
    'action' => null,
    'method' => 'POST',
    'icon' => null,
    'danger' => false,
    'confirm' => null,
    'confirmText' => null,
    'confirmAction' => null,
    'confirmCancel' => null,
    'confirmTone' => null,
])

@php
    $classes = 'row-actions__item' . ($danger ? ' row-actions__item--danger' : '');
    $method = strtoupper($method);
@endphp

@if ($action)
    <form method="POST" action="{{ $action }}" class="row-actions__form{{ $danger ? ' row-actions__form--danger' : '' }}"
        @if ($confirm) data-confirm="{{ $confirm }}" @endif
        @if ($confirmText) data-confirm-text="{{ $confirmText }}" @endif
        @if ($confirmAction) data-confirm-action="{{ $confirmAction }}" @endif
        @if ($confirmCancel) data-confirm-cancel="{{ $confirmCancel }}" @endif
        @if ($confirmTone) data-confirm-tone="{{ $confirmTone }}" @endif>
        @csrf
        @if ($method !== 'POST') @method($method) @endif
        <button type="submit" role="menuitem" {{ $attributes->merge(['class' => $classes]) }}>
            @if ($icon)<i class="fas {{ $icon }}" aria-hidden="true"></i>@endif
            <span>{{ $slot }}</span>
        </button>
    </form>
@elseif ($href)
    <a href="{{ $href }}" role="menuitem" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)<i class="fas {{ $icon }}" aria-hidden="true"></i>@endif
        <span>{{ $slot }}</span>
    </a>
@else
    {{-- A form="…" attribute points at a form elsewhere in the row: keep it a submit button. --}}
    <button type="{{ $attributes->has('form') ? 'submit' : 'button' }}" role="menuitem" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)<i class="fas {{ $icon }}" aria-hidden="true"></i>@endif
        <span>{{ $slot }}</span>
    </button>
@endif
