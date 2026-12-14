@extends('layouts.master')

@section('contents')
@php
    $tags = ['created' => ['ds-tag--success', __('Created')], 'updated' => ['ds-tag--info', __('Changed')], 'deleted' => ['ds-tag--danger', __('Deleted')]];
    $show = fn ($value) => $value === null || $value === '' ? '—' : (is_array($value) ? json_encode($value) : (string) $value);
@endphp
<div class="container-fluid py-3">
    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('audit-trails.index') }}">{{ __('Audit Trail') }}</a> / {{ __('Details') }}</div>
            <h1 class="ds-page-header__title">{{ $auditTrail->action_name }}</h1>
        </div>
        <div class="ds-stat-chips">
            <span class="ds-stat-chip">{{ __('By') }} <strong>{{ $auditTrail->username }}</strong></span>
            <span class="ds-stat-chip">{{ $auditTrail->action_date?->format('d M Y') }} <strong>{{ \Illuminate\Support\Carbon::parse($auditTrail->action_time)->format('h:i A') }}</strong></span>
            @if($auditTrail->ip_address)<span class="ds-stat-chip">{{ __('IP') }} <strong>{{ $auditTrail->ip_address }}</strong></span>@endif
        </div>
    </header>

    @forelse($changes as $change)
        <div class="ds-card" style="margin-bottom: var(--sp-3);">
            <div class="ds-section">
                <span class="ds-tag {{ $tags[$change->event][0] }}">{{ $tags[$change->event][1] }}</span>
                <strong>{{ $change->module }} {{ $change->record_label ? '“'.$change->record_label.'”' : '' }}</strong>
                <span class="ds-muted">#{{ $change->model_id }}</span>
            </div>
            <div class="ds-table-wrap">
                <table class="ds-table ds-table--compact" data-no-stack>
                    <thead>
                        <tr>
                            <th>{{ __('Field') }}</th>
                            @if($change->event !== 'created')<th>{{ $change->event === 'deleted' ? __('Deleted value') : __('Old value') }}</th>@endif
                            @if($change->event !== 'deleted')<th>{{ $change->event === 'created' ? __('Value') : __('New value') }}</th>@endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach(array_keys(($change->new_values ?? []) + ($change->old_values ?? [])) as $field)
                            <tr>
                                <td class="ds-nowrap">{{ \Illuminate\Support\Str::headline($field) }}</td>
                                @if($change->event !== 'created')<td style="word-break: break-word;">{{ $show($change->old_values[$field] ?? null) }}</td>@endif
                                @if($change->event !== 'deleted')<td style="word-break: break-word;">{{ $show($change->new_values[$field] ?? null) }}</td>@endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @empty
        <div class="ds-card">
            <div class="ds-section">{{ $auditTrail->important_description }}<span class="ds-sub">{{ __('No field values were recorded for this entry.') }}</span></div>
        </div>
    @endforelse

    @if($changes->hasPages())
        <div class="ds-card"><div class="ds-pager-row">{{ $changes->links() }}</div></div>
    @endif
</div>
@endsection
