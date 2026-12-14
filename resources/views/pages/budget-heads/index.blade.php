@extends('layouts.master')
@section('contents')
<div class="container-fluid">
    <x-page-header title="Budget Heads" :subtitle="__('Spending categories that budgets are allocated to.')" />

    <div class="row">
        <div class="col-md-4">
            <div class="card">
                <div class="card-header shadow p-3"><h3 class="card-title">Add Budget Head</h3></div>
                <form method="POST" action="{{ route('budget-heads.store') }}">
                    @csrf
                    <div class="card-body">
                        @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
                        <div class="form-group">
                            <label for="budget-heads-index-name">Name <span class="text-danger">*</span></label>
                            <input id="budget-heads-index-name" type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" required>
                            @error('name')<span class="invalid-feedback">{{ $message }}</span>@enderror
                        </div>
                        <div class="form-group">
                            <label for="budget-heads-index-parent-id">Parent Head <small class="text-muted">(optional)</small></label>
                            <select id="budget-heads-index-parent-id" name="parent_id" class="form-control">
                                <option value="">— Top Level —</option>
                                @foreach($parents as $p)
                                    <option value="{{ $p->id }}" {{ old('parent_id') == $p->id ? 'selected' : '' }}>{{ $p->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="budget-heads-index-description">Description</label>
                            <textarea id="budget-heads-index-description" name="description" class="form-control" rows="2">{{ old('description') }}</textarea>
                        </div>
                    </div>
                    <div class="card-footer"><button class="btn btn-success">Save</button></div>
                </form>
            </div>
        </div>
        <div class="col-md-8">
            <div class="card">
                <div class="card-header shadow p-3"><h3 class="card-title">Budget Heads</h3></div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead><tr><th>#</th><th>Name</th><th>Parent</th><th>Description</th><th width="120">Actions</th></tr></thead>
                        <tbody>
                            @forelse($heads as $h)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td class="fw-bold">{{ $h->name }}</td>
                                <td>{{ $h->parent?->name ?? '—' }}</td>
                                <td style="font-size:12px">{{ $h->description ?? '—' }}</td>
                                <td class="text-center">
                                    <x-row-actions :label="__('Actions for :name', ['name' => $h->name])">
                                        <x-row-actions.item icon="fa-pen" data-toggle="modal" data-target="#editHead{{ $h->id }}">{{ __('Edit') }}</x-row-actions.item>
                                        <x-row-actions.item action="{{ route('budget-heads.destroy', $h->id) }}" method="DELETE" icon="fa-trash" danger confirm="{{ __('Delete this record?') }}" confirm-action="{{ __('Delete') }}" confirm-cancel="{{ __('Keep it') }}">{{ __('Delete') }}</x-row-actions.item>
                                    </x-row-actions>
                                </td>
                            </tr>
                            <div class="modal fade" id="editHead{{ $h->id }}">
                                <div class="modal-dialog"><div class="modal-content ds-card">
                                    <div class="ds-card__header"><h2 class="ds-card__title">Edit Budget Head</h2><button type="button" class="ds-btn ds-btn--ghost ds-btn--icon ds-btn--sm" data-dismiss="modal" aria-label="{{ __('Close') }}"><i class="fas fa-times" aria-hidden="true"></i></button></div>
                                    <form method="POST" action="{{ route('budget-heads.update', $h->id) }}">
                                        @csrf @method('PUT')
                                        <div class="modal-body ds-section">
                                            <div class="ds-field"><label class="ds-field__label">Name</label><input type="text" name="name" class="ds-input" value="{{ $h->name }}" required></div>
                                            <div class="ds-field">
                                                <label class="ds-field__label">Parent</label>
                                                <select name="parent_id" class="ds-input">
                                                    <option value="">— None —</option>
                                                    @foreach($parents as $p)
                                                        <option value="{{ $p->id }}" {{ $h->parent_id == $p->id ? 'selected' : '' }}>{{ $p->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="ds-field"><label class="ds-field__label">Description</label><textarea name="description" class="ds-input" rows="2">{{ $h->description }}</textarea></div>
                                        </div>
                                        <div class="ds-card__footer ds-modal-footer">
                                            <button type="button" class="ds-btn ds-btn--secondary" data-dismiss="modal">Cancel</button>
                                            <button type="submit" class="ds-btn ds-btn--primary">Update</button>
                                        </div>
                                    </form>
                                </div></div>
                            </div>
                            @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">No budget heads yet</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                    </div>
                </div>
                <div class="card-footer">{{ $heads->links() }}</div>
            </div>
        </div>
    </div>
</div>
@endsection
