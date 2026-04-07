@extends('layouts.app')

@section('content')

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0">{{ __('roles.title_edit') }}</h4>
    <a href="{{ route('roles.index') }}" class="btn btn-primary me-sm-3 me-1 data-submit">{{ __('roles.list') }}</a>
</div>

<div class="card">
    <div class="card-body">

        <form action="{{ route('roles.update', $role->id) }}" method="POST">
            @csrf

            <div class="mb-3">
                <label for="name" class="form-label fw-semibold">{{ __('roles.name') }}</label>
                <input type="text" name="name" id="name" class="form-control" value="{{ old('name', $role->name) }}" placeholder="Enter role name">
                @error('name')
                    <p class="text-danger mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">{{ __('roles.permissions') }}</label>
                <div class="d-flex flex-wrap gap-2">
                    @foreach ($permissions as $permission)
                        <div class="form-check">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                name="permission[]"
                                id="permission-{{ $permission->id }}"
                                value="{{ $permission->name }}"
                                {{ $hasPermissions->contains($permission->name) ? 'checked' : '' }}
                            >
                            <label class="form-check-label" for="permission-{{ $permission->id }}">
                                {{ $permission->name }}
                            </label>
                        </div>
                    @endforeach
                </div>
            </div>

            <button type="submit" class="btn btn-primary me-sm-3 me-1 data-submit">{{ __('roles.update') }}</button>

        </form>

    </div>
</div>

@endsection
