@extends('layouts.master')
@section('title', 'Events')
@section('contents')
<style>
    @media (max-width: 767.98px) {
        .events-page .card-header { align-items: flex-start !important; flex-wrap: wrap; gap: .75rem; }
        .events-page .card-header .btn { width: 100%; }
        .events-page .table td:last-child { white-space: nowrap; }
    }
</style>
<div class="col-12 events-page">
    <x-page-header title="Events" :subtitle="__('School events shown on the calendar and the website.')">
        <a href="{{ route('events.create') }}" class="btn btn-primary btn-sm">Add Event</a>
    </x-page-header>

    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
            <table class="table table-striped mb-0">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Date</th>
                        <th>Location</th>
                        <th>Status</th>
                        <th width="220">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($events as $event)
                        <tr>
                            <td>
                                <strong>{{ $event->title }}</strong>
                                @if($event->description)
                                    <div class="text-muted small">{{ \Illuminate\Support\Str::limit(strip_tags($event->description), 120) }}</div>
                                @endif
                            </td>
                            <td>{{ optional($event->event_date)->format('d M Y H:i') ?? '-' }}</td>
                            <td>{{ $event->location ?? '-' }}</td>
                            <td>
                                <span class="badge {{ $event->is_published ? 'badge-success' : 'badge-secondary' }}">
                                    {{ $event->is_published ? 'Published' : 'Draft' }}
                                </span>
                            </td>
                            <td class="text-center">
                                <x-row-actions :label="__('Actions for :name', ['name' => $event->title])">
                                    <x-row-actions.item href="{{ route('website.event.show', $event) }}" icon="fa-eye" target="_blank">{{ __('View') }}</x-row-actions.item>
                                    <x-row-actions.item href="{{ route('events.edit', $event) }}" icon="fa-pen">{{ __('Edit') }}</x-row-actions.item>
                                    <x-row-actions.item action="{{ route('events.destroy', $event) }}" method="DELETE" icon="fa-trash" danger confirm="{{ __('Delete this event?') }}" confirm-action="{{ __('Delete event') }}" confirm-cancel="{{ __('Keep event') }}">{{ __('Delete') }}</x-row-actions.item>
                                </x-row-actions>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">No events added yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            </div>
        </div>
        <div class="card-footer">{{ $events->links() }}</div>
    </div>
</div>
@endsection
