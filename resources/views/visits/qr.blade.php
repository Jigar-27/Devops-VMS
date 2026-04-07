@extends('layouts.app')

@section('content')

<div class="card text-center">
    <div class="card-header fw-bold">Visitor QR Code</div>

    <div class="card-body">
        <img src="{{ $qrImage }}" alt="QR Code">

        <p class="mt-3 text-muted">
            Show this QR at the gate
        </p>
    </div>
</div>

@endsection
