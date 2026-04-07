@extends('layouts.app')

@section('content')

<div class="card" style="overflow: visible;">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">{{ __('officials.title_list') }}</h5>

        <div class="d-flex align-items-center gap-2">
            {{-- Export --}}
            <div class="btn-group">
                <button type="button" class="btn btn-label-secondary dropdown-toggle export-btn" data-bs-toggle="dropdown">
                    <i class="bi bi-share me-1"></i> {{ __('officials.export') }}
                </button>
                <ul class="dropdown-menu dropdown-menu-end p-2">
                    <li><a href="javascript:;" class="dropdown-item dt-export-print"><i class="bi bi-printer me-2"></i> Print</a></li>
                    <li><a href="javascript:;" class="dropdown-item dt-export-csv"><i class="bi bi-filetype-csv me-2"></i> CSV</a></li>
                    <li><a href="javascript:;" class="dropdown-item dt-export-excel"><i class="bi bi-file-earmark-spreadsheet me-2"></i> Excel</a></li>
                    <li><a href="javascript:;" class="dropdown-item dt-export-pdf"><i class="bi bi-file-earmark-pdf me-2"></i> PDF</a></li>
                    <li><a href="javascript:;" class="dropdown-item dt-export-copy"><i class="bi bi-clipboard me-2"></i> Copy</a></li>
                </ul>
            </div>

            {{-- Add --}}
            <button class="btn btn-primary" data-bs-toggle="offcanvas" data-bs-target="#offcanvasAddOfficial">
                <i class="bi bi-plus me-1"></i> {{ __('officials.add_new') }}
            </button>
        </div>
    </div>

    <div class="card-datatable table-responsive">
        <table id="officials-table" class="table table-hover border-top">
            <thead>
            <tr>
                <th></th>
                <th>{{ __('officials.name') }}</th>
                <th>{{ __('officials.department') }}</th>
                <th>{{ __('officials.email') }}</th>
                <th>{{ __('officials.designation') }}</th>
                <th>{{ __('officials.mobile_no') }}</th>
                <th>{{ __('officials.assistant') }}</th>
                <th>{{ __('officials.actions') }}</th>
            </tr>
            </thead>
        </table>
    </div>
</div>

{{-- Offcanvas --}}
<div class="offcanvas offcanvas-end" tabindex="-1" id="offcanvasAddOfficial">
    <div class="offcanvas-header">
        <h5 class="offcanvas-title">{{ __('officials.new_record') }}</h5>
        <button class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>

    <div class="offcanvas-body">
        <form id="addOfficialForm">
            @csrf
            <div class="mb-3">
                <label class="form-label">{{ __('officials.department') }}</label>
                <select name="department_id" class="select2 form-select">
                    @foreach($departments as $dept)
                        <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                    @endforeach
                </select>
                <div class="invalid-feedback" id="error-department_id"></div>
            </div>

            <div class="mb-3">
                <label class="form-label">{{ __('officials.name') }}</label>
                <input type="text" name="name" class="form-control">
                <div class="invalid-feedback" id="error-name"></div>
            </div>

            <div class="mb-3">
                <label class="form-label">{{ __('officials.email') }}</label>
                <input type="email" name="email" class="form-control">
                <div class="invalid-feedback" id="error-email"></div>
            </div>

            <div class="mb-3">
                <label class="form-label">{{ __('officials.designation') }}</label>
                <input type="text" name="designation" class="form-control">
            </div>

            <div class="mb-3">
                <label class="form-label">{{ __('officials.mobile_no') }}</label>
                <input type="text" name="mobile_no" class="form-control">
            </div>

            <div class="mb-3">
                <label class="form-label">{{ __('officials.assistant') }}</label>
                <select name="assistant_user_id" class="select2 form-select">
                    <option value="">None</option>
                    @foreach($users as $user)
                        <option value="{{ $user->id }}">{{ $user->name }}</option>
                    @endforeach
                </select>
            </div>

            <button class="btn btn-primary">{{ __('officials.submit') }}</button>
            <button class="btn btn-label-secondary" data-bs-dismiss="offcanvas">{{ __('officials.cancel') }}</button>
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
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" />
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

    $('.select2').select2({
        theme: "bootstrap-5",
        dropdownParent: $('#offcanvasAddOfficial'),
        width: '100%'
    });

    let table = $('#officials-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: '{{ route("officials.data") }}',
        dom: '<"row mx-1"<"col-md-3"l><"col-md-9 d-flex justify-content-end"f>>t<"row mx-2"<"col-md-6"i><"col-md-6"p>>',
        buttons: [
            { extend: 'print', className: 'check-print', exportOptions: { columns: ':visible' }},
            { extend: 'csv', className: 'check-csv', exportOptions: { columns: ':visible' }},
            { extend: 'excel', className: 'check-excel', exportOptions: { columns: ':visible' }},
            { extend: 'pdf', className: 'check-pdf', exportOptions: { columns: ':visible' }},
            { extend: 'copy', className: 'check-copy', exportOptions: { columns: ':visible' }},
        ],
        columns: [
            { data: null, orderable: false, render: () => '<input class="form-check-input" type="checkbox">' },
            { data: 'name' },
            { data: 'department_name' },
            { data: 'email' },
            { data: 'designation' },
            { data: 'mobile_no' },
            { data: 'assistant_name' },
            {
                data: 'id',
                orderable: false,
                render: function(id) {
                    let editUrl = `/officials/${id}/edit`;
                    let logUrl = `/activity-logs/officials/${id}`; // Points to global logs
                    
                    return `
                    <div class="d-flex align-items-center">
                        {{-- EDIT --}}
                        <a href="${editUrl}" class="btn-icon me-1"><i class="bi bi-pencil"></i></a>
                        
                        {{-- DELETE --}}
                        <a href="javascript:;" onclick="deleteOfficial(${id})" class="btn-icon text-danger me-1">
                            <i class="bi bi-trash"></i>
                        </a>

                        {{-- HISTORY --}}
                        <a href="${logUrl}" class="btn-icon text-info" title="Activity Logs">
                            <i class="bi bi-clock-history"></i>
                        </a>
                    </div>`;
                }
            }
        ]
    });

    // Link Export Buttons
    $('.dt-export-print').on('mousedown', e => { e.preventDefault(); table.button('.check-print').trigger(); });
    $('.dt-export-csv').on('mousedown', e => { e.preventDefault(); table.button('.check-csv').trigger(); });
    $('.dt-export-excel').on('mousedown', e => { e.preventDefault(); table.button('.check-excel').trigger(); });
    $('.dt-export-pdf').on('mousedown', e => { e.preventDefault(); table.button('.check-pdf').trigger(); });
    $('.dt-export-copy').on('mousedown', e => { e.preventDefault(); table.button('.check-copy').trigger(); });

    $('#addOfficialForm').submit(function(e){
        e.preventDefault();

        $('.form-control, .form-select').removeClass('is-invalid');

        $.post('{{ route("officials.store") }}', $(this).serialize())
            .done(() => {
                bootstrap.Offcanvas.getInstance('#offcanvasAddOfficial').hide();
                $('#addOfficialForm')[0].reset();
                $('.select2').val(null).trigger('change');
                table.ajax.reload();
            })
            .fail(xhr => {
                if(xhr.status === 422){
                    $.each(xhr.responseJSON.errors, (k,v)=>{
                        $('[name="'+k+'"]').addClass('is-invalid');
                        $('#error-'+k).text(v[0]).show();
                    });
                }
            });
    });
});

function deleteOfficial(id){
    if(!confirm('Delete this official?')) return;
    $.ajax({
        url: '{{ route("officials.destroy") }}',
        type: 'DELETE',
        data: {id},
        headers: {'X-CSRF-TOKEN':'{{ csrf_token() }}'},
        success: () => $('#officials-table').DataTable().ajax.reload()
    });
}
</script>
@endpush