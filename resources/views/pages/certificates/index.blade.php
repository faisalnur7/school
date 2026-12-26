@extends('layouts.master')

@section('contents')
{{-- Compact page: see docs/design/compact-admin-ui.md --}}
<div class="container-fluid py-3">
    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('institute.hub') }}">{{ __('Settings') }}</a> / {{ __('Certificate types') }}</div>
            <h1 class="ds-page-header__title">{{ __('Certificate types') }}</h1>
        </div>
        <div class="ds-stat-chips">
            <span class="ds-stat-chip">{{ __('Total') }} <strong>{{ number_format($certificates->count()) }}</strong></span>
            <span class="ds-stat-chip">{{ __('Active') }} <strong>{{ number_format($certificates->where('is_active', true)->count()) }}</strong></span>
            <a href="{{ route('certificates.create') }}" class="ds-btn ds-btn--primary ds-btn--sm"><i class="fas fa-plus mr-1" aria-hidden="true"></i> {{ __('Add certificate type') }}</a>
        </div>
    </header>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="ds-card">
        <div class="ds-table-wrap">
            <table class="ds-table ds-table--compact">
                <thead>
                    <tr>
                        <th data-stack-title>{{ __('Certificate') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th>{{ __('Updated') }}</th>
                        <th class="ds-actions">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($certificates as $certificate)
                        <tr>
                            <td>
                                <span style="font-weight: var(--fw-semibold)">{{ $certificate->name }}</span>
                                @if($certificate->description)<span class="ds-sub">{{ \Illuminate\Support\Str::limit($certificate->description, 110) }}</span>@endif
                            </td>
                            <td><span class="ds-tag {{ $certificate->is_active ? 'ds-tag--success' : '' }}">{{ $certificate->is_active ? __('Active') : __('Inactive') }}</span></td>
                            <td class="ds-nowrap">{{ $certificate->updated_at?->format('d M Y') ?? '—' }}</td>
                            <td class="ds-actions">
                                <a href="{{ route('certificates.edit', $certificate) }}" class="ds-btn ds-btn--secondary ds-btn--sm"><i class="fas fa-pen mr-1" aria-hidden="true"></i>{{ __('Edit design') }}</a>
                                <x-row-actions :label="__('More actions for :name', ['name' => $certificate->name])">
                                    <x-row-actions.item href="{{ route('students.certificates') }}" icon="fa-user-graduate">{{ __('Issue to students') }}</x-row-actions.item>
                                    @unless(in_array($certificate->slug, \App\Models\Certificate::BUILT_IN_SLUGS, true))
                                        <x-row-actions.item action="{{ route('certificates.destroy', $certificate) }}" method="DELETE" icon="fa-trash" danger confirm="{{ __('Delete this certificate type?') }}" confirm-action="{{ __('Delete certificate type') }}" confirm-cancel="{{ __('Keep certificate type') }}">{{ __('Delete') }}</x-row-actions.item>
                                    @endunless
                                </x-row-actions>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="ds-table__empty">{{ __('No certificate types yet.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
