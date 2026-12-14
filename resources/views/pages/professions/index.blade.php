@extends('layouts.master')
@section('contents')
<div class="container-fluid">
    <x-page-header title="Professions" :subtitle="__('Professions recorded for parents and guardians.')" />

    <div class="row">

        {{-- Create Form --}}
        <div class="col-md-4">
            <div class="card">
                <div class="card-header shadow p-3"><h3 class="card-title">Add Profession</h3></div>
                <form method="POST" action="{{ route('professions.store') }}">
                    @csrf
                    <div class="card-body">
                        @if(session('success'))
                            <div class="alert alert-success">{{ session('success') }}</div>
                        @endif
                        @if($errors->any())
                            <div class="alert alert-danger">{{ $errors->first() }}</div>
                        @endif
                        <div class="form-group">
                            <label for="professions-index-name">Name <span class="text-danger">*</span></label>
                            <input id="professions-index-name" type="text" name="name" class="form-control @error('name') is-invalid @enderror"
                                   value="{{ old('name') }}" placeholder="e.g. Doctor" required>
                            @error('name')<span class="invalid-feedback">{{ $message }}</span>@enderror
                        </div>
                        <div class="form-group">
                            <label for="professions-index-bn-name">Bangla Name <span class="text-danger">*</span></label>
                            <input id="professions-index-bn-name" type="text" name="bn_name" class="form-control @error('bn_name') is-invalid @enderror"
                                   value="{{ old('bn_name') }}" placeholder="e.g. ডাক্তার" required>
                            @error('bn_name')<span class="invalid-feedback">{{ $message }}</span>@enderror
                        </div>
                    </div>
                    <div class="card-footer">
                        <button class="btn btn-success">Save</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- List --}}
        <div class="col-md-8">
            <div class="card">
                <div class="card-header shadow p-3"><h3 class="card-title">Professions</h3></div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Name</th>
                                <th>Bangla Name</th>
                                <th width="120">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($professions as $profession)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $profession->name }}</td>
                                <td>{{ $profession->bn_name }}</td>
                                <td class="text-center">
                                    <x-row-actions :label="__('Actions for :name', ['name' => $profession->name])">
                                        <x-row-actions.item icon="fa-pen" data-toggle="modal" data-target="#editProfession{{ $profession->id }}">{{ __('Edit') }}</x-row-actions.item>
                                        <x-row-actions.item action="{{ route('professions.destroy', $profession) }}" method="DELETE" icon="fa-trash" danger confirm="{{ __('Delete this profession?') }}" confirm-action="{{ __('Delete profession') }}" confirm-cancel="{{ __('Keep profession') }}">{{ __('Delete') }}</x-row-actions.item>
                                    </x-row-actions>
                                </td>
                            </tr>

                            {{-- Edit Modal --}}
                            <div class="modal fade" id="editProfession{{ $profession->id }}" tabindex="-1">
                                <div class="modal-dialog">
                                    <div class="modal-content ds-card">
                                        <div class="ds-card__header">
                                            <h2 class="ds-card__title">Edit Profession</h2>
                                            <button type="button" class="ds-btn ds-btn--ghost ds-btn--icon ds-btn--sm" data-dismiss="modal" aria-label="{{ __('Close') }}"><i class="fas fa-times" aria-hidden="true"></i></button>
                                        </div>
                                        <form method="POST" action="{{ route('professions.update', $profession) }}">
                                            @csrf @method('PUT')
                                            <div class="modal-body ds-section">
                                                <div class="ds-field">
                                                    <label class="ds-field__label">Name <b>*</b></label>
                                                    <input type="text" name="name" class="ds-input"
                                                           value="{{ $profession->name }}" required>
                                                </div>
                                                <div class="ds-field">
                                                    <label class="ds-field__label">Bangla Name <b>*</b></label>
                                                    <input type="text" name="bn_name" class="ds-input"
                                                           value="{{ $profession->bn_name }}" required>
                                                </div>
                                            </div>
                                            <div class="ds-card__footer ds-modal-footer">
                                                <button type="button" class="ds-btn ds-btn--secondary" data-dismiss="modal">Cancel</button>
                                                <button type="submit" class="ds-btn ds-btn--primary">Update</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">No professions yet</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                    </div>
                </div>
                <div class="card-footer">{{ $professions->links() }}</div>
            </div>
        </div>

    </div>
</div>
@endsection
