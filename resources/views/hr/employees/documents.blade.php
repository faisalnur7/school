@extends('layouts.master')

@section('contents')
@php
    $documentTypes = [
        'nid' => 'National ID',
        'passport' => 'Passport',
        'certificate' => 'Certificate',
        'contract' => 'Contract',
        'photo_id' => 'Photo ID',
        'other' => 'Other',
    ];
@endphp
<div class="container-fluid py-3">
    <x-page-header :title="'Documents: ' . $employee->name" :subtitle="__('Upload and manage files for this employee.')">
        <a href="{{ route('hr.employees.show', $employee->id) }}" class="btn btn-outline-secondary btn-sm border">
            <i class="fas fa-arrow-left mr-1"></i> Back to profile
        </a>
    </x-page-header>

    @include('hr._alerts')

    <div class="card">

        <div class="card-body">
            <form method="POST" action="{{ route('hr.employees.documents.store', $employee->id) }}" enctype="multipart/form-data" class="row align-items-end mb-4">
                @csrf
                <div class="col-md-4 form-group mb-md-0">
                    <label for="document_type" class="small font-weight-bold mb-1">Document type</label>
                    <select name="document_type" id="document_type" class="form-control form-control-sm" required>
                        @foreach($documentTypes as $value => $label)
                            <option value="{{ $value }}" @selected(old('document_type') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-5 form-group mb-md-0">
                    <label for="file" class="small font-weight-bold mb-1">File</label>
                    <input type="file" name="file" id="file" class="form-control-file" accept=".jpg,.jpeg,.png,.pdf,.doc,.docx" required>
                    <small class="form-text text-muted">JPG, PNG, PDF or Word, up to 100 KB.</small>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary btn-sm btn-block">
                        <i class="fas fa-upload mr-1"></i> Upload
                    </button>
                </div>
            </form>

            @if($documents->isEmpty())
                <p class="text-muted text-center py-4 mb-0">No documents uploaded yet.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Type</th>
                                <th>File</th>
                                <th>Size</th>
                                <th>Uploaded</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($documents as $document)
                                <tr>
                                    <td>{{ $documentTypes[$document->document_type] ?? ucfirst($document->document_type) }}</td>
                                    <td><a href="{{ $document->file_url }}" target="_blank" rel="noopener">{{ $document->original_name }}</a></td>
                                    <td>{{ $document->file_size }}</td>
                                    <td>{{ $document->uploaded_at?->format('d M Y') ?? '—' }}</td>
                                    <td class="text-right">
                                        <x-row-actions :label="__('Actions for :name', ['name' => $document->original_name])">
                                            <x-row-actions.item :action="route('hr.documents.destroy', $document)" method="DELETE" icon="fa-trash" danger
                                                :confirm="__('Delete this document?')" :confirm-action="__('Delete document')" :confirm-cancel="__('Keep document')">{{ __('Delete') }}</x-row-actions.item>
                                        </x-row-actions>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
