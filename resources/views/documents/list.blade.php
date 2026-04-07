@extends('layouts.app')

@section('content')

    <div class="card" style="overflow: visible;">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">{{ __('documents.title_list') }}</h5>

            <div class="d-flex align-items-center gap-2">
                {{-- Export dropdown --}}
                <div class="btn-group">
                    <button type="button" class="btn btn-label-secondary dropdown-toggle export-btn"
                        data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-share me-1"></i> {{ __('documents.export') }}
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end p-2">
                        <li><a href="javascript:;" class="dropdown-item dt-export-print"><i class="bi bi-printer me-2"></i>
                                {{ __('documents.print') }}</a></li>
                        <li><a href="javascript:;" class="dropdown-item dt-export-csv"><i
                                    class="bi bi-filetype-csv me-2"></i> {{ __('documents.csv') }}</a></li>
                        <li><a href="javascript:;" class="dropdown-item dt-export-excel"><i
                                    class="bi bi-file-earmark-spreadsheet me-2"></i> {{ __('documents.excel') }}</a></li>
                        <li><a href="javascript:;" class="dropdown-item dt-export-pdf"><i
                                    class="bi bi-file-earmark-pdf me-2"></i> {{ __('documents.pdf') }}</a></li>
                        <li><a href="javascript:;" class="dropdown-item dt-export-copy"><i class="bi bi-clipboard me-2"></i>
                                {{ __('documents.copy') }}</a></li>
                    </ul>
                </div>

                <button class="btn btn-primary" type="button" data-bs-toggle="offcanvas"
                    data-bs-target="#offcanvasAddBuilding" aria-controls="offcanvasAddBuilding">
                    <i class="bi bi-plus me-1"></i> {{ __('documents.add_new') }}
                </button>
            </div>
        </div>

        <div class="card-datatable table-responsive">
            <table id="documents-table" class="table table-hover border-top">
                <thead>
                    <tr>
                        <th></th>
                        <th>{{ __('documents.document_type') }}</th>
                        <th>{{ __('documents.created_at') }}</th>
                        <th>{{ __('documents.actions') }}</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    {{-- Offcanvas Form --}}
    <div class="offcanvas offcanvas-end" tabindex="-1" id="offcanvasAddBuilding"
        aria-labelledby="offcanvasAddBuildingLabel">
        <div class="offcanvas-header">
            <h5 id="offcanvasAddBuildingLabel" class="offcanvas-title">{{ __('documents.new_document') }}</h5>
            <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body mx-0 flex-grow-0">
            <form class="add-new-record pt-0" id="addNewBuildingForm">
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="add-block-document_type">{{ __('documents.document_type') }}</label>
                    <input type="text" class="form-control" id="add-block-document_type" name="document_type"
                        placeholder="Enter Document Type">
                    <div class="invalid-feedback" id="error-document_type"></div>
                </div>

                <button type="submit" class="btn btn-primary me-sm-3 me-1 data-submit">{{ __('documents.submit') }}</button>
                <button type="reset" class="btn btn-label-secondary"
                    data-bs-dismiss="offcanvas">{{ __('documents.cancel') }}</button>
            </form>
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

            function getRandomBadgeClass() {
                const classes = ['bg-label-primary', 'bg-label-success', 'bg-label-warning', 'bg-label-danger', 'bg-label-secondary'];
                return classes[Math.floor(Math.random() * classes.length)];
            }

            function getInitials(document_type) {
                return document_type ? document_type.split(' ').map(w => w[0]).join('').toUpperCase() : '';
            }

            var table = $('#documents-table').DataTable({
                processing: true,
                ajax: {
                    url: '{{ route("documents.data") }}',
                    dataSrc: 'data'
                },
                buttons: [
                    { extend: 'print', className: 'check-print', exportOptions: { columns: [1, 2, 3, 4] } },
                    { extend: 'csv', className: 'check-csv', exportOptions: { columns: [1, 2, 3, 4] } },
                    { extend: 'excel', className: 'check-excel', exportOptions: { columns: [1, 2, 3, 4] } },
                    { extend: 'pdf', className: 'check-pdf', exportOptions: { columns: [1, 2, 3, 4] } },
                    { extend: 'copy', className: 'check-copy', exportOptions: { columns: [1, 2, 3, 4] } },
                ],
                dom: '<"d-none"B><"row mx-1"<"col-md-3" l><"col-md-9 d-flex justify-content-end" f>>t<"row mx-2"<"col-md-6"i><"col-md-6"p>>',
                language: {
                    search: "",
                    searchPlaceholder: "Search...",
                    paginate: { next: '<i class="bi bi-chevron-right"></i>', previous: '<i class="bi bi-chevron-left"></i>' }
                },
                columns: [
                    { data: null, orderable: false, searchable: false, render: () => '<input class="form-check-input" type="checkbox">' },
                    { data: 'document_type', render: data => `<div class="avatar-wrapper"><div class="avatar me-2"><span class="avatar-initial rounded-circle ${getRandomBadgeClass()}">${getInitials(data)}</span></div><div><span class="fw-semibold">${data}</span></div></div>` },
                    { data: 'created_at', render: d => d ? new Date(d).toLocaleDateString() : '' },
                    {
                        data: 'id', orderable: false, searchable: false,
                        render: function (id) {
                            let editUrl = `/documents/${id}/edit`;
                            let logUrl = `/activity-logs/documents/${id}`; // Link to global logs

                            return `
                                    <div class="d-flex align-items-center">
                                        {{-- Edit --}}
                                        <a href="${editUrl}" class="btn-icon me-1"><i class="bi bi-pencil"></i></a>

                                        {{-- Delete --}}
                                        <a href="javascript:;" onclick="deleteBuilding(${id})" class="btn-icon text-danger me-1">
                                            <i class="bi bi-trash"></i>
                                        </a>

                                        {{-- History --}}
                                        <a href="${logUrl}" class="btn-icon text-info" title="Activity Logs">
                                            <i class="bi bi-clock-history"></i>
                                        </a>
                                    </div>`;
                        }
                    }
                ]
            });

            // Export buttons
            $('.dt-export-print').on('mousedown', e => { e.preventDefault(); table.button('.check-print').trigger(); });
            $('.dt-export-csv').on('mousedown', e => { e.preventDefault(); table.button('.check-csv').trigger(); });
            $('.dt-export-excel').on('mousedown', e => { e.preventDefault(); table.button('.check-excel').trigger(); });
            $('.dt-export-pdf').on('mousedown', e => { e.preventDefault(); table.button('.check-pdf').trigger(); });
            $('.dt-export-copy').on('mousedown', e => { e.preventDefault(); table.button('.check-copy').trigger(); });

            // AJAX create block
            $('#addNewBuildingForm').on('submit', function (e) {
                e.preventDefault();
                $('.form-control').removeClass('is-invalid');
                $('.invalid-feedback').text('');

                $.ajax({
                    url: '{{ route("documents.store") }}',
                    type: 'POST',
                    data: $(this).serialize(),
                    success: function (response) {
                        const offcanvasEl = document.getElementById('offcanvasAddBuilding');
                        bootstrap.Offcanvas.getInstance(offcanvasEl).hide();
                        $('#addNewBuildingForm')[0].reset();
                        table.ajax.reload();
                        alert(response.success || 'Building added successfully!');
                    },
                    error: function (xhr) {
                        console.log(xhr.status);
                        if (xhr.status === 403) {
                            alert("You do not have permission to add document.");
                        } else {
                            alert("Something went wrong. Please try again.");
                        }
                    }
                });
            });
        });

        // Delete function
        function deleteBuilding(id) {
            if (!confirm('{{ __('documents.delete_confirm') }}')) return;

            $.ajax({
                url: '{{ route("documents.destroy") }}',
                type: 'DELETE',
                data: { id },
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                success: () => $('#documents-table').DataTable().ajax.reload()
            });
        }
    </script>
@endpush