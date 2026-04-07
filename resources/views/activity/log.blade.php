@extends('layouts.app')

@section('content')

    <div class="card" style="overflow: visible;">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">
                {{ $title }} — <span class="text-primary">
                    {{-- Dynamic display name check --}}
                    {{ $record->name ?? $record->title ?? $record->code ?? '#' . $record->id }}
                </span>
            </h5>

            <div class="d-flex align-items-center gap-2">

                {{-- Export Dropdown (Matched to Roles Page) --}}
                <div class="btn-group">
                    <button type="button" class="btn btn-label-secondary dropdown-toggle export-btn"
                        data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-share me-1"></i> {{ __('log.export') }}
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end p-2">
                        <li><a href="javascript:;" class="dropdown-item dt-export-print"><i class="bi bi-printer me-2"></i>
                                {{ __('log.print') }}</a></li>
                        <li><a href="javascript:;" class="dropdown-item dt-export-csv"><i
                                    class="bi bi-filetype-csv me-2"></i> {{ __('log.csv') }}</a></li>
                        <li><a href="javascript:;" class="dropdown-item dt-export-excel"><i
                                    class="bi bi-file-earmark-spreadsheet me-2"></i> {{ __('log.excel') }}</a></li>
                        <li><a href="javascript:;" class="dropdown-item dt-export-pdf"><i
                                    class="bi bi-file-earmark-pdf me-2"></i> {{ __('log.pdf') }}</a></li>
                        <li><a href="javascript:;" class="dropdown-item dt-export-copy"><i class="bi bi-clipboard me-2"></i>
                                {{__('log.copy') }}</a></li>
                    </ul>
                </div>

                {{-- Back Button --}}
                {{-- <a href="{{ $backUrl ?? url()->previous() }}" class="btn btn-secondary">
                    <i class="bi bi-arrow-left me-1"></i> {{ __('log.back') }}
                </a> --}}
            </div>
        </div>

        <div class="card-datatable table-responsive">
            <table id="activity-table" class="table table-hover border-top">
                <thead>
                    <tr>
                        <th style="width: 50px;">{{ __('log.id') }}</th>
                        <th style="width: 120px;">{{ __('log.event') }}</th>
                        <th style="width: 150px;">{{ __('log.date') }}</th>
                        <th style="width: 150px;">{{ __('log.actor') }}</th>
                        <th>{{ __('log.details') }}</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

@endsection

@push('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.bootstrap5.min.css">
    <link rel="stylesheet" href="{{ asset('css/demo.css') }}">
@endpush

@push('scripts')
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.bootstrap5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.print.min.js"></script>

    <script>
        $(document).ready(function () {

            // 1. Prepare Data
            // We keep the logic to filter out 'System' (null causer) logs
            const rawData = @json($logs);
            const logData = rawData.filter(log => log.causer !== null);

            // 2. Helpers
            function getEventBadge(description) {
                let event = description.toUpperCase();
                if (event.includes('CREATED')) return 'bg-label-success';
                if (event.includes('UPDATED')) return 'bg-label-info';
                if (event.includes('DELETED')) return 'bg-label-danger';
                return 'bg-label-secondary';
            }

            function formatDate(dateString) {
                if (!dateString) return '-';
                let date = new Date(dateString);
                let day = date.toLocaleDateString('en-GB');
                let time = date.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', hour12: true });
                return `${day} <br><small class="text-muted">${time}</small>`;
            }

            // 3. DataTable Init
            var table = $('#activity-table').DataTable({
                data: logData,
                // Match the DOM layout from Roles page for consistent look
                dom: '<"row mx-1"<"col-md-3"l><"col-md-9 d-flex justify-content-end"f>>t<"row mx-2"<"col-md-6"i><"col-md-6"p>>',
                buttons: [
                    { extend: 'print', className: 'check-print', exportOptions: { columns: ':visible' } },
                    { extend: 'csv', className: 'check-csv', exportOptions: { columns: ':visible' } },
                    { extend: 'excel', className: 'check-excel', exportOptions: { columns: ':visible' } },
                    { extend: 'pdf', className: 'check-pdf', exportOptions: { columns: ':visible' } },
                    { extend: 'copy', className: 'check-copy', exportOptions: { columns: ':visible' } },
                ],
                language: {
                    search: "",
                    searchPlaceholder: "Search logs...",
                    paginate: { next: '<i class="bi bi-chevron-right"></i>', previous: '<i class="bi bi-chevron-left"></i>' },
                    emptyTable: "No activity found"
                },
                columns: [
                    {
                        data: null,
                        render: function (data, type, row, meta) {
                            return meta.row + 1; // Index
                        }
                    },
                    {
                        data: 'description',
                        render: function (data, type) {
                            if (type !== 'display') return data;
                            return `<span class="badge ${getEventBadge(data)}">${data.toUpperCase()}</span>`;
                        }
                    },
                    {
                        data: 'created_at',
                        render: function (data, type) {
                            if (type !== 'display') return data;
                            return formatDate(data);
                        }
                    },
                    {
                        data: 'causer',
                        render: function (data, type) {
                            if (type !== 'display') return '';
                            return `<span class="fw-semibold">${data.name}</span>`;
                        }
                    },
                    {
                        data: null,
                        render: function (data, type, row) {
                            if (type !== 'display') return row.description;

                            // 1. Get the attributes and handle potential nesting
                            let properties = row.properties || {};
                            let attributes = properties.attributes ? properties.attributes : properties;
                            let oldValues = properties.old ? properties.old : null;

                            // Start building the HTML
                            let html = `<div class="mb-1 text-capitalize"><strong>${row.description}</strong></div>`;

                            // 2. Process "Attributes" (New or Created data)
                            if (attributes && Object.keys(attributes).length > 0) {
                                html += `<div class="mt-1 small border-start border-3 ps-2">`;

                                for (const [key, value] of Object.entries(attributes)) {
                                    // Skip internal/sensitive fields
                                    if (['password', 'id', 'remember_token', 'updated_at', 'created_at', 'deleted_at'].includes(key)) continue;

                                    // Format key: "policyholder_name" -> "Policyholder Name"
                                    let cleanKey = key.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());

                                    // --- CHANGED HERE: Handle Objects & Nulls ---
                                    let displayValue = value;

                                    if (value === null || value === "") {
                                        displayValue = '<span class="text-muted">N/A</span>';
                                    }
                                    else if (typeof value === 'object') {
                                        // If it's an object/array, try to find a readable name, otherwise stringify it
                                        displayValue = value.name || value.title || value.label || value.code || JSON.stringify(value);
                                    }
                                    // ---------------------------------------------

                                    html += `<div class="mb-1"><strong>${cleanKey}:</strong> ${displayValue}</div>`;
                                }
                                html += `</div>`;
                            }

                            // 3. Process "Old" values (Only if it's an Update event)
                            if (oldValues && Object.keys(oldValues).length > 0 && row.description.toLowerCase().includes('updated')) {
                                html += `<div class="mt-2 small text-muted"><em>(Changed from previous values)</em></div>`;
                            }

                            return html;
                        }
                    }
                ]
            });

            // 4. Link Export Buttons (Same as Roles page)
            $('.dt-export-print').on('mousedown', e => { e.preventDefault(); table.button('.check-print').trigger(); });
            $('.dt-export-csv').on('mousedown', e => { e.preventDefault(); table.button('.check-csv').trigger(); });
            $('.dt-export-excel').on('mousedown', e => { e.preventDefault(); table.button('.check-excel').trigger(); });
            $('.dt-export-pdf').on('mousedown', e => { e.preventDefault(); table.button('.check-pdf').trigger(); });
            $('.dt-export-copy').on('mousedown', e => { e.preventDefault(); table.button('.check-copy').trigger(); });
        });
    </script>
@endpush