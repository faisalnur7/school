@extends('layouts.master')
@section('title', 'Academic Calendar')
@section('contents')
<div class="col-12">
    <x-page-header title="Academic Calendar" :subtitle="__('Holidays and key dates published on the website.')">
        <a href="{{ route('website.academic-calendar.create') }}" class="btn btn-primary btn-sm">Add Item</a>
    </x-page-header>

    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
            <table class="table table-striped mb-0">
                <thead><tr><th>Title</th><th>Date Range</th><th>Status</th><th>Sort</th><th width="160">Action</th></tr></thead>
                <tbody>
                @forelse($items as $item)
                    <tr>
                        <td>{{ $item->title }}</td>
                        <td>{{ $item->start_date?->format('d M Y') }} - {{ $item->end_date?->format('d M Y') ?? '-' }}</td>
                        <td><span class="badge {{ $item->is_published ? 'badge-success' : 'badge-secondary' }}">{{ $item->is_published ? 'Published' : 'Draft' }}</span></td>
                        <td>{{ $item->sort_order }}</td>
                        <td class="text-center">
                            <x-row-actions :label="__('Actions for :name', ['name' => $item->title])">
                                <x-row-actions.item href="{{ route('website.academic-calendar.edit', $item) }}" icon="fa-pen">{{ __('Edit') }}</x-row-actions.item>
                                <x-row-actions.item action="{{ route('website.academic-calendar.destroy', $item) }}" method="DELETE" icon="fa-trash" danger confirm="{{ __('Delete this item?') }}" confirm-action="{{ __('Delete item') }}" confirm-cancel="{{ __('Keep item') }}">{{ __('Delete') }}</x-row-actions.item>
                            </x-row-actions>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted">No calendar items yet.</td></tr>
                @endforelse
                </tbody>
            </table>
            </div>
        </div>
        <div class="card-footer">{{ $items->links() }}</div>
    </div>
</div>
@endsection
