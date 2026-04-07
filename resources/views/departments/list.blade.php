@extends('layouts.app')

@section('content')

    <div class="card" style="overflow: visible;">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">{{ __('departments.title_list') }}</h5>
            <div class="d-flex align-items-center gap-2">

                {{-- Export Buttons --}}
                <div class="btn-group">
                    <button type="button" class="btn btn-label-secondary dropdown-toggle export-btn"
                        data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-share me-1"></i> {{ __('departments.export') }}
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end p-2">
                        <li><a href="javascript:;" class="dropdown-item dt-export-print"><i class="bi bi-printer me-2"></i>
                                {{ __('departments.print') }}</a></li>
                        <li><a href="javascript:;" class="dropdown-item dt-export-csv"><i
                                    class="bi bi-filetype-csv me-2"></i> {{ __('departments.csv') }}</a></li>
                        <li><a href="javascript:;" class="dropdown-item dt-export-excel"><i
                                    class="bi bi-file-earmark-spreadsheet me-2"></i> {{ __('departments.excel') }}</a></li>
                        <li><a href="javascript:;" class="dropdown-item dt-export-pdf"><i
                                    class="bi bi-file-earmark-pdf me-2"></i> {{ __('departments.pdf') }}</a></li>
                        <li><a href="javascript:;" class="dropdown-item dt-export-copy"><i class="bi bi-clipboard me-2"></i>
                                {{ __('departments.copy') }}</a></li>
                    </ul>
                </div>

                {{-- Add Button --}}
                <button class="btn btn-primary" type="button" data-bs-toggle="offcanvas"
                    data-bs-target="#offcanvasAddDepartment" aria-controls="offcanvasAddDepartment">
                    <i class="bi bi-plus me-1"></i> {{ __('departments.add_new') }}
                </button>
            </div>
        </div>

        <div class="card-datatable table-responsive">
            <table id="departments-table" class="table table-hover border-top">
                <thead>
                    <tr>
                        <th></th>
                        <th>{{ __('departments.name') }}</th>
                        <th>{{ __('departments.floor') }}</th>
                        {{-- <th>{{ __('departments.block') }}</th> --}}
                        <th>{{ __('departments.created_by') }}</th>
                        <th>{{ __('departments.updated_by') }}</th>
                        <th>{{ __('departments.created_at') }}</th>
                        <th>{{ __('departments.actions') }}</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    {{-- Offcanvas Form --}}
    <div class="offcanvas offcanvas-end" tabindex="-1" id="offcanvasAddDepartment"
        aria-labelledby="offcanvasAddDepartmentLabel">
        <div class="offcanvas-header">
            <h5 id="offcanvasAddDepartmentLabel" class="offcanvas-title">{{ __('departments.new_record') }}</h5>
            <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body mx-0 flex-grow-0">
            <form class="add-new-record pt-0" id="addNewDepartmentForm">
                @csrf

                <div class="mb-3">
                    <label class="form-label" for="add-department-name">{{ __('departments.name') }}</label>
                    <input type="text" class="form-control" id="add-department-name" placeholder="Enter Department name"
                        name="name" />
                    <div class="invalid-feedback" id="error-name"></div>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="floor-select">{{ __('departments.floor') }}</label>
                    <select id="floor-select" name="floor_id[]" class="select2 form-select" multiple="multiple">
                        @if(isset($floors) && $floors->count() > 0)
                            @foreach ($floors as $floor)
                                {{-- Display format: "Floor Name (Block Name - Building Name)" --}}
                                <option value="{{ $floor->id }}">
                                    {{ $floor->name }}
                                    (
                                    {{ $floor->block->name ?? 'No Block' }} -
                                    {{ $floor->block->buildings->pluck('name')->join(', ') ?? 'No Building' }}
                                    )
                                </option>
                            @endforeach
                        @endif
                    </select>
                    <div class="invalid-feedback" id="error-floor_id"></div>
                </div>

                <button type="submit"
                    class="btn btn-primary me-sm-3 me-1 data-submit">{{ __('departments.submit') }}</button>
                <button type="reset" class="btn btn-label-secondary"
                    data-bs-dismiss="offcanvas">{{ __('departments.cancel') }}</button>
            </form>
        </div>
    </div>

@endsection

@push('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.bootstrap5.min.css">
    <link rel="stylesheet" href="{{ asset('css/demo.css') }}">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" />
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
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script>
        $(document).ready(function () {

            // 1. Initialize Select2
            $('#floor-select').select2({
                theme: "bootstrap-5",
                width: '100%',
                placeholder: "Select Floors",
                dropdownParent: $('#offcanvasAddDepartment'), // Important for offcanvas!
                closeOnSelect: false
            });

            // 2. Helpers
            function getRandomBadgeClass() {
                const classes = ['bg-label-primary', 'bg-label-success', 'bg-label-warning', 'bg-label-danger', 'bg-label-secondary'];
                return classes[Math.floor(Math.random() * classes.length)];
            }
            function getInitials(name) {
                if (!name) return '';
                return name.match(/(\b\S)?/g).join("").match(/(^\S|\S$)?/g).join("").toUpperCase();
            }

            // 3. DataTable
            var table = $('#departments-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: '{{ route("departments.data") }}',
                    dataSrc: 'data'
                },
                buttons: [
                    { extend: 'print', className: 'check-print', exportOptions: { columns: [1, 2, 3] } },
                    { extend: 'csv', className: 'check-csv', exportOptions: { columns: [1, 2, 3] } },
                    { extend: 'excel', className: 'check-excel', exportOptions: { columns: [1, 2, 3] } },
                    { extend: 'pdf', className: 'check-pdf', exportOptions: { columns: [1, 2, 3] } },
                    { extend: 'copy', className: 'check-copy', exportOptions: { columns: [1, 2, 3] } }
                ],
                dom: '<"d-none"B><"row mx-1"<"col-sm-12 col-md-3" l><"col-sm-12 col-md-9" f>>t<"row mx-2"<"col-sm-12 col-md-6" i><"col-sm-12 col-md-6" p>>',
                columns: [
                    { data: null, orderable: false, searchable: false, render: () => '<input class="form-check-input" type="checkbox">' },
                    {
                        data: 'name',
                        render: function (data) {
                            const initials = getInitials(data);
                            const colorClass = getRandomBadgeClass();
                            return `<div class="avatar-wrapper"><div class="avatar me-2"><span class="avatar-initial rounded-circle ${colorClass}">${initials}</span></div><div class="user-name"><span class="name-text text-truncate">${data}</span></div></div>`;
                        }
                    },
                    { data: 'floor_name', orderable: false },
                    // { data: 'block_name', orderable: false },
                    { data: 'created_by_name' },
                    { data: 'updated_by_name' },
                    { data: 'created_at', render: (d) => d ? new Date(d).toLocaleDateString() : '-' },
                    // Inside your existing columns definition:
                    {
                        data: 'id', orderable: false, searchable: false,
                        render: function (id) {
                            let editUrl = `/departments/${id}/edit`;
                            let logUrl = `/activity-logs/departments/${id}`; // Link to global logs

                            return `
                                    <div class="d-flex align-items-center">
                                        {{-- Edit --}}
                                        <a href="${editUrl}" class="btn-icon me-1"><i class="bi bi-pencil"></i></a>

                                        {{-- Delete --}}
                                        <a href="javascript:;" onclick="deleteRecord(${id})" class="btn-icon text-danger me-1">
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

            // 4. Exports
            $('.dt-export-print').on('mousedown', function (e) { e.preventDefault(); table.button('.check-print').trigger(); });
            $('.dt-export-csv').on('mousedown', function (e) { e.preventDefault(); table.button('.check-csv').trigger(); });
            $('.dt-export-excel').on('mousedown', function (e) { e.preventDefault(); table.button('.check-excel').trigger(); });
            $('.dt-export-pdf').on('mousedown', function (e) { e.preventDefault(); table.button('.check-pdf').trigger(); });
            $('.dt-export-copy').on('mousedown', function (e) { e.preventDefault(); table.button('.check-copy').trigger(); });

            // 5. AJAX Form Submission
            $('#addNewDepartmentForm').on('submit', function (e) {
                e.preventDefault();

                // Clear previous UI errors
                $('.form-control, .form-select').removeClass('is-invalid');
                $('.invalid-feedback').text('').hide();

                let formData = $(this).serialize();

                $.ajax({
                    url: '{{ route("departments.store") }}',
                    type: 'POST',
                    data: formData,
                    success: function (response) {
                        // Close Offcanvas
                        const offcanvasEl = document.getElementById('offcanvasAddDepartment');
                        const offcanvas = bootstrap.Offcanvas.getInstance(offcanvasEl);
                        offcanvas.hide();

                        // Reset Form AND Select2
                        $('#addNewDepartmentForm')[0].reset();
                        $('#floor-select').val(null).trigger('change'); // Reset Select2

                        table.ajax.reload();
                    },
                    error: function (xhr) {
                        // If Validation Error (422)
                        if (xhr.status === 422) {
                            let errors = xhr.responseJSON.errors;

                            if (errors.name) {
                                $('#add-department-name').addClass('is-invalid');
                                $('#error-name').text(errors.name[0]).show();
                            }
                            if (errors.floor_id) {
                                // Highlight Select2 and show error
                                $('#floor-select').addClass('is-invalid');
                                $('#error-floor_id').text(errors.floor_id[0]).show();
                            }
                        }
                        else {
                            let msg = 'Unknown Error';
                            if (xhr.responseJSON && xhr.responseJSON.message) {
                                msg = xhr.responseJSON.message;
                            }
                            alert('Error: ' + msg);
                        }
                    }
                });
            });
        });

        function deleteRecord(id) {
            if (!confirm('{{ __('departments.delete_confirm') }}')) return;
            $.ajax({
                url: '{{ route("departments.destroy") }}',
                type: 'DELETE',
                data: { id },
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                success: function () { $('#departments-table').DataTable().ajax.reload(); },
                error: function (xhr) { alert('Error deleting: ' + xhr.statusText); }
            });
        }
    </script>
@endpush