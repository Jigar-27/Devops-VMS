@extends('layouts.app')

@section('content')
<div class="card" style="overflow: visible;">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">{{ __('roles.role_management') }}</h5>

        <div class="d-flex align-items-center gap-2">
            {{-- Export Dropdown --}}
            <div class="btn-group">
                <button type="button" class="btn btn-label-secondary dropdown-toggle export-btn" data-bs-toggle="dropdown"
                    aria-expanded="false">
                    <i class="bi bi-share me-1"></i> {{ __('roles.export') }}
                </button>
                <ul class="dropdown-menu dropdown-menu-end p-2">
                    <li><a href="javascript:;" class="dropdown-item dt-export-print"><i class="bi bi-printer me-2"></i> Print</a></li>
                    <li><a href="javascript:;" class="dropdown-item dt-export-csv"><i class="bi bi-filetype-csv me-2"></i> CSV</a></li>
                    <li><a href="javascript:;" class="dropdown-item dt-export-excel"><i
                                class="bi bi-file-earmark-spreadsheet me-2"></i> Excel</a></li>
                    <li><a href="javascript:;" class="dropdown-item dt-export-pdf"><i class="bi bi-file-earmark-pdf me-2"></i> PDF</a></li>
                    <li><a href="javascript:;" class="dropdown-item dt-export-copy"><i class="bi bi-clipboard me-2"></i> Copy</a></li>
                </ul>
            </div>

            {{-- Add Role Button (Redirect) --}}
            <form action="{{ route('roles.create') }}" method="GET" class="d-inline">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-plus me-1"></i> {{ __('roles.add_new') }}
                </button>
            </form>
        </div>
    </div>

    <div class="card-datatable table-responsive">
        <table id="roles-table" class="table table-hover border-top">
            <thead>
                <tr>
                    <th></th>
                    <th>{{ __('roles.name') }}</th>
                    <th>{{ __('roles.permissions') }}</th>
                    <th>{{ __('roles.created_at') }}</th>
                    <th>{{ __('roles.actions') }}</th>
                </tr>
            </thead>
        </table>
    </div>
</div>
@endsection

@push('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.bootstrap5.min.css">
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

    // Permission badge color helper
    function permissionBadgeClass(permission) {
        if (!permission) return 'bg-label-secondary';
        let perm = permission.toLowerCase().trim();

        if (perm.includes('permission')) return 'bg-label-danger';
        if (perm.includes('role'))       return 'bg-label-warning';
        if (perm.includes('user'))       return 'bg-label-primary';
        if (perm.includes('building'))   return 'bg-label-secondary';
        if (perm.includes('block'))      return 'bg-label-dark';
        if (perm.includes('floor'))      return 'bg-label-success';
        if (perm.includes('department')) return 'bg-label-info';
        return 'bg-label-secondary';
    }

    // Initialize DataTable
    var table = $('#roles-table').DataTable({
        processing: true,
        serverSide: false,
        ajax: '{{ route("roles.index") }}',
        buttons: [
            { extend: 'print', className: 'check-print', exportOptions: { columns: [1, 2, 3] } },
            { extend: 'csv', className: 'check-csv', exportOptions: { columns: [1, 2, 3] } },
            { extend: 'excel', className: 'check-excel', exportOptions: { columns: [1, 2, 3] } },
            { extend: 'pdf', className: 'check-pdf', exportOptions: { columns: [1, 2, 3] } },
            { extend: 'copy', className: 'check-copy', exportOptions: { columns: [1, 2, 3] } },
        ],
        dom: '<"d-none"B><"row mx-1"<"col-md-3"l><"col-md-9 d-flex justify-content-end"f>>t<"row mx-2"<"col-md-6"i><"col-md-6"p>>',
        columns: [
            {
                data: null,
                orderable: false,
                searchable: false,
                render: () => '<input class="form-check-input" type="checkbox">'
            },
            {
                data: 'name',
                render: function(data, type) {
                    if (type !== 'display') return data;
                    return `
                        <div class="avatar-wrapper">
                            <div><span class="fw-semibold">${data}</span></div>
                        </div>
                    `;
                }
            },
            {
                data: 'permissions',
                orderable: false,
                render: function(data, type) {
                    if (type !== 'display' || !data) return data;

                    let perms = Array.isArray(data) ? data : data.split(', ');

                    return perms.map(p =>
                        `<span class="badge ${permissionBadgeClass(p)} me-1 mb-1">
                            ${p.toUpperCase()}
                        </span>`
                    ).join('');
                }
            },
            { data: 'created_at' },
            { data: 'action', orderable: false, searchable: false }
        ],
        language: {
            searchPlaceholder: "Search Roles..."
        }
    });

    // Export dropdown triggers
    $('.dt-export-print').on('mousedown', e => { e.preventDefault(); table.button('.check-print').trigger(); });
    $('.dt-export-csv').on('mousedown', e => { e.preventDefault(); table.button('.check-csv').trigger(); });
    $('.dt-export-excel').on('mousedown', e => { e.preventDefault(); table.button('.check-excel').trigger(); });
    $('.dt-export-pdf').on('mousedown', e => { e.preventDefault(); table.button('.check-pdf').trigger(); });
    $('.dt-export-copy').on('mousedown', e => { e.preventDefault(); table.button('.check-copy').trigger(); });
});

// Delete Role
function deleteRole(id) {
    if (!confirm("Are you sure?")) return;

    let url = '{{ route("roles.destroy", ":id") }}'.replace(':id', id);

    $.ajax({
        url: url,
        type: 'DELETE',
        data: { _token: '{{ csrf_token() }}' },
        success: () => $('#roles-table').DataTable().ajax.reload()
    });
}
</script>
@endpush
