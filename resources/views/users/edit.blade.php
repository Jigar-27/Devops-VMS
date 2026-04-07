@extends('layouts.app')

@section('content')

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0">{{ __('users.edit') }}</h4>
    <a href="{{ route('users.index') }}" class="btn btn-primary me-sm-3 me-1 data-submit">{{ __('users.list') }}</a>
</div>

<div class="card">
    <div class="card-body">

        <form action="{{ route('users.update', $user->id) }}" method="POST">
            @csrf

            <div class="mb-3">
                <label class="form-label">{{ __('users.name') }}</label>
                <input type="text" name="name" value="{{ old('name', $user->name) }}" class="form-control" placeholder="Enter Name">
                @error('name') <div class="text-danger">{{ $message }}</div> @enderror
            </div>

            <div class="mb-3">
                <label class="form-label">{{ __('users.email') }}</label>
                <input type="email" name="email" value="{{ old('email', $user->email) }}" class="form-control" placeholder="Enter Email">
                @error('email') <div class="text-danger">{{ $message }}</div> @enderror
            </div>

            <div class="mb-3">
                <label class="form-label">{{ __('users.password') }} <small class="text-muted">(leave blank to keep current)</small></label>
                <input type="password" name="password" class="form-control" placeholder="Enter New Password">
                @error('password') <div class="text-danger">{{ $message }}</div> @enderror
            </div>

            <div class="mb-3">
                <label class="form-label">{{ __('users.role') }}</label>
                <select name="role_id" class="form-select">
                    <option value="">Select Role</option>
                    @foreach($roles as $role)
                        <option value="{{ $role->id }}" {{ ($userRole == $role->id) ? 'selected' : '' }}>
                            {{ $role->name }}
                        </option>
                    @endforeach
                </select>
                @error('role_id') <div class="text-danger">{{ $message }}</div> @enderror
            </div>

            <button type="submit" class="btn btn-primary me-sm-3 me-1 data-submit">{{ __('users.update') }}</button>
        </form>

    </div>
</div>

@endsection
