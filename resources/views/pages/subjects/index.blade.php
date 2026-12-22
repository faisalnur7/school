@extends('layouts.master')

@section('contents')
    <div class="container-fluid py-3">
        <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
            <div>
                <div class="ds-crumb"><a href="{{ route('academics.hub') }}">{{ __('Academics') }}</a> / {{ __('Subjects') }}</div>
                <h1 class="ds-page-header__title">{{ __('Subjects') }}</h1>
            </div>
            <div class="ds-stat-chips">
                <span class="ds-stat-chip">{{ __('Total') }} <strong>{{ number_format($subjects->total()) }}</strong></span>
                <a href="{{ route('subjects.classwise', request()->except('view')) }}" class="ds-btn ds-btn--secondary"><i class="fas fa-sitemap" aria-hidden="true"></i>{{ __('Classwise view') }}</a>
                @if(auth()->user()?->hasPermission('create_subjects'))
                    <a href="{{ route('subjects.create') }}" class="ds-btn ds-btn--primary"><i class="fas fa-plus" aria-hidden="true"></i>{{ __('Add subject') }}</a>
                @endif
            </div>
        </header>

        @include('hr._alerts')

        <div class="ds-card">
            @include('pages.subjects.filter')
            @include('pages.subjects.table')
        </div>
    </div>
@endsection

@section('scripts')
    @include('scripts.common.load_academic_information')
@endsection
