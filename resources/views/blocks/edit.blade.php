@extends('layouts.app')

@section('content')

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0">{{ __('blocks.title_edit') }}</h4>
    <a href="{{ route('blocks.index') }}" class="btn btn-primary me-sm-3 me-1">
        {{ __('blocks.list') }}
    </a>
</div>

<div class="row">
    <div class="col-lg-6 col-md-8">

        <div class="card">
            <div class="card-body">

                <h5 class="card-title mb-3">{{ __('blocks.title_edit') }}</h5>

                <form action="{{ route('blocks.update', $block->id) }}" method="POST">
                    @csrf

                    <!-- Block Name -->
                    <div class="mb-3">
                        <label class="form-label">{{ __('blocks.name') }}</label>
                        <input type="text"
                               name="name"
                               value="{{ old('name', $block->name) }}"
                               class="form-control"
                               placeholder="Enter block name">
                        @error('name')
                            <div class="text-danger">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Buildings -->
                    <div class="mb-3">
                        <label class="form-label">{{ __('blocks.building') }}</label>
                        <select name="building_id[]" class="form-select select2" multiple="multiple" id="building-select">
                            @foreach($buildings as $building)
                                <option value="{{ $building->id }}"
                                    {{ in_array($building->id, old('building_id', $block->buildings->pluck('id')->toArray())) ? 'selected' : '' }}>
                                    {{ $building->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('building_id')
                            <div class="text-danger">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Submit -->
                    <button type="submit" class="btn btn-primary">
                        {{ __('blocks.update') }}
                    </button>
                </form>

            </div>
        </div>

    </div>
</div>

@endsection

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" />
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function() {
    $('#building-select').select2({
        theme: "bootstrap-5",
        width: '100%',
        placeholder: "Select Buildings",
        closeOnSelect: false
    });
});
</script>
@endpush