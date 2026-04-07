@extends('layouts.app')

@section('content')
<div class="card">
    <div class="card-header fw-bold">Visitor Passes</div>

    <div class="card-body">
        <table class="table">
            <thead>
                <tr>
                    <th>Visitor</th>
                    <th>Official</th>
                    <th>Purpose</th>
                    <th>Visit Date</th>
                    <th>Status</th>
                    <th>Visitor Pass</th>
                </tr>
            </thead>
            <tbody>
                @foreach($visits as $visit)
                    <tr>
                        {{-- Fetch names using relationships --}}
                        <td>{{ $visit->visitor->name ?? '-' }}</td>
                        <td>{{ $visit->official->name ?? '-' }}</td>
                        <td>{{ $visit->purpose }}</td>
                        <td>{{ \Carbon\Carbon::parse($visit->visit_date)->format('d M Y') }}</td>
                        <td>{{ ucfirst($visit->status) }}</td>
                        <td>
                            @if($visit->qr && $visit->qr->qr_token)
                                <a href="{{ route('visits.pass', ['qrtoken' => $visit->qr_token]) }}"
                                class="btn btn-sm btn-primary">
                                    View Pass
                                </a>
                            @else
                                <span class="text-danger">No QR</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
