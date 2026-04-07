@extends('layouts.app')
@push('scripts')
    <script>
        const highlightVisitId = "{{ request('highlight') }}";
    </script>
@endpush

@section('content')

    <div class="card" style="overflow: visible;"> {{-- Allow dropdowns to spill out --}}
        <div class="card-header">
            <h5 class="card-title mb-0">{{ __('visits.All_Visits') }}</h5>
        </div>

        <div class="card-datatable table-responsive text-nowrap">
            <table id="all-visits-table" class="table table-hover border-top">
                <thead>
                    <tr>
                        <th></th>
                        <th>{{ __('visits.visitor') }}</th>
                        <th>{{ __('visits.official') }}</th>
                        <th>{{ __('visits.purpose') }}</th>
                        <th>{{ __('visits.visit_date') }}</th>
                        <th>{{ __('visits.check_in') }}</th>
                        <th>{{ __('visits.actions') }}</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    {{-- Details / QR Modal --}}
    <div class="modal fade" id="detailsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('visits.visit_details') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center">
                    {{-- QR Code Container --}}
                    <div id="qrcode-container" class="d-flex justify-content-center mb-3"></div>

                    <h5 id="modal-visitor-name" class="mb-1"></h5>
                    <p class="text-muted"><strong>{{ __('visits.meeting_with') }}:</strong> <span id="modal-official-name"></span></p>

                    <div class="text-start bg-light p-3 rounded">
                        <p class="mb-1"><strong>{{ __('visits.purpose') }}:</strong> <span id="modal-purpose"></span></p>
                        <p class="mb-1"><strong>{{ __('visits.token') }}:</strong> <span id="modal-token"
                                class="text-break font-monospace small"></span></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
    {{-- QRCode Library --}}
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

    {{-- 1. DEFINE PERMISSIONS BASED ON RELATED ROLE TABLE --}}
    @php
        $user = Auth::user();

        // Fetch role name from the relationship
        $userRole = ($user && $user->role) ? strtoupper($user->role->name) : '';

        // Roles who can see "Approve Visit"
        $approveRoles = ['ASSISTANT', 'AUTHORIZER', 'ADMIN', 'SUPER_ADMIN'];

        // Roles who can see "Allow Entry"
        $allowRoles = ['AUTHORIZER', 'ADMIN', 'SUPER_ADMIN'];

        $canApprove = in_array($userRole, $approveRoles);
        $canAllow = in_array($userRole, $allowRoles);
    @endphp

    <script>
        // Pass PHP Permissions to JavaScript constants
        const CAN_APPROVE = @json($canApprove);
        const CAN_ALLOW = @json($canAllow);

        $(document).ready(function () {

            // CSRF Setup for AJAX
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            });

            const escapeHtml = (value) =>
                String(value ?? '-')
                    .replaceAll('&', '&amp;')
                    .replaceAll('<', '&lt;')
                    .replaceAll('>', '&gt;')
                    .replaceAll('"', '&quot;')
                    .replaceAll("'", '&#039;');

            // Initialize DataTable
            const table = $('#all-visits-table').DataTable({
                processing: true,
                serverSide: false, // Set to true if pagination is handled on backend
                ajax: {
                    url: '{{ route("visits.visits.data") }}', // Keeping the 'All Visits' route
                    dataSrc: 'data'
                },
                columns: [
                    { data: null, orderable: false, render: () => '<input class="form-check-input" type="checkbox">' },
                    {
                        data: 'visitor_name',
                        render: function (data, type, row) {
                            let statusClass = 'visit-status-pending';
                            if (row.allowed_at) {
                                statusClass = 'visit-status-allowed';
                            } else if (row.approved_at) {
                                statusClass = 'visit-status-approved';
                            }

                            return `<span class="visit-status-badge ${statusClass}">${escapeHtml(data)}</span>`;
                        }
                    },
                    { data: 'official_name' },
                    { data: 'purpose' },
                    {
                        data: 'visit_date',
                        render: d => d
                            ? new Date(d).toLocaleDateString(undefined, {
                                day: '2-digit',
                                month: 'short',
                                year: 'numeric'
                            })
                            : '-'
                    },
                    {
                        data: 'checked_in_at', render: d => {
                            if (!d) return '-';
                            const date = new Date(d);
                            const istOffset = 5.5 * 60;
                            const istTime = new Date(date.getTime() + istOffset * 60 * 1000);
                            return istTime.toLocaleTimeString('en-IN', {
                                hour: '2-digit', minute: '2-digit', hour12: true
                            });
                        }
                    },
                    {
                        data: null,
                        orderable: false,
                        render: function (data, type, row) {

                            let viewPassUrl = row.pass_id ? `/visitor-pass-view/${row.pass_id}` : '#';

                            let approveBtn = '';
                            let allowBtn = '';

                            // --- CHECK PERMISSIONS ---

                            // Condition: User has Role AND Visit is not yet approved
                            if (CAN_APPROVE && !row.approved_at) {
                                approveBtn = `
                                        <li>
                                            <a class="dropdown-item approve-visit-btn action-approve"
                                            href="javascript:void(0);" data-id="${row.id}">
                                                <i class="bi bi-check-circle me-2"></i> {{__('visits.approve_visit')}}
                                            </a>
                                        </li>`;
                            }

                            // Condition: User has Role AND Visit is approved AND not yet allowed
                            if (CAN_ALLOW && row.approved_at && !row.allowed_at) {
                                allowBtn = `
                                        <li>
                                            <a class="dropdown-item allow-visit-btn action-allow"
                                            href="javascript:void(0);" data-id="${row.id}">
                                                <i class="bi bi-door-open me-2"></i> {{__('visits.allow_entry')}}
                                            </a>
                                        </li>`;
                            }

                            return `
                                    <div class="d-flex align-items-center">
                                        <div class="dropdown me-2">
                                            <button type="button"
                                                class="btn btn-icon btn-text-secondary rounded-pill dropdown-toggle hide-arrow"
                                                data-bs-toggle="dropdown">
                                                <i class="bi bi-three-dots-vertical"></i>
                                            </button>
                                            <ul class="dropdown-menu">
                                                ${approveBtn}
                                                ${allowBtn}
                                                <li><hr class="dropdown-divider"></li>
                                                <li>
                                                    <a class="dropdown-item view-details-btn action-view-qr" href="javascript:void(0);">
                                                        <i class="bi bi-qr-code me-2"></i> {{__('visits.view_qr')}}     
                                                    </a>
                                                </li>
                                            </ul>
                                        </div>
                                        <a href="${viewPassUrl}" class="btn btn-sm btn-view-pass">
                                            {{__('visits.view_pass')}}
                                        </a>
                                    </div>`;
                        }
                    }
                ],
                order: [[4, 'desc']], // Ordered by Visit Date Descending
               drawCallback: function () {
                    $('.dropdown-toggle').dropdown();

                    // Auto-scroll to highlighted row
                    if (highlightVisitId) {
                        const row = $('#all-visits-table tbody tr.table-warning');
                        if (row.length) {
                            $('html, body').animate({
                                scrollTop: row.offset().top - 120
                            }, 500);
                        }
                    }
                },

                rowCallback: function (row, data) {
                    if (highlightVisitId && data.id == highlightVisitId) {
                        $(row).addClass('table-warning');
                    }
                }
            });

            // Handle Approve Click
            $(document).on('click', '.approve-visit-btn', function () {
                let id = $(this).data('id');
                if (!confirm('Are you sure you want to Approve this visit?')) return;

                $.ajax({
                    url: `/visits/${id}/status`,
                    type: 'POST',
                    data: { status: 'approved' },
                    success: function (res) {
                        alert(res.message);
                        table.ajax.reload(null, false);
                    },
                    error: function (err) {
                        console.error(err);
                        alert('Something went wrong');
                    }
                });
            });

            // Handle Allow Entry Click
            $(document).on('click', '.allow-visit-btn', function () {
                let id = $(this).data('id');
                if (!confirm('Are you sure you want to Allow Entry for this visitor?')) return;

                $.ajax({
                    url: '/visits/allow/' + id,
                    type: 'POST',
                    success: function (response) {
                        table.ajax.reload(null, false);
                    },
                    error: function (xhr) {
                        let errorMsg = xhr.responseJSON?.error || 'Something went wrong';
                        alert('Error: ' + errorMsg);
                    }
                });
            });

            // View QR / Details Logic
            $(document).on('click', '.view-details-btn', function () {
                let tr = $(this).closest('tr');
                let row = table.row(tr).data();

                if (!row || !row.qr_token || row.qr_token === '-') {
                    alert('No QR Token found.');
                    return;
                }
                
                // Populate Modal Data
                $('#modal-visitor-name').text(row.visitor_name);
                $('#modal-official-name').text(row.official_name);
                $('#modal-purpose').text(row.purpose);
                $('#modal-token').text(row.qr_token);
                
                // Reset and Generate QR
                $('#qrcode-container').empty();
                $('#detailsModal').modal('show');
                
                // Wait for modal to show before drawing canvas to avoid size issues
                $('#detailsModal').one('shown.bs.modal', function () {
                    $('#qrcode-container').empty();
                    new QRCode(document.getElementById('qrcode-container'), {
                        text: row.qr_token, 
                        width: 150, 
                        height: 150, 
                        correctLevel: QRCode.CorrectLevel.H
                    });
                });
            });
        });
    </script>
    <style>
        .table-responsive {
            overflow-x: visible !important;
            overflow-y: visible !important;
        }

        .visit-status-badge {
            display: inline-flex;
            align-items: center;
            border-radius: 999px;
            padding: 0.35rem 0.75rem;
            font-weight: 700;
            font-size: 0.8rem;
            line-height: 1;
        }

        .visit-status-pending {
            background: #fee2e2;
            color: #991b1b;
        }

        .visit-status-approved {
            background: #dbeafe;
            color: #1d4ed8;
        }

        .visit-status-allowed {
            background: #dcfce7;
            color: #166534;
        }

        .dropdown-item.action-approve {
            color: #92400e;
        }

        .dropdown-item.action-allow {
            color: #166534;
        }

        .dropdown-item.action-view-qr {
            color: #1d4ed8;
        }

        .btn-view-pass {
            background: #22c55e;
            border-color: #22c55e;
            color: #fff;
            font-weight: 600;
        }

        .btn-view-pass:hover {
            background: #16a34a;
            border-color: #16a34a;
            color: #fff;
        }

        @media (max-width: 767.98px) {
            .table-responsive {
                overflow-x: auto !important;
            }
        }
    </style>
@endpush
