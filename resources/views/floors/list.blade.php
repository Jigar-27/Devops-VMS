@extends('layouts.app')

@section('content')

    <div class="card" style="overflow: visible;">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">{{ __('floors.title_list') }}</h5>
            <div class="d-flex align-items-center gap-2">

                <div class="btn-group">
                    <button type="button" class="btn btn-label-secondary dropdown-toggle export-btn"
                        data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-share me-1"></i> {{ __('floors.export') }}
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end p-2">
                        <li><a href="javascript:;" class="dropdown-item dt-export-print"><i class="bi bi-printer me-2"></i>
                                {{ __('floors.print') }}</a></li>
                        <li><a href="javascript:;" class="dropdown-item dt-export-csv"><i
                                    class="bi bi-filetype-csv me-2"></i> {{ __('floors.csv') }}</a></li>
                        <li><a href="javascript:;" class="dropdown-item dt-export-excel"><i
                                    class="bi bi-file-earmark-spreadsheet me-2"></i> {{ __('floors.excel') }}</a></li>
                        <li><a href="javascript:;" class="dropdown-item dt-export-pdf"><i
                                    class="bi bi-file-earmark-pdf me-2"></i> {{ __('floors.pdf') }}</a></li>
                        <li><a href="javascript:;" class="dropdown-item dt-export-copy"><i class="bi bi-clipboard me-2"></i>
                                {{ __('floors.copy') }}</a></li>
                    </ul>
                </div>

                <button class="btn btn-primary" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasAddFloor"
                    aria-controls="offcanvasAddFloor">
                    <i class="bi bi-plus me-1"></i> {{ __('floors.add_new') }}
                </button>
            </div>
        </div>

        <div class="card-datatable table-responsive">
            <table id="floors-table" class="table table-hover border-top">
                <thead>
                    <tr>
                        <th></th>
                        <th>{{ __('floors.name') }}</th>
                        <th>{{ __('floors.block') }}</th>
                        <th>{{ __('floors.created_by') }}</th>
                        <th>{{ __('floors.updated_by') }}</th>
                        <th>{{ __('floors.created_at') }}</th>
                        <th>{{ __('floors.actions') }}</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    <div class="offcanvas offcanvas-end" tabindex="-1" id="offcanvasAddFloor" aria-labelledby="offcanvasAddFloorLabel">
        <div class="offcanvas-header">
            <h5 id="offcanvasAddFloorLabel" class="offcanvas-title">{{ __('floors.new_record') }}</h5>
            <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body mx-0 flex-grow-0">
            <form class="add-new-record pt-0" id="addNewFloorForm">
                @csrf

                <div class="mb-3">
                    <label class="form-label" for="add-floor-name">{{ __('floors.name') }}</label>
                    <input type="text" class="form-control" id="add-floor-name" placeholder="Enter Floor name"
                        name="name" />
                    <div class="invalid-feedback" id="error-name"></div>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="block-select">{{ __('floors.block') }}</label>
                    <select class="form-select" id="block-select" name="block_id">
                        <option value="" selected disabled>Select Block</option>
                        @foreach ($blocks as $block)
                            {{-- Display format: "Block Name (Building Name)" --}}
                            <option value="{{ $block->id }}">
                                {{ $block->name }} ({{ $block->buildings->pluck('name')->join(', ') ?? 'No Building' }})
                            </option>
                        @endforeach
                    </select>
                    <div class="invalid-feedback" id="error-block_id"></div>
                </div>

                <button type="submit" class="btn btn-primary me-sm-3 me-1 data-submit">{{ __('floors.submit') }}</button>
                <button type="reset" class="btn btn-label-secondary"
                    data-bs-dismiss="offcanvas">{{ __('floors.cancel') }}</button>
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

            // -- 1. Helper Functions --
            function getRandomBadgeClass() {
                const classes = ['bg-label-primary', 'bg-label-success', 'bg-label-warning', 'bg-label-danger', 'bg-label-secondary'];
                return classes[Math.floor(Math.random() * classes.length)];
            }

            function getInitials(name) {
                if (!name) return '';
                return name.match(/(\b\S)?/g).join("").match(/(^\S|\S$)?/g).join("").toUpperCase();
            }

            // -- 2. Initialize DataTable --
            var table = $('#floors-table').DataTable({
                processing: true,
                serverSide: false, // Set to true if you are handling pagination in controller
                ajax: {
                    url: '{{ route("floors.data") }}',
                    dataSrc: 'data'
                },
                buttons: [
                    { extend: 'print', className: 'check-print', exportOptions: { columns: [1, 2] } },
                    { extend: 'csv', className: 'check-csv', exportOptions: { columns: [1, 2] } },
                    { extend: 'excel', className: 'check-excel', exportOptions: { columns: [1, 2] } },
                    { extend: 'pdf', className: 'check-pdf', exportOptions: { columns: [1, 2] } },
                    { extend: 'copy', className: 'check-copy', exportOptions: { columns: [1, 2] } }
                ],
                dom: '<"d-none"B><"row mx-1"<"col-sm-12 col-md-3" l><"col-sm-12 col-md-9" f>>t<"row mx-2"<"col-sm-12 col-md-6" i><"col-sm-12 col-md-6" p>>',
                language: {
                    search: "",
                    searchPlaceholder: "Search...",
                    paginate: { next: '<i class="bi bi-chevron-right"></i>', previous: '<i class="bi bi-chevron-left"></i>' }
                },
                columns: [
                    {
                        data: null, orderable: false, searchable: false,
                        render: function () { return '<input class="form-check-input" type="checkbox">'; }
                    },
                    {
                        data: 'name',
                        render: function (data, type, row) {
                            const initials = getInitials(data);
                            const colorClass = getRandomBadgeClass();
                            return `<div class="avatar-wrapper"><div class="avatar me-2"><span class="avatar-initial rounded-circle ${colorClass}">${initials}</span></div><div class="user-name"><span class="name-text text-truncate">${data}</span><small class="email-text">Floor Manager</small></div></div>`;
                        }
                    },
                    { data: 'block_name' },
                    { data: 'created_by_name' },
                    { data: 'updated_by_name' },
                    {
                        data: 'created_at',
                        render: function (data) { return data ? new Date(data).toLocaleDateString() : ''; }
                    },
                    // Inside your existing columns definition:
                    {
                        data: 'id', orderable: false, searchable: false,
                        render: function (id) {
                            let editUrl = `/floors/${id}/edit`;
                            let logUrl = `/activity-logs/floors/${id}`; // Link to global logs

                            return `
                                    <div class="d-flex align-items-center">
                                        {{-- Edit --}}
                                        <a href="${editUrl}" class="btn-icon me-1"><i class="bi bi-pencil"></i></a>

                                        {{-- Delete --}}
                                        <a href="javascript:;" onclick="deletePermission(${id})" class="btn-icon text-danger me-1">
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

            // -- 3. Dropdown Exports --
            $('.dt-export-print').on('mousedown', function (e) { e.preventDefault(); table.button('.check-print').trigger(); });
            $('.dt-export-csv').on('mousedown', function (e) { e.preventDefault(); table.button('.check-csv').trigger(); });
            $('.dt-export-excel').on('mousedown', function (e) { e.preventDefault(); table.button('.check-excel').trigger(); });
            $('.dt-export-pdf').on('mousedown', function (e) { e.preventDefault(); table.button('.check-pdf').trigger(); });
            $('.dt-export-copy').on('mousedown', function (e) { e.preventDefault(); table.button('.check-copy').trigger(); });


            // -- 4. AJAX Form Submission (Create Record) --
            $('#addNewFloorForm').on('submit', function (e) {
                e.preventDefault();

                // Clear previous errors (targeting both inputs and selects)
                $('.form-control, .form-select').removeClass('is-invalid');
                $('.invalid-feedback').text('');

                let formData = $(this).serialize();

                $.ajax({
                    url: '{{ route("floors.store") }}',
                    type: 'POST',
                    data: formData,
                    success: function (response) {
                        // 1. Hide Offcanvas
                        const offcanvasEl = document.getElementById('offcanvasAddFloor');
                        const offcanvas = bootstrap.Offcanvas.getInstance(offcanvasEl);
                        offcanvas.hide();

                        // 2. Reset Form
                        $('#addNewFloorForm')[0].reset();

                        // 3. Reload DataTable
                        table.ajax.reload();

                        // 4. Show success alert (Optional)
                        alert(response.success || 'Record added successfully!');
                    },
                    error: function (xhr) {
                        if (xhr.status === 422) {
                            // Validation Errors
                            let errors = xhr.responseJSON.errors;

                            if (errors.name) {
                                $('#add-floor-name').addClass('is-invalid');
                                $('#error-name').text(errors.name[0]);
                            }

                            // MODIFIED: Updated error handling for Select dropdown
                            if (errors.block_id) {
                                $('#block-select').addClass('is-invalid');
                                $('#error-block_id').text(errors.block_id[0]);
                            }
                        } else {
                            alert('Something went wrong. Please try again.');
                        }
                    }
                });
            });
        });

        // Delete Function
        function deletePermission(id) {
            if (!confirm('{{ __('floors.delete_confirm') }}')) return;
            $.ajax({
                url: '{{ route("floors.destroy") }}',
                type: 'DELETE',
                data: { id },
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                success: function () { $('#floors-table').DataTable().ajax.reload(); }
            });
        }
    </script>
@endpush