@extends('layouts.app')

@section('content')

    <div id="print-pass">
        <div class="card border-success">
            <div class="card-body" style="border:1px solid #000; padding:10px">

                <table style="width:100%;">
                    <tr>
                        <td style="width:60%">
                            <h5 style="margin:0;font-weight:bold">Let us work for Golden Gujarat</h5>
                            <h4 style="margin:0;font-weight:bold">
                                VISITOR PASS / મુલાકાતી પ્રવેશ પત્ર
                            </h4>
                            <span>Police Bhavan, Gandhinagar</span><br>
                            <span>Government of Gujarat / ગુજરાત સરકાર</span>
                        </td>

                        <td style="width:40%; text-align:right; vertical-align: top;">

                            <div style="display:inline-block; vertical-align: top; margin-right: 10px; text-align: center;">
                                <img src="https://api.qrserver.com/v1/create-qr-code/?size=100x100&data={{ $visit->qr->qr_token ?? 'N/A' }}"
                                    style="width:90px; height:90px; border:1px solid #ccc; padding:2px">
                                <br>
                                {{-- <small style="font-size:10px">{{ substr($visit->qr->qr_token ?? '', 0, 8) }}</small> --}}
                            </div>

                            <div
                                style="display:inline-block; border:1px solid #000; width:120px; height:150px; text-align:center; vertical-align: top;">
                                @if($visit->photo)
                                    <img src="{{ $visit->photo->file_path }}" style="width:100%;height:100%;object-fit:cover">
                                @else
                                    <span style="line-height: 150px; color: #888;">Photo</span>
                                @endif
                            </div>
                        </td>
                    </tr>
                </table>

                <hr>

                <table style="width:100%;font-size:14px">

                    <tr>
                        <td><b>Date :</b> {{ \Carbon\Carbon::parse($visit->visit_date)->format('d-m-Y') }}</td>
                        <td>
                            <b>Time :</b>
                            {{ $visit->created_at->timezone('Asia/Kolkata')->format('h:i A') }}
                        </td>
                        <td><b>PIN No :</b> {{ $visit->visitor->visitorProfile->pincode ?? '-' }}</td>
                    </tr>

                    <tr>
                        <td><b>Name :</b> {{ $visit->visitor->name ?? '-' }}</td>
                        <td><b>Total Visitors :</b> {{ $visit->visitor_count ?? 1 }}</td>
                        <td><b>Sr No :</b> {{ $visit->id ?? '-' }}</td>
                    </tr>

                    <tr>
                        <td colspan="2">
                            <b>Address :</b> {{ $visit->visitor->visitorProfile->address ?? '-' }}
                        </td>
                        <td><b>Department :</b> {{ $visit->department ?? '-' }}</td>
                    </tr>

                    <tr>
                        <td><b>Block :</b> {{ $visit->block ?? '-' }}</td>
                        <td><b>Floor :</b> {{ $visit->floor ?? '-' }}</td>
                        <td><b>Building :</b> {{ $visit->building ?? '-' }}</td>
                    </tr>

                    <tr>
                        <td><b>Age :</b> {{ $visit->visitor->visitorProfile->age ?? '-' }}</td>
                        <td><b>Gender :</b> {{ $visit->visitor->visitorProfile->gender ?? '-' }}</td>
                        <td><b>Purpose :</b> {{ $visit->purpose }}</td>
                    </tr>

                    <tr>
                        <td colspan="2">
                            <b>Whom to Visit :</b> {{ $visit->official->name ?? '-' }}
                        </td>
                        <td>
                            <b>ID Type :</b> {{ $visit->document->document_type ?? '-' }} <br>
                            <b>ID Number :</b> {{ $visit->document_number ?? '-' }}
                        </td>
                    </tr>

                    <tr>
                        <td colspan="2">
                            <b>Vehicle :</b>
                            @if($visit->vehicle)
                                {{ $visit->vehicle->vehicle_type }}
                            @else
                                NO
                            @endif
                        </td>
                        <td>
                            <b>Vehicle No :</b>
                            @if($visit->vehicle)
                                {{ $visit->vehicle->registration_number }}
                            @else
                                -
                            @endif
                        </td>
                    </tr>

                </table>

                <br>

                <table style="width:100%;margin-top:10px">
                    <tr>
                        <td style="width:50%;height:50px;border-top:1px solid #000">
                            Visitor's Sign / મુલાકાતીની સહી
                        </td>
                        <td style="width:50%;height:50px;border-top:1px solid #000;text-align:right">
                            Signature of Officer Visited / અધિકારીની સહી
                        </td>
                    </tr>
                </table>

                <br>

                <small>
                    1. This Visitor Pass is valid only for specified office block(s).<br>
                    2. Visitor must show this pass to security at entrance.<br>
                    3. Visitor must return this pass on exit.
                </small>

                <div style="text-align:center; margin-top:15px;" class="d-print-none">
                    <button onclick="window.print()" class="btn btn-dark btn-sm">Print Pass</button>
                    <a href="{{ route('visits.create', $visit->visitor_id) }}" class="btn btn-secondary btn-sm">Back</a>
                </div>

            </div>
        </div>
    </div>

    <style>
        @media print {

            /* Remove browser print margins */
            @page {
                size: auto;
                margin: 0;
            }

            html,
            body {
                margin: 0 !important;
                padding: 0 !important;
                background: #fff !important;
            }

            /* Hide everything visually */
            body * {
                visibility: hidden;
            }

            /* Show ONLY the pass */
            #print-pass,
            #print-pass * {
                visibility: visible;
            }

            /* Position pass at top-left with no gap */
            #print-pass {
                position: absolute;
                top: 0;
                left: 0;
                width: 100%;
                margin: 0 !important;
                padding: 0 !important;
            }

            /* Clean card look */
            .card {
                border: none !important;
                box-shadow: none !important;
                margin: 0 !important;
            }

            .card-body {
                border: 1px solid #000 !important;
                margin: 0 !important;
                padding: 10px !important;
            }

            /* Hide buttons */
            .d-print-none {
                display: none !important;
            }
        }
    </style>

@endsection