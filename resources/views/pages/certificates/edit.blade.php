@extends('layouts.master')

@section('contents')
{{-- The print view loads this font too. --}}
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Noto+Sans+Bengali:wght@400;700;800&display=swap">
{{-- One form, one Save. Behaviour: resources/js/certificate-editor.js; styles: the "Certificate editor" block in admin.css. --}}
<div class="container-fluid py-3">
    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('institute.hub') }}">{{ __('Settings') }}</a> / <a href="{{ route('certificates.index') }}">{{ __('Certificate types') }}</a></div>
            <h1 class="ds-page-header__title">{{ $certificate->name }}</h1>
        </div>
        <div class="ds-stat-chips">
            <span class="ds-tag {{ $certificate->is_active ? 'ds-tag--success' : '' }}">{{ $certificate->is_active ? __('Active') : __('Inactive') }}</span>
            <span id="unsavedNote" class="ds-tag ds-tag--warning" role="status" hidden>{{ __('Unsaved changes') }}</span>
            <a href="{{ route('certificates.preview-pdf', $certificate) }}" target="_blank" rel="noopener" class="ds-btn ds-btn--secondary" title="{{ __('Shows the saved design with a sample student') }}"><i class="fas fa-file-pdf mr-1" aria-hidden="true"></i>{{ __('Preview PDF') }}</a>
            <button type="submit" form="certificateForm" class="ds-btn ds-btn--primary"><i class="fas fa-save mr-1" aria-hidden="true"></i>{{ __('Save') }}</button>
        </div>
    </header>

    @if(session('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0 pl-3">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form id="certificateForm" class="cert-editor" novalidate method="POST" action="{{ route('certificates.update', $certificate) }}" @if($errors->any()) data-unsaved @endif>
        @csrf
        <div class="ds-card cert-editor__settings">
            <div class="ds-tabs" role="tablist" aria-label="{{ __('Certificate settings') }}">
                @foreach(['wording' => __('Wording'), 'design' => __('Design'), 'details' => __('Details')] as $tab => $label)
                    <button type="button" role="tab" class="ds-tab {{ $loop->first ? 'is-active' : '' }}" data-editor-tab="{{ $tab }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}">{{ $label }}</button>
                @endforeach
            </div>
            <div data-editor-panel="wording">@include('pages.certificates.partials.wording')</div>
            <div data-editor-panel="design" hidden>@include('pages.certificates.partials.design')</div>
            <div data-editor-panel="details" hidden>@include('pages.certificates.partials.details')</div>
        </div>

        <div class="cert-editor__preview">
            @include('pages.certificates.partials.preview')
        </div>
    </form>

    <script type="application/json" id="certificateSamples">@json($samples)</script>
</div>
@endsection

@section('scripts')
@vite('resources/js/certificate-editor.js')
@endsection
