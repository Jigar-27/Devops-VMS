@extends('layouts.app')

@section('content')

    <div class="card" style="overflow: visible;">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">{{ __('blocks.title_list') }}</h5>
            <div class="d-flex align-items-center gap-2">

                {{-- Export --}}
                <div class="btn-group">
                    <button type="button" class="btn btn-label-secondary dropdown-toggle export-btn"
                        data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-share me-1"></i> {{ __('blocks.export') }}
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end p-2">
                        <li><a href="javascript:;" class="dropdown-item dt-export-print"><i class="bi bi-printer me-2"></i>
                                {{ __('blocks.print') }}</a></li>
                        <li><a href="javascript:;" class="dropdown-item dt-export-csv"><i
                                    class="bi bi-filetype-csv me-2"></i> {{ __('blocks.csv') }}</a></li>
                        <li><a href="javascript:;" class="dropdown-item dt-export-excel"><i
                                    class="bi bi-file-earmark-spreadsheet me-2"></i> {{ __('blocks.excel') }}</a></li>
                        <li><a href="javascript:;" class="dropdown-item dt-export-pdf"><i
                                    class="bi bi-file-earmark-pdf me-2"></i> {{ __('blocks.pdf') }}</a></li>
                        <li><a href="javascript:;" class="dropdown-item dt-export-copy"><i class="bi bi-clipboard me-2"></i>
                                {{ __('blocks.copy') }}</a></li>
                    </ul>
                </div>

                {{-- Add --}}
                <button class="btn btn-primary" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasAddBlock"
                    aria-controls="offcanvasAddBlock">
                    <i class="bi bi-plus me-1"></i> {{ __('blocks.add_new') }}
                </button>
            </div>
        </div>

        <div class="card-datatable table-responsive">
            <table id="blocks-table" class="table table-hover border-top">
                <thead>
                    <tr>
                        <th></th>
                        <th>{{ __('blocks.name') }}</th>
                        <th>{{ __('blocks.building') }}</th>
                        <th>{{ __('blocks.created_by') }}</th>
                        <th>{{ __('blocks.updated_by') }}</th>
                        <th>{{ __('blocks.created_at') }}</th>
                        <th>{{ __('blocks.actions') }}</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    {{-- Offcanvas --}}
    <div class="offcanvas offcanvas-end" tabindex="-1" id="offcanvasAddBlock" aria-labelledby="offcanvasAddBlockLabel">
        <div class="offcanvas-header">
            <h5 id="offcanvasAddBlockLabel" class="offcanvas-title">{{ __('blocks.add_new') }}</h5>
            <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body mx-0 flex-grow-0">
            <form class="add-new-record pt-0" id="addNewBlockForm">
                @csrf

                <div class="mb-3">
                    <label class="form-label" for="add-block-name">{{ __('blocks.name') }}</label>
                    <input type="text" class="form-control" id="add-block-name" placeholder="Enter Block name"
                        name="name" />
                    <div class="invalid-feedback" id="error-name"></div>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="building-select">{{ __('blocks.building') }}</label>
                    <select class="form-select select2" id="building-select" name="building_id[]" multiple="multiple">
                        @foreach ($buildings as $building)
                            <option value="{{ $building->id }}">{{ $building->name }}</option>
                        @endforeach
                    </select>
                    <div class="invalid-feedback" id="error-building_id"></div>
                </div>

                <button type="submit" class="btn btn-primary me-sm-3 me-1 data-submit">{{ __('blocks.submit') }}</button>
                <button type="reset" class="btn btn-label-secondary"
                    data-bs-dismiss="offcanvas">{{ __('blocks.cancel') }}</button>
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

            // Init Select2
            $('#building-select').select2({
                theme: "bootstrap-5",
                width: '100%',
                placeholder: "Select Buildings",
                dropdownParent: $('#offcanvasAddBlock'),
                closeOnSelect: false
            });

            // Helpers
            function getRandomBadgeClass() {
                const classes = ['bg-label-primary', 'bg-label-success', 'bg-label-warning', 'bg-label-danger', 'bg-label-secondary'];
                return classes[Math.floor(Math.random() * classes.length)];
            }
            function getInitials(name) {
                if (!name) return '';
                return name.match(/(\b\S)?/g).join("").match(/(^\S|\S$)?/g).join("").toUpperCase();
            }

            // DataTable
            var table = $('#blocks-table').DataTable({
                processing: true,
                serverSide: false,
                ajax: {
                    url: '{{ route("blocks.data") }}',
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
                            return `<div class="avatar-wrapper"><div class="avatar me-2"><span class="avatar-initial rounded-circle ${colorClass}">${initials}</span></div><div class="user-name"><span class="name-text text-truncate">${data}</span></div></div>`;
                        }
                    },
                    { data: 'building_name' },
                    { data: 'created_by_name' },
                    { data: 'updated_by_name' },
                    {
                        data: 'created_at',
                        render: function (data) { return data ? new Date(data).toLocaleDateString() : ''; }
                    },
                    {
                        data: 'id', orderable: false, searchable: false,
                        render: function (id) {
                            let editUrl = `/blocks/${id}/edit`;
                            let logUrl = `/activity-logs/blocks/${id}`;

                            return `
                        <div class="d-flex align-items-center">
                            <a href="${editUrl}" class="btn-icon me-1"><i class="bi bi-pencil"></i></a>
                            <a href="javascript:;" onclick="deleteBlock(${id})" class="btn-icon text-danger me-1"><i class="bi bi-trash"></i></a>
                            <a href="${logUrl}" class="btn-icon text-info" title="Activity Logs"><i class="bi bi-clock-history"></i></a>
                        </div>`;
                        }
                    }
                ]
            });

            // Exports
            $('.dt-export-print').on('mousedown', function (e) { e.preventDefault(); table.button('.check-print').trigger(); });
            $('.dt-export-csv').on('mousedown', function (e) { e.preventDefault(); table.button('.check-csv').trigger(); });
            $('.dt-export-excel').on('mousedown', function (e) { e.preventDefault(); table.button('.check-excel').trigger(); });
            $('.dt-export-pdf').on('mousedown', function (e) { e.preventDefault(); table.button('.check-pdf').trigger(); });
            $('.dt-export-copy').on('mousedown', function (e) { e.preventDefault(); table.button('.check-copy').trigger(); });

            // AJAX Form
            $('#addNewBlockForm').on('submit', function (e) {
                e.preventDefault();
                $('.form-control, .form-select').removeClass('is-invalid');
                $('.invalid-feedback').text('');

                let formData = $(this).serialize();

                $.ajax({
                    url: '{{ route("blocks.store") }}',
                    type: 'POST',
                    data: formData,
                    success: function (response) {
                        const offcanvasEl = document.getElementById('offcanvasAddBlock');
                        let offcanvas = bootstrap.Offcanvas.getInstance(offcanvasEl);
                        if (!offcanvas) {
                            offcanvas = new bootstrap.Offcanvas(offcanvasEl);
                        }
                        offcanvas.hide();


                        $('#addNewBlockForm')[0].reset();
                        $('#building-select').val(null).trigger('change');
                        table.ajax.reload();
                    },
                    error: function (xhr) {
                        if (xhr.status === 422) {
                            let errors = xhr.responseJSON.errors;
                            if (errors.name) {
                                $('#add-block-name').addClass('is-invalid');
                                $('#error-name').text(errors.name[0]);
                            }
                            if (errors.building_id) {
                                $('#building-select').addClass('is-invalid');
                                $('#error-building_id').text(errors.building_id[0]);
                            }
                        }
                    }
                });
            });
        });

        function deleteBlock(id) {
            if (!confirm('{{ __('blocks.delete_confirm') }}')) return;
            $.ajax({
                url: '{{ route("blocks.destroy") }}',
                type: 'DELETE',
                data: { id },
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                success: function () { $('#blocks-table').DataTable().ajax.reload(); }
            });
        }
    </script>
@endpush