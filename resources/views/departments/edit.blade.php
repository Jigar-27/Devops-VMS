@extends('layouts.app')

@section('content')

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0">{{ __('departments.title_edit') }}</h4>
    <a href="{{ route('departments.index') }}" class="btn btn-primary me-sm-3 me-1 data-submit">
        {{ __('departments.list') }}
    </a>
</div>

<div class="row">
    <div class="col-lg-6 col-md-8">

        <div class="card">
            <div class="card-body">

                <h5 class="card-title mb-3">{{ __('departments.edit') }}</h5>

                <form action="{{ route('departments.update', $departments->id) }}" method="POST">
                    @csrf
                    {{-- your route uses POST, not PUT --}}
                    
                    <!-- Name -->
                    <div class="mb-3">
                        <label class="form-label">{{ __('departments.name') }}</label>
                        <input type="text"
                               name="name"
                               value="{{ old('name', $departments->name) }}"
                               class="form-control"
                               placeholder="Enter permission name">

                        @error('name')
                            <div class="text-danger">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">{{ __('departments.floor') }}</label>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach ($floors as $floor)
                                <div class="form-check">
                                    <input class="form-check-input"
                                        type="checkbox"
                                        name="floor_id[]"
                                        id="floor-{{ $floor->id }}"
                                        value="{{ $floor->id }}"
                                        {{ in_array($floor->id, old('floor_id', $departments->floors->pluck('id')->toArray())) ? 'checked' : '' }}>

                                    <label class="form-check-label" for="floor-{{ $floor->id }}">
                                        {{ $floor->name }}
                                        
                                        {{-- START UPDATE: Block and Building Name --}}
                                        <span class="text-muted small">
                                            ({{ $floor->block->name ?? 'No Block' }} - 
                                            {{ $floor->block->buildings->pluck('name')->join(', ') ?? 'No Building' }})
                                        </span>
                                        {{-- END UPDATE --}}
                                        
                                    </label>
                                </div>
                            @endforeach
                        </div>
                        @error('floor_id')
                            <div class="text-danger">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Submit -->
                    <button type="submit" class="btn btn-primary me-sm-3 me-1 data-submit">
                        {{ __('departments.update') }}
                    </button>

                </form>

            </div>
        </div>

    </div>
</div>

@endsection
