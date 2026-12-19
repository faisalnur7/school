<div class="ds-table-wrap">
    <table class="ds-table ds-table--compact">
        <thead>
            <tr>
                <th data-stack-title>{{ __('Subject') }}</th>
                <th>{{ __('Type') }}</th>
                <th class="ds-num">{{ __('Total marks') }}</th>
                <th class="ds-num">{{ __('Pass mark') }}</th>
                <th>{{ __('Classes') }}</th>
                <th>{{ __('Tutorial Exam') }}</th>
                <th>{{ __('Status') }}</th>
                <th class="ds-actions">{{ __('Actions') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse($subjects as $subject)
                <tr>
                    <td style="min-width: 200px;">
                        <span style="font-weight: var(--fw-semibold)">{{ $subject->name }}</span>
                        @if($subject->is_parent)
                            <span class="ds-tag ds-tag--warning" title="{{ __('Combined subject (parent)') }}">{{ __('Parent') }}</span>
                        @endif
                        @if($subject->is_paper)
                            <span class="ds-tag ds-tag--info" title="{{ __('Paper of :name', ['name' => $subject->parent?->name]) }}">{{ __('Paper') }}</span>
                        @endif
                        <span class="ds-sub">
                            @if($subject->code)<span class="ds-code">{{ $subject->code }}</span>@endif
                            @if($subject->is_parent)
                                {{ trans_choice(':count paper|:count papers', $subject->papers_count ?? 0) }}
                            @elseif($subject->is_paper && $subject->parent)
                                {{ __('Part of :name', ['name' => $subject->parent->name]) }}
                            @endif
                        </span>
                    </td>
                    <td><span class="ds-tag {{ $subject->type === 'optional' ? 'ds-tag--warning' : '' }}">{{ ucfirst($subject->type) }}</span></td>
                    <td class="ds-num">{{ number_format($subject->total_marks, 2) }}</td>
                    <td class="ds-num">{{ number_format($subject->pass_mark, 2) }}</td>
                    <td style="max-width: 280px;">
                        @forelse($subject->classAssignments->pluck('schoolClass.name_en')->filter()->unique() as $className)
                            <span class="ds-tag">{{ $className }}</span>
                        @empty
                            <span class="ds-muted">{{ __('Not assigned') }}</span>
                        @endforelse
                    </td>
                    <td>@include('pages.subjects._tutorial-exam-toggle', ['subject' => $subject])</td>
                    <td><span class="ds-tag {{ $subject->is_active ? 'ds-tag--success' : '' }}">{{ $subject->is_active ? __('Active') : __('Inactive') }}</span></td>
                    <td class="ds-actions">
                        <x-row-actions :label="__('Actions for :name', ['name' => $subject->name])">
                            @if(auth()->user()?->hasPermission('view_subjects'))
                                <x-row-actions.item :href="route('subjects.show', $subject->id)" icon="fa-eye">{{ __('View') }}</x-row-actions.item>
                            @endif
                            @if(auth()->user()?->hasPermission('edit_subjects'))
                                <x-row-actions.item :href="route('subjects.edit', $subject->id)" icon="fa-pen">{{ __('Edit') }}</x-row-actions.item>
                            @endif
                            @if(auth()->user()?->hasPermission('delete_subjects'))
                                <x-row-actions.item :action="route('subjects.delete', $subject->id)" method="DELETE" icon="fa-trash" danger
                                    :confirm="__('Delete subject “:name”?', ['name' => $subject->name])" :confirm-action="__('Delete subject')" :confirm-cancel="__('Keep subject')">{{ __('Delete') }}</x-row-actions.item>
                            @endif
                        </x-row-actions>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="ds-table__empty">{{ __('No subjects match these filters.') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

@if($subjects->hasPages())
    <div class="ds-pager-row">{{ $subjects->links() }}</div>
@endif
