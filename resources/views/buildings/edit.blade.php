@extends('layouts.app')

@section('content')

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0">{{ __('buildings.title_edit') }}</h4>
    <a href="{{ route('buildings.index') }}" class="btn btn-primary me-sm-3 me-1 data-submit">
        {{ __('buildings.list') }}
    </a>
</div>

<div class="row">
    <div class="col-lg-6 col-md-8">

        <div class="card">
            <div class="card-body">

                <h5 class="card-title mb-3">{{ __('buildings.title_edit') }}</h5>

                <form action="{{ route('buildings.update', $buildings->id) }}" method="POST">
                    @csrf
                    {{-- your route uses POST, not PUT --}}
                    
                    <!-- Name -->
                    <div class="mb-3">
                        <label class="form-label">{{ __('buildings.name') }}</label>
                        <input type="text"
                               name="name"
                               value="{{ old('name', $buildings->name) }}"
                               class="form-control"
                               placeholder="Enter permission name">

                        @error('name')
                            <div class="text-danger">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Submit -->
                    <button type="submit" class="btn btn-primary me-sm-3 me-1 data-submit">
                        {{ __('buildings.update') }}
                    </button>

                </form>

            </div>
        </div>

    </div>
</div>

@endsection
