@extends('layouts.app')

@section('content')

    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">{{ __('visits.my_visit_history') }}</h5>
        </div>

        <div class="card-datatable table-responsive">
            <table id="history-visits-table" class="table table-hover border-top">
                <thead>
                    <tr>
                        <th></th>
                        <th>{{ __('visits.visitor') }}</th>
                        <th>{{ __('visits.official') }}</th>
                        <th>{{ __('visits.purpose') }}</th>
                        <th>{{ __('visits.visit_date') }}</th>
                        <th>{{ __('visits.actions') }}</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    <div class="modal fade" id="qrModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('visits.visit_qr_code') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center">
                    <div id="history-qrcode" class="d-flex justify-content-center mb-3"></div>
                    <p class="text-muted small mb-0">
                        {{ __('visits.token') }}: <span id="modalQrToken"></span>
                    </p>
                </div>
                <button type="button" id="downloadQrBtn" class="btn btn-primary btn-sm">
                    <i class="bi bi-download me-1"></i> Download QR Code
                </button>
            </div>
        </div>
    </div>


@endsection

@push('scripts')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>

    <script>
    $(document).ready(function () {

        // Initialize DataTable
        const table = $('#history-visits-table').DataTable({
            processing: true,
            ajax: {
                url: '{{ route("visits.history.data") }}',
                dataSrc: 'data'
            },
            columns: [
                {
                    data: null,
                    orderable: false,
                    searchable: false,
                    render: () => '<input class="form-check-input" type="checkbox">'
                },
                { data: 'visitor_name' },
                { data: 'official_name' },
                { data: 'purpose' },
                {
                    data: 'visit_date',
                    render: d => d ? new Date(d).toLocaleDateString() : '-'
                },
                {
                    data: null,
                    orderable: false,
                    render: function (data, type, row) {

                        let qrToken = row.qr_token || '';

                        return `
                            <div class="dropdown">
                                <button class="btn btn-icon btn-text-secondary rounded-pill dropdown-toggle hide-arrow"
                                        data-bs-toggle="dropdown">
                                    <i class="bi bi-three-dots-vertical"></i>
                                </button>
                                <ul class="dropdown-menu">
                                    <li>
                                        <a class="dropdown-item view-qr-btn"
                                        href="javascript:void(0);"
                                        data-token="${qrToken}">
                                        <i class="bi bi-qr-code me-2"></i> View QR Code
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        `;
                    }
                }
            ],
            order: [[4, 'desc']]
        });

        $(document).on('click', '.view-qr-btn', function () {

            let token = $(this).data('token');

            if (!token || token === '-') {
                alert('No QR Token found for this visit.');
                return;
            }

            $('#history-qrcode').empty();
            $('#modalQrToken').text(token);
            $('#qrModal').modal('show');

            $('#qrModal').one('shown.bs.modal', function () {

                new QRCode(document.getElementById('history-qrcode'), {
                    text: token,
                    width: 200,
                    height: 200,
                    correctLevel: QRCode.CorrectLevel.H
                });

            });
        });

        $('#downloadQrBtn').on('click', function () {

            let canvas = document.querySelector('#history-qrcode canvas');

            if (!canvas) {
                alert('QR Code not ready yet.');
                return;
            }

            const { jsPDF } = window.jspdf;

            // A4 size in portrait
            const pdf = new jsPDF('p', 'mm', 'a4');

            let imgData = canvas.toDataURL("image/png");

            let pageWidth = pdf.internal.pageSize.getWidth();

            // Set QR size
            let qrSize = 80;

            // Center horizontally
            let x = (pageWidth - qrSize) / 2;
            let y = 60;

            pdf.setFontSize(16);
            pdf.text("Visitor QR Code", pageWidth / 2, 30, { align: "center" });

            pdf.addImage(imgData, "PNG", x, y, qrSize, qrSize);

            // ===== UPDATED FILENAME SECTION =====

            let visitorName = $('#modalVisitorName').text().trim();

            // Clean name (remove special characters & spaces)
            visitorName = visitorName.replace(/[^a-zA-Z0-9]/g, "_");

            let now = new Date();
            let year = now.getFullYear();
            let month = String(now.getMonth() + 1).padStart(2, '0');
            let day = String(now.getDate()).padStart(2, '0');

            let fileName = "Visitor_" + visitorName + "_" +
                        year + "-" + month + "-" + day + ".pdf";

            pdf.save(fileName);
        });
    });
    </script>
@endpush
