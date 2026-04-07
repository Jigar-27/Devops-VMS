@extends('layouts.app')

@section('content')

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-bold mb-0">{{ __('floors.title_list') }}</h4>
        <a href="{{ route('floors.index') }}" class="btn btn-primary me-sm-3 me-1 data-submit">
            {{ __('floors.list') }}
        </a>
    </div>

    <div class="row">
        <div class="col-lg-6 col-md-8">

            <div class="card">
                <div class="card-body">

                    <h5 class="card-title mb-3">{{ __('floors.edit') }}</h5>

                    <form action="{{ route('floors.update', $floor->id) }}" method="POST">
                        @csrf
                        {{-- your route uses POST, not PUT --}}

                        <!-- Name -->
                        <div class="mb-3">
                            <label class="form-label">{{ __('floors.name') }}</label>
                            <input type="text" name="name" value="{{ old('name', $floor->name) }}" class="form-control"
                                placeholder="Enter permission name">

                            @error('name')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">{{ __('floors.block') }}</label>
                            <div class="d-flex flex-wrap gap-2">
                                @foreach ($blocks as $block)
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="block_id" id="block-{{ $block->id }}"
                                            value="{{ $block->id }}" {{ old('block_id', $floor->block_id) == $block->id ? 'checked' : '' }}>

                                        <label class="form-check-label" for="block-{{ $block->id }}">
                                            {{ $block->name }}
                                            <span class="text-muted">
                                                ({{ $block->buildings->pluck('name')->join(', ') ?? 'No Building' }})
                                            </span>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                            @error('block_id')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Submit -->
                        <button type="submit" class="btn btn-primary me-sm-3 me-1 data-submit">
                            {{ __('floors.update') }}
                        </button>

                    </form>

                </div>
            </div>

        </div>
    </div>

@endsection