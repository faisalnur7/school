{{-- Shift and version of a section (create and edit). Students in the section get these. --}}
@foreach(['shift_id' => [__('Shift'), $shifts, __('Not set')], 'version_id' => [__('Version'), $versions, __('Not set')]] as $field => [$fieldLabel, $items, $blank])
    <div class="ds-field">
        <label class="ds-field__label" for="sections-{{ str_replace('_', '-', $field) }}">{{ $fieldLabel }}</label>
        <select id="sections-{{ str_replace('_', '-', $field) }}" name="{{ $field }}" class="ds-input @error($field) is-invalid @enderror">
            <option value="">{{ $blank }}</option>
            @foreach($items as $item)
                <option value="{{ $item->id }}" @selected((string) old($field, $section?->{$field}) === (string) $item->id)>{{ $item->label() }}</option>
            @endforeach
        </select>
        @error($field)<p class="ds-field__error">{{ $message }}</p>@enderror
    </div>
@endforeach
