@extends('layouts.app')

@section('content')

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0">{{ __('documents.title_edit') }}</h4>
    <a href="{{ route('documents.index') }}" class="btn btn-primary me-sm-3 me-1 data-submit">
        {{ __('documents.list') }}
    </a>
</div>

<div class="row">
    <div class="col-lg-6 col-md-8">

        <div class="card">
            <div class="card-body">

                <h5 class="card-title mb-3">{{ __('documents.title_edit') }}</h5>

                <form action="{{ route('documents.update', $documents->id) }}" method="POST">
                    @csrf
                    {{-- your route uses POST, not PUT --}}
                    
                    <!-- Name -->
                    <div class="mb-3">
                        <label class="form-label">{{ __('documents.document_type') }}</label>
                        <input type="text"
                               name="document_type"
                               value="{{ old('document_type', $documents->document_type) }}"
                               class="form-control"
                               placeholder="Enter permission document_type">

                        @error('document_type')
                            <div class="text-danger">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Submit -->
                    <button type="submit" class="btn btn-primary me-sm-3 me-1 data-submit">
                        {{ __('documents.update') }}
                    </button>

                </form>

            </div>
        </div>

    </div>
</div>

@endsection
