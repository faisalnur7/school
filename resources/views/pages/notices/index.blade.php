@extends('layouts.master')
@section('title', 'Notices')
@section('contents')
<style>
    @media (max-width: 767.98px) {
        .notices-page .card-header { align-items: flex-start !important; flex-wrap: wrap; gap: .75rem; }
        .notices-page .card-header .btn { width: 100%; }
        .notices-page .table td:last-child { white-space: nowrap; }
    }
</style>
<div class="col-12 notices-page">
    <x-page-header title="Notices" :subtitle="__('Notices published to students, parents and staff.')">
        <a href="{{ route('notice.create') }}" class="btn btn-primary btn-sm">Add Notice</a>
    </x-page-header>

    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
            <table class="table table-striped mb-0">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Status</th>
                        <th>Published</th>
                        <th width="220">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($notices as $notice)
                        <tr>
                            <td>
                                <strong>{{ $notice->title }}</strong>
                                @if($notice->content)
                                    <div class="text-muted small">{{ \Illuminate\Support\Str::limit(strip_tags($notice->content), 120) }}</div>
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $notice->is_published ? 'badge-success' : 'badge-secondary' }}">
                                    {{ $notice->is_published ? 'Published' : 'Draft' }}
                                </span>
                            </td>
                            <td>{{ optional($notice->published_at)->format('d M Y H:i') ?? '-' }}</td>
                            <td class="text-center">
                                <x-row-actions :label="__('Actions for :name', ['name' => $notice->title])">
                                    <x-row-actions.item href="{{ route('notice.edit', $notice) }}" icon="fa-pen">{{ __('Edit') }}</x-row-actions.item>
                                    <x-row-actions.item action="{{ route('notice.destroy', $notice) }}" method="DELETE" icon="fa-trash" danger confirm="{{ __('Delete this notice?') }}" confirm-action="{{ __('Delete notice') }}" confirm-cancel="{{ __('Keep notice') }}">{{ __('Delete') }}</x-row-actions.item>
                                </x-row-actions>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-muted py-4">No notices added yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            </div>
        </div>
        <div class="card-footer">{{ $notices->links() }}</div>
    </div>
</div>
@endsection
