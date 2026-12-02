@extends('layouts.master')
@section('title', 'Website Sections')
@section('contents')
<div class="col-12">
    <x-page-header :title="'Sections for: ' . $page->title" :subtitle="__('Content blocks shown on this page, in display order.')">
        <a href="{{ route('website.pages.index') }}" class="btn btn-secondary btn-sm">Back to Pages</a>
        <a href="{{ route('website.pages.sections.create', $page) }}" class="btn btn-primary btn-sm">Add Section</a>
    </x-page-header>

    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
            <table class="table table-striped mb-0">
                <thead><tr><th>Title</th><th>Key</th><th>Sort</th><th width="160">Action</th></tr></thead>
                <tbody>
                @forelse($sections as $section)
                    <tr>
                        <td>{{ $section->title }}</td>
                        <td><code>{{ $section->section_key }}</code></td>
                        <td>{{ $section->sort_order }}</td>
                        <td class="text-center">
                            <x-row-actions>
                                <x-row-actions.item href="{{ route('website.pages.sections.edit', [$page, $section]) }}" icon="fa-pen">{{ __('Edit') }}</x-row-actions.item>
                                <x-row-actions.item action="{{ route('website.pages.sections.destroy', [$page, $section]) }}" method="DELETE" icon="fa-trash" danger confirm="{{ __('Delete this section?') }}" confirm-action="{{ __('Delete section') }}" confirm-cancel="{{ __('Keep section') }}">{{ __('Delete') }}</x-row-actions.item>
                            </x-row-actions>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted">No sections yet.</td></tr>
                @endforelse
                </tbody>
            </table>
            </div>
        </div>
        <div class="card-footer">{{ $sections->links() }}</div>
    </div>
</div>
@endsection
