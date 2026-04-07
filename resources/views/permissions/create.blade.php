@extends('layouts.app')

@section('content')

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0">Permissions / Create</h4>
    <a href="{{ route('permissions.index') }}" class="btn btn-dark">
        List
    </a>
</div>

<div class="row">
    <div class="col-lg-6 col-md-8">

        <div class="card">
            <div class="card-body">

                <h5 class="card-title mb-3">Create New Permission</h5>

                <form action="{{ route('permissions.store') }}" method="POST">
                    @csrf

                    <!-- Name -->
                    <div class="mb-3">
                        <label class="form-label">Name</label>
                        <input type="text"
                               name="name"
                               value="{{ old('name') }}"
                               class="form-control"
                               placeholder="Enter permission name">

                        @error('name')
                            <div class="text-danger">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Submit -->
                    <button type="submit" class="btn btn-dark">
                        Submit
                    </button>

                </form>

            </div>
        </div>

    </div>
</div>

@endsection
