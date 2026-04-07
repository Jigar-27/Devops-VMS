@extends('layouts.app')

@section('content')

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0">{{ __('officials.title_edit') }}</h4>
    <a href="{{ route('officials.index') }}" class="btn btn-primary me-sm-3 me-1 data-submit">
        {{ __('officials.list') }}
    </a>
</div>

<div class="row">
    <div class="col-lg-6 col-md-8">

        <div class="card">
            <div class="card-body">

                <h5 class="card-title mb-3">{{ __('officials.edit') }}</h5>

                <form action="{{ route('officials.update', $officials->id) }}" method="POST">
                    @csrf

                    <!-- Name -->
                    <div class="mb-3">
                        <label class="form-label">{{ __('officials.name') }}</label>
                        <input type="text"
                               name="name"
                               value="{{ old('name', $officials->name) }}"
                               class="form-control"
                               placeholder="Enter official name">

                        @error('name')
                            <div class="text-danger">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Email -->
                    <div class="mb-3">
                        <label class="form-label">{{ __('officials.email') }}</label>
                        <input type="email"
                               name="email"
                               value="{{ old('email', $officials->email) }}"
                               class="form-control"
                               placeholder="Enter email">

                        @error('email')
                            <div class="text-danger">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Designation -->
                    <div class="mb-3">
                        <label class="form-label">{{ __('officials.designation') }}</label>
                        <input type="text"
                               name="designation"
                               value="{{ old('designation', $officials->designation) }}"
                               class="form-control"
                               placeholder="Enter designation">

                        @error('designation')
                            <div class="text-danger">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Mobile -->
                    <div class="mb-3">
                        <label class="form-label">{{ __('officials.mobile_no') }}</label>
                        <input type="text"
                               name="mobile_no"
                               value="{{ old('mobile_no', $officials->mobile_no) }}"
                               class="form-control"
                               placeholder="Enter mobile number">

                        @error('mobile_no')
                            <div class="text-danger">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Department -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold">{{ __('officials.department') }}</label>
                        <select name="department_id" class="form-select">
                            @foreach ($departments as $department)
                                <option value="{{ $department->id }}"
                                    {{ old('department_id', $officials->department_id) == $department->id ? 'selected' : '' }}>
                                    {{ $department->name }}
                                </option>
                            @endforeach
                        </select>

                        @error('department_id')
                            <div class="text-danger">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Assistant -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold">{{ __('officials.assign_assistant') }}</label>
                        <select name="assistant_user_id" class="form-select select2">
                            <option value="">None</option>
                            @foreach ($assistants as $assistant)
                                <option value="{{ $assistant->id }}"
                                    {{ old('assistant_user_id', $officials->assistant_user_id) == $assistant->id ? 'selected' : '' }}>
                                    {{ $assistant->name }} ({{ $assistant->email }})
                                </option>
                            @endforeach
                        </select>

                        @error('assistant_user_id')
                            <div class="text-danger">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Submit -->
                    <button type="submit" class="btn btn-primary me-sm-3 me-1 data-submit">
                        {{ __('officials.update') }}
                    </button>

                </form>

            </div>
        </div>

    </div>
</div>

@endsection

@push('scripts')
<script>
    $(document).ready(function () {
        $('.select2').select2({
            theme: "bootstrap-5",
            width: '100%'
        });
    });
</script>
@endpush
