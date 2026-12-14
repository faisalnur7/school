@extends('layouts.master')

@section('contents')
{{-- Form page in the compact style: see docs/design/compact-admin-ui.md --}}
<div class="container-fluid py-3">
    <form method="POST" action="{{ route('ai-settings.update') }}">
        @csrf
        @method('PUT')

        <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
            <div>
                <div class="ds-crumb"><a href="{{ route('institute.hub') }}">{{ __('Settings') }}</a> / {{ __('AI Model Settings') }}</div>
                <h1 class="ds-page-header__title">{{ __('AI Model Settings') }}</h1>
            </div>
            <div class="ds-page-header__actions">
                <button class="ds-btn ds-btn--primary" type="submit"><i class="fas fa-check" aria-hidden="true"></i>{{ __('Save changes') }}</button>
            </div>
        </header>

        @if (session('success'))
            <div class="alert alert-success" role="status">{{ session('success') }}</div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger" role="alert">
                <strong>{{ __('Please check the form.') }}</strong>
                <ul class="mb-0 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        @unless($hasKey)
            <div class="alert alert-warning" role="alert">{{ __('No Gemini API key is set in .env (GEMINI_API_KEY), so reading documents is turned off. The models chosen here are used once a key is added.') }}</div>
        @endunless

        <div class="ds-card">
            <div class="ds-section">
                <h2 class="ds-section__title">{{ __('Models for reading birth certificates') }}</h2>
                <p class="ds-muted mt-0" style="font-size: 13px;">
                    {{ __('Tick the models to use and drag them into order. The first one reads each document; if it refuses, because its daily limit is used up or it is busy, the next one tries. After them, the .env model (:model) is tried last.', ['model' => $fallbackLabel]) }}
                </p>
                <div class="ds-table-wrap">
                    <table class="ds-table ds-table--compact ds-sortable" id="scanModels">
                        <thead>
                            <tr>
                                <th><span class="sr-only">{{ __('Drag') }}</span></th>
                                <th>{{ __('Use') }}</th>
                                <th>{{ __('Order') }}</th>
                                <th data-stack-title>{{ __('Model') }}</th>
                                <th>{{ __('Free reads a day') }}</th>
                                <th>{{ __('Notes') }}</th>
                                <th class="ds-actions">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($rows as $row)
                                <tr data-model-row>
                                    <td><span class="ds-drag-handle" data-drag-handle title="{{ __('Drag to change the order') }}" aria-hidden="true"><i class="fas fa-grip-vertical"></i></span></td>
                                    <td>
                                        <input type="checkbox" name="scan_models[]" value="{{ $row['id'] }}" id="model-{{ $row['id'] }}" style="width: 18px; height: 18px; accent-color: var(--c-primary);"
                                               @checked(in_array($row['id'], old('scan_models', $rows->where('chosen', true)->pluck('id')->all()), true))
                                               aria-label="{{ __('Use :model', ['model' => $row['label']]) }}">
                                    </td>
                                    <td><span class="ds-rank" data-order></span></td>
                                    <td>
                                        <label for="model-{{ $row['id'] }}" class="mb-0">{{ $row['label'] }}</label>
                                        @if($row['id'] === $fallbackModel)<span class="ds-tag">{{ __('.env model') }}</span>@endif
                                        <span class="ds-sub"><span class="ds-code">{{ $row['id'] }}</span></span>
                                    </td>
                                    <td>{{ __('about :count', ['count' => number_format($row['daily'])]) }}</td>
                                    <td>{{ __($row['note']) }}</td>
                                    <td class="ds-actions">
                                        <button type="button" class="ds-btn ds-btn--secondary ds-btn--sm ds-btn--icon" data-move="up" aria-label="{{ __('Move :model up', ['model' => $row['label']]) }}"><i class="fas fa-arrow-up" aria-hidden="true"></i></button>
                                        <button type="button" class="ds-btn ds-btn--secondary ds-btn--sm ds-btn--icon" data-move="down" aria-label="{{ __('Move :model down', ['model' => $row['label']]) }}"><i class="fas fa-arrow-down" aria-hidden="true"></i></button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="ds-muted mb-0 mt-2" style="font-size: 13px;">
                    {{ __('Free limits are set by Google per project, can change at any time, and reset at midnight Pacific time. Google may keep and review what is sent on the free tier.') }}
                </p>
            </div>
        </div>
    </form>
</div>
@endsection

@section('scripts')
<script>
    (function () {
        const table = document.getElementById('scanModels');
        if (!table) return;
        const body = table.tBodies[0];

        // Ticked models are numbered 1, 2, 3… in the order they are shown, which is the order they are saved and tried.
        function renumber() {
            let order = 0;
            body.querySelectorAll('[data-model-row]').forEach(function (row) {
                const ticked = row.querySelector('input[type=checkbox]').checked;
                row.querySelector('[data-order]').textContent = ticked ? ++order : '–';
                row.style.opacity = ticked ? '' : '0.6';
            });
        }

        table.addEventListener('click', function (event) {
            const button = event.target.closest('[data-move]');
            if (!button) return;
            const row = button.closest('[data-model-row]');
            if (button.dataset.move === 'up' && row.previousElementSibling) {
                body.insertBefore(row, row.previousElementSibling);
            } else if (button.dataset.move === 'down' && row.nextElementSibling) {
                body.insertBefore(row.nextElementSibling, row);
            }
            renumber();
            button.focus();
        });
        table.addEventListener('change', renumber);

        // Dragging by the handle, with mouse or touch: the row moves past each row whose middle the pointer crosses.
        // Moves are followed on the whole document, because moving the row can end the browser's pointer capture.
        let dragged = null;
        function onMove(event) {
            const rows = Array.from(body.querySelectorAll('[data-model-row]')).filter(function (row) { return row !== dragged; });
            const before = rows.find(function (row) {
                const box = row.getBoundingClientRect();
                return event.clientY < box.top + box.height / 2;
            });
            if (before) {
                if (dragged.nextElementSibling !== before) body.insertBefore(dragged, before);
            } else if (body.lastElementChild !== dragged) {
                body.appendChild(dragged);
            }
            renumber();
        }
        function endDrag() {
            document.removeEventListener('pointermove', onMove);
            document.removeEventListener('pointerup', endDrag);
            document.removeEventListener('pointercancel', endDrag);
            dragged.classList.remove('is-dragging');
            table.classList.remove('is-sorting');
            dragged = null;
            renumber();
        }
        body.addEventListener('pointerdown', function (event) {
            const handle = event.target.closest('[data-drag-handle]');
            if (!handle || dragged || event.button > 0) return;
            event.preventDefault();
            dragged = handle.closest('[data-model-row]');
            dragged.classList.add('is-dragging');
            table.classList.add('is-sorting');
            document.addEventListener('pointermove', onMove);
            document.addEventListener('pointerup', endDrag);
            document.addEventListener('pointercancel', endDrag);
        });
        renumber();
    })();
</script>
@endsection
