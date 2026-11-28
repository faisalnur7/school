{{--
    Row actions menu: a three-dots button that opens a small labelled menu.

        <x-row-actions :label="__('Actions for :name', ['name' => $student->full_name_en])">
            <x-row-actions.item :href="route('students.show', $student)" icon="fa-eye">{{ __('View') }}</x-row-actions.item>
            <x-row-actions.item :href="route('students.edit', $student)" icon="fa-pen">{{ __('Edit') }}</x-row-actions.item>
            <x-row-actions.item :action="route('students.delete', $student)" method="DELETE" icon="fa-trash" danger
                :confirm="__('Delete student?')">{{ __('Delete') }}</x-row-actions.item>
        </x-row-actions>

    Styles and behaviour live in <x-row-actions-assets /> (loaded once by layouts.master).
    An empty menu (no items the user is allowed to use) renders nothing.
--}}
@props(['label' => null])

@if (trim($slot) !== '')
    <div {{ $attributes->merge(['class' => 'row-actions']) }} data-row-actions>
        <button type="button" class="row-actions__toggle" data-row-actions-toggle
            aria-haspopup="menu" aria-expanded="false"
            aria-label="{{ $label ?? __('Actions') }}" title="{{ __('Actions') }}">
            <i class="fas fa-ellipsis-v" aria-hidden="true"></i>
        </button>
        <div class="row-actions__menu" role="menu" hidden>
            {{ $slot }}
        </div>
    </div>
@endif
