@extends('layouts.app')

@section('content')

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0 text-muted">Floors / <span class="text-dark">Create</span></h4>
    <a href="{{ route('floors.index') }}" class="btn btn-label-secondary">
        <i class="bi bi-arrow-left me-1"></i> Back to List
    </a>
</div>

<div class="row">
    <div class="col-lg-6 col-md-8">

        <div class="card mb-4">
            <h5 class="card-header">Create New Floor</h5>
            <div class="card-body">

                <form action="{{ route('floors.store') }}" method="POST">
                    @csrf

                    <div class="mb-3">
                        <label class="form-label" for="name">Name</label>
                        <input type="text"
                               name="name"
                               id="name"
                               value="{{ old('name') }}"
                               class="form-control @error('name') is-invalid @enderror"
                               placeholder="Enter Floor name">

                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-semibold d-block">Select Block</label>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach ($blocks as $block)
                                <div class="form-check custom-option custom-option-basic">
                                    <label class="form-check-label custom-option-content" for="block-{{ $block->id }}">
                                        <input class="form-check-input @error('block_id') is-invalid @enderror"
                                            type="radio"
                                            name="block_id"
                                            id="block-{{ $block->id }}"
                                            value="{{ $block->id }}"
                                            {{ old('block_id') == $block->id ? 'checked' : '' }}>
                                        <span class="custom-option-header">
                                            <span class="fw-semibold">{{ $block->name }}</span>
                                        </span>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                        @error('block_id')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    <button type="submit" class="btn btn-primary">
                        Submit
                    </button>
                    <a href="{{ route('floors.index') }}" class="btn btn-label-secondary">Cancel</a>

                </form>

            </div>
        </div>

    </div>
</div>

@endsection

@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
<link rel="stylesheet" href="{{ asset('css/demo.css') }}">
@endpush