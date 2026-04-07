@extends('layouts.app')

@section('content')
<div class="container text-center">

    <h3>Visitor QR Code</h3>

    <p><strong>Visit ID:</strong> {{ $visit->id }}</p>

    <img
        src="data:image/png;base64,{{ $qrBase64 }}"
        alt="QR Code"
        style="width:300px;height:300px;"
    >

    <p class="mt-3 text-muted">
        Show this QR at the gate
    </p>

</div>
@endsection
