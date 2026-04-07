@extends('layouts.app')

@section('content')

    <div class="card" style="overflow: visible;"> {{-- Allow dropdowns to spill out --}}
        <div class="card-header">
            <h5 class="card-title mb-0">{{ __('today.Todays_Visits') }}</h5>
        </div>

        <div class="card-datatable table-responsive text-nowrap">
            <table id="today-visits-table" class="table table-hover border-top">
                <thead>
                    <tr>
                        <th></th>
                        <th>{{ __('today.visitor') }}</th>
                        <th>{{ __('today.official') }}</th>
                        <th>{{ __('today.purpose') }}</th>
                        <th>{{ __('today.visit_date') }}</th>
                        <th>{{ __('today.check_in') }}</th>
                        <th>{{ __('today.actions') }}</th>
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
                    <h5 class="modal-title">{{ __('today.view_details') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center">
                    {{-- QR Code Container --}}
                    <div id="qrcode-container" class="d-flex justify-content-center mb-3"></div>

                    <h5 id="modal-visitor-name" class="mb-1"></h5>
                    <p class="text-muted">Meeting with <span id="modal-official-name"></span></p>

                    <div class="text-start bg-light p-3 rounded">
                        <p class="mb-1"><strong>{{ __('today.purpose') }}:</strong> <span id="modal-purpose"></span></p>
                        <p class="mb-1"><strong>{{ __('today.token') }}:</strong> <span id="modal-token"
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

        // Fetch role name from the relationship safely using the null coalescing operator
        // We use strtoupper to handle 'Admin', 'admin', 'ADMIN' consistently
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

        // Debugging: View this in your browser console to verify the role is loading
        console.log("Current User Role:", "{{ $userRole }}");
        console.log("Can Approve:", CAN_APPROVE);
        console.log("Can Allow:", CAN_ALLOW);

        function submitPass(visitId) {
            if (!confirm('Are you sure you want to generate a pass?')) return;
            document.getElementById('form-visit-id').value = visitId;
            document.getElementById('generate-pass-form').submit();
        }

        $(document).ready(function () {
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
            
            const table = $('#today-visits-table').DataTable({
                processing: true,
                ajax: {
                    url: '{{ route("visits.today.data") }}',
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
                            const istOffset = 5.5 * 60; // in minutes
                            const istTime = new Date(date.getTime() + istOffset * 60 * 1000);
                            return istTime.toLocaleTimeString('en-IN', { hour: '2-digit', minute: '2-digit', hour12: true });
                        }
                    },
                    {
                        data: null,
                        orderable: false,
                        render: function (data, type, row) {
                            let viewPassUrl = row.pass_id ? `/visitor-pass-view/${row.pass_id}` : '#';
                            let approveBtn = '';
                            let allowBtn = '';

                            if (!row.approved_at) {
                                approveBtn = `<li>
                                                        <a class="dropdown-item approve-visit-btn action-approve" href="javascript:void(0);" data-id="${row.id}">
                                                            <i class="bi bi-check-circle me-2"></i> {{__('today.Approve_Visit')}}
                                                        </a>
                                                    </li>`;
                            }

                            if (row.approved_at && !row.allowed_at) {
                                allowBtn = `<li>
                                                        <a class="dropdown-item allow-visit-btn action-allow" href="javascript:void(0);" data-id="${row.id}">
                                                            <i class="bi bi-door-open me-2"></i> {{__('today.Allow_Entry')}}
                                                        </a>
                                                    </li>`;
                            }

                            return `<div class="d-flex align-items-center">
                                                    <div class="dropdown me-2">
                                                        <button type="button" class="btn btn-icon btn-text-secondary rounded-pill dropdown-toggle hide-arrow" data-bs-toggle="dropdown">
                                                            <i class="bi bi-three-dots-vertical"></i>
                                                        </button>
                                                        <ul class="dropdown-menu">
                                                            ${approveBtn}
                                                            ${allowBtn}
                                                            <li><hr class="dropdown-divider"></li>
                                                            <li>
                                                                <a class="dropdown-item view-details-btn action-view-qr" href="javascript:void(0);">
                                                                    <i class="bi bi-qr-code me-2"></i> {{__('today.view_qr')}}
                                                                </a>
                                                            </li>
                                                        </ul>
                                                    </div>
                                                    <a href="${viewPassUrl}" class="btn btn-sm btn-view-pass">{{ __('today.view_pass') }}</a>
                                                </div>`;
                        }
                    }
                ],
                order: [[4, 'asc']],
                drawCallback: function () {
                    $('.dropdown-toggle').dropdown();
                }
            });

            // View QR / Details Logic
            $(document).on('click', '.view-details-btn', function () {
                const tr = $(this).closest('tr');
                const row = table.row(tr).data();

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

        $(document).on('click', '.approve-visit-btn', function () {
            const visitId = $(this).data('id');

            if (!confirm('Approve this visit?')) return;

            $.ajax({
                url: `/visits/${visitId}/status`, // must match your route
                method: 'POST',
                data: {
                    status: 'approved',
                },
                success: function (res) {
                    alert(res.message || 'Visit approved successfully');
                    $('#today-visits-table').DataTable().ajax.reload(null, false);
                },
                error: function (xhr) {
                    alert(xhr.responseJSON?.error || 'Approval failed');
                }
            });
        });

        $(document).on('click', '.allow-visit-btn', function () {
            const visitId = $(this).data('id');

            if (!confirm('Allow visitor entry?')) return;

            $.ajax({
                url: `/visits/allow/${visitId}`,   // ✅ MATCHES web.php
                type: 'POST',
                success: function (res) {
                    alert(res.message || 'Visitor entry allowed successfully');
                    $('#today-visits-table').DataTable().ajax.reload(null, false);
                },
                error: function (xhr) {
                    alert(
                        xhr.responseJSON?.error ||
                        xhr.responseJSON?.message ||
                        'Allow entry failed'
                    );
                }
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
