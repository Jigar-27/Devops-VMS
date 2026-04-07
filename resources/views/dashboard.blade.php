@extends('layouts.app')

@section('content')

{{-- Page title --}}
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0">Dashboard</h4>
</div>

{{-- Cards row --}}
<div class="row">
    <div class="col-lg-4 col-md-6">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title mb-1">Welcome 🎉</h5>
                <p class="text-muted mb-0">
                    You're logged in successfully.
                </p>
            </div>
        </div>
    </div>
</div>

@endsection
