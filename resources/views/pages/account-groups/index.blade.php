@extends('layouts.master')
@section('contents')
<div class="container-fluid">
    <x-page-header title="Account Groups" :subtitle="__('Group ledger accounts so reports roll up under the right headings.')" />

    <div class="row">
        {{-- Create Form --}}
        <div class="col-md-4">
            <div class="card">
                <div class="card-header shadow p-3"><h3 class="card-title text-white">{{ __('Add Account Group') }}</h3></div>
                <form method="POST" action="{{ route('account-groups.store') }}">
                    @csrf
                    <div class="card-body">
                        @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
                        <div class="form-group">
                            <label for="account-groups-index-name">{{ __('Name') }} <span class="text-danger">*</span></label>
                            <input id="account-groups-index-name" type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" required>
                            @error('name')<span class="invalid-feedback">{{ $message }}</span>@enderror
                        </div>
                        <div class="form-group">
                            <label for="account-groups-index-parent-id">{{ __('Parent Group') }} <small class="text-muted">({{ __('optional') }})</small></label>
                            <select id="account-groups-index-parent-id" name="parent_id" class="form-control">
                                <option value="">{{ __('— None (Top Level) —') }}</option>
                                @foreach($parents as $p)
                                    <option value="{{ $p->id }}" {{ old('parent_id') == $p->id ? 'selected' : '' }}>{{ $p->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="card-footer"><button class="btn btn-success">{{ __('Save') }}</button></div>
                </form>
            </div>
        </div>

        {{-- List --}}
        <div class="col-md-8">
            <div class="card">
                <div class="card-header shadow p-3"><h3 class="card-title text-white">{{ __('Account Groups') }}</h3></div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead><tr><th>#</th><th>{{ __('Name') }}</th><th>{{ __('Parent') }}</th><th width="120">{{ __('Actions') }}</th></tr></thead>
                        <tbody>
                            @forelse($groups as $g)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $g->name }}</td>
                                <td>{{ $g->parent?->name ?? '—' }}</td>
                                <td class="text-center">
                                    <x-row-actions :label="__('Actions for :name', ['name' => $g->name])">
                                        <x-row-actions.item icon="fa-pen" data-toggle="modal" data-target="#editGroup{{ $g->id }}">{{ __('Edit') }}</x-row-actions.item>
                                        <x-row-actions.item action="{{ route('account-groups.destroy', $g->id) }}" method="DELETE" icon="fa-trash" danger confirm="{{ __('Delete this record?') }}" confirm-action="{{ __('Delete') }}" confirm-cancel="{{ __('Keep it') }}">{{ __('Delete') }}</x-row-actions.item>
                                    </x-row-actions>
                                </td>
                            </tr>
                            {{-- Edit Modal --}}
                            <div class="modal fade" id="editGroup{{ $g->id }}">
                                <div class="modal-dialog"><div class="modal-content ds-card">
                                    <div class="ds-card__header"><h2 class="ds-card__title">{{ __('Edit Group') }}</h2><button type="button" class="ds-btn ds-btn--ghost ds-btn--icon ds-btn--sm" data-dismiss="modal" aria-label="{{ __('Close') }}"><i class="fas fa-times" aria-hidden="true"></i></button></div>
                                    <form method="POST" action="{{ route('account-groups.update', $g->id) }}">
                                        @csrf @method('PUT')
                                        <div class="modal-body ds-section">
                                            <div class="ds-field">
                                                <label class="ds-field__label">{{ __('Name') }}</label>
                                                <input type="text" name="name" class="ds-input" value="{{ $g->name }}" required>
                                            </div>
                                            <div class="ds-field">
                                                <label class="ds-field__label">{{ __('Parent') }}</label>
                                                <select name="parent_id" class="ds-input">
                                                    <option value="">{{ __('— None —') }}</option>
                                                    @foreach($parents as $p)
                                                        <option value="{{ $p->id }}" {{ $g->parent_id == $p->id ? 'selected' : '' }}>{{ $p->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                        <div class="ds-card__footer ds-modal-footer">
                                            <button type="button" class="ds-btn ds-btn--secondary" data-dismiss="modal">{{ __('Cancel') }}</button>
                                            <button type="submit" class="ds-btn ds-btn--primary">{{ __('Update') }}</button>
                                        </div>
                                    </form>
                                </div></div>
                            </div>
                            @empty
                            <tr><td colspan="4" class="text-center text-muted py-4">{{ __('No groups yet') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                    </div>
                </div>
                <div class="card-footer">{{ $groups->links() }}</div>
            </div>
        </div>
    </div>
</div>
@endsection
