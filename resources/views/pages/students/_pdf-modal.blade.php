{{-- PDF export: column picker lives here instead of permanently inside the filter bar. --}}
<div class="modal fade" id="studentsPdfModal" tabindex="-1" role="dialog" aria-labelledby="studentsPdfModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <form class="modal-content ds-card" method="GET" action="{{ route('students.list-pdf') }}" target="_blank" data-students-pdf-form>
            <div class="ds-card__header">
                <div>
                    <h2 class="ds-card__title" id="studentsPdfModalLabel">{{ __('Download PDF list') }}</h2>
                    <span class="ds-sub">{{ __('Uses the current filters. Choose the columns to include.') }}</span>
                </div>
                <button type="button" class="ds-btn ds-btn--ghost ds-btn--icon ds-btn--sm" data-dismiss="modal" aria-label="{{ __('Close') }}"><i class="fas fa-times" aria-hidden="true"></i></button>
            </div>
            <div class="modal-body ds-section">
                @foreach (request()->except(['pdf_columns', 'page']) as $key => $value)
                    @if (is_array($value))
                        @foreach ($value as $item)
                            <input type="hidden" name="{{ $key }}[]" value="{{ $item }}">
                        @endforeach
                    @else
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endif
                @endforeach
                <label class="ds-check-row" for="pdf-columns-toggle-all" style="margin: 0 0 var(--sp-2);">
                    <input type="checkbox" id="pdf-columns-toggle-all" checked>
                    <span>{{ __('Select all') }}</span>
                </label>
                <div class="ds-choice-grid students-pdf-checks">
                    @foreach ($pdfColumnOptions as $columnKey => $columnLabel)
                        <label class="ds-check-row students-pdf-option" for="pdf-column-{{ $columnKey }}">
                            <input class="pdf-column-checkbox" type="checkbox" name="pdf_columns[]"
                                value="{{ $columnKey }}" id="pdf-column-{{ $columnKey }}" checked>
                            <span>{{ $columnLabel }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
            <div class="ds-card__footer ds-modal-footer">
                <button type="button" class="ds-btn ds-btn--secondary" data-dismiss="modal">{{ __('Cancel') }}</button>
                <button type="submit" class="ds-btn ds-btn--primary"><i class="fas fa-file-pdf mr-1" aria-hidden="true"></i>{{ __('Download PDF') }}</button>
            </div>
        </form>
    </div>
</div>
