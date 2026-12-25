@php
    $principalPhone = trim((string) $setting->principal_phone) ?: (trim((string) $setting->contact_number_1) ?: trim((string) $setting->contact_number_2));
    $principalName = trim((string) $setting->principal_name);
@endphp
<div class="ds-card">
    <div class="cert-editor__toolbar">
        <span class="ds-muted">{{ __('Preview with a sample student') }}</span>
        <select id="previewZoom" class="ds-input no-select2" aria-label="{{ __('Preview zoom') }}" data-ignore>
            <option value="fit">{{ __('Fit') }}</option>
            <option value="0.75">75%</option>
            <option value="0.9">90%</option>
            <option value="1">100%</option>
        </select>
    </div>
    <div class="cert-editor__stage">
        {{-- Mirrors pages/students/lifecycle/certificate-preview.blade.php. The script applies the settings. --}}
        <div class="cert-paper" id="certificatePaper">
            @include('pages.students.lifecycle.partials.certificate-header', ['setting' => $setting, 'headerLayout' => []])
            @if($setting->logo)<img class="cert-paper__watermark" src="{{ asset($setting->logo) }}" alt="" data-certificate-draggable="watermark">@endif
            <div class="cert-paper__title" data-certificate-draggable="title" tabindex="0"><div>{{ $certificate->name }}</div></div>
            <div class="cert-paper__body" data-certificate-draggable="body" tabindex="0"><div id="certificatePreviewBody"></div></div>
            <div class="cert-paper__bottom" data-certificate-draggable="bottom" tabindex="0">
                <div class="cert-paper__reason">@include('pages.students.lifecycle.partials.reason-for-leaving')</div>
                <div class="cert-paper__principal">
                    <div class="cert-paper__rule"></div>
                    <div class="cert-paper__label">{{ $setting->principal_designation ?: 'Principal' }}</div>
                    <div class="cert-paper__name">{{ $principalName !== '' ? "({$principalName})" : '' }}</div>
                    <div class="cert-paper__school">{{ $setting->principal_school_name ?: $setting->name ?: config('app.name') }}</div>
                    <div class="cert-paper__phone">{{ $principalPhone }}</div>
                </div>
            </div>
        </div>
    </div>
</div>
