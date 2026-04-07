@extends('layouts.app')

@section('content')

<div class="card">
    <div class="card-header fw-bold">Generated Visitor Passes</div>

    <div class="card-body">
        <table class="table">
            <thead>
                <tr>
                    <th>Pass #</th>
                    <th>Visitor</th>
                    <th>Official</th>
                    <th>Visit Date</th>
                    <th>Issued At</th>
                    <th>Pass</th>
                </tr>
            </thead>

            <tbody>
                @foreach($passes as $pass)
                <tr>
                    <td>{{ $pass->pass_number }}</td>
                    <td>{{ $pass->visit->visitor->name ?? '-' }}</td>
                    <td>{{ $pass->visit->official->name ?? '-' }}</td>
                    <td>{{ \Carbon\Carbon::parse($pass->visit->visit_date)->format('d M Y') }}</td>
                    <td>{{ $pass->issued_at }}</td>

                    <td>
                        <a href="{{ route('visits.pass', ['qrtoken' => $pass->visit->qr->qr_token]) }}"
                           class="btn btn-sm btn-primary">
                            View Pass
                        </a>
                    </td>
                </tr>
                @endforeach
            </tbody>

        </table>
    </div>
</div>

@endsection
