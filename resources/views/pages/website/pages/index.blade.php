@extends('layouts.master')
@section('title', 'Website Pages')
@section('contents')
<div class="col-12">
    <x-page-header title="Website Pages" :subtitle="__('Pages on the public school website.')">
        <a href="{{ route('website.academic-calendar.index') }}" class="btn btn-info btn-sm">Academic Calendar</a>
        <a href="{{ route('website.pages.create') }}" class="btn btn-primary btn-sm">Create Page</a>
    </x-page-header>

    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
            <table class="table table-striped mb-0">
                <thead>
                    <tr>
                        <th>Title</th><th>Slug</th><th>Status</th><th>Published</th><th width="320">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pages as $page)
                    @php
                        $liveUrl = $page->status === 'published'
                            ? \App\Models\WebsitePage::publicUrlFor($page)
                            : '#';
                    @endphp
                    <tr>
                        <td>{{ $page->title }}</td>
                        <td><code>{{ $page->slug }}</code></td>
                        <td><span class="badge {{ $page->status === 'published' ? 'badge-success' : 'badge-secondary' }}">{{ $page->status }}</span></td>
                        <td>{{ optional($page->published_at)->format('d M Y H:i') ?? '-' }}</td>
                        <td class="text-center">
                            <x-row-actions :label="__('Actions for :name', ['name' => $page->title])">
                                <x-row-actions.item href="{{ $liveUrl }}" icon="fa-external-link-alt" target="_blank">{{ __('View live') }}</x-row-actions.item>
                                <x-row-actions.item href="{{ route('website.pages.sections.index', $page) }}" icon="fa-layer-group">{{ __('Sections') }}</x-row-actions.item>
                                <x-row-actions.item href="{{ route('website.pages.edit', $page) }}" icon="fa-pen">{{ __('Edit') }}</x-row-actions.item>
                                <x-row-actions.item action="{{ route('website.pages.destroy', $page) }}" method="DELETE" icon="fa-trash" danger confirm="{{ __('Delete this page?') }}" confirm-action="{{ __('Delete page') }}" confirm-cancel="{{ __('Keep page') }}">{{ __('Delete') }}</x-row-actions.item>
                            </x-row-actions>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="text-center text-muted">No pages yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
            </div>
        </div>
        <div class="card-footer">{{ $pages->links() }}</div>
    </div>
</div>
@endsection
