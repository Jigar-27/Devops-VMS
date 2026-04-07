@extends('layouts.app')

@section('content')

<div class="card" style="overflow: visible;">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">{{ __('users.title_list') }}</h5>

        <div class="d-flex align-items-center gap-2">
            
            {{-- Export Dropdown --}}
            <div class="btn-group">
                <button type="button" class="btn btn-label-secondary dropdown-toggle export-btn" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-share me-1"></i> {{ __('users.export') }}
                </button>
                <ul class="dropdown-menu dropdown-menu-end p-2">
                    <li><a href="javascript:;" class="dropdown-item dt-export-print"><i class="bi bi-printer me-2"></i> {{ __('users.print') }}</a></li>
                    <li><a href="javascript:;" class="dropdown-item dt-export-csv"><i class="bi bi-filetype-csv me-2"></i> {{ __('users.csv') }}</a></li>
                    <li><a href="javascript:;" class="dropdown-item dt-export-excel"><i class="bi bi-file-earmark-spreadsheet me-2"></i> {{ __('users.excel') }}</a></li>
                    <li><a href="javascript:;" class="dropdown-item dt-export-pdf"><i class="bi bi-file-earmark-pdf me-2"></i> {{ __('users.pdf') }}</a></li>
                    <li><a href="javascript:;" class="dropdown-item dt-export-copy"><i class="bi bi-clipboard me-2"></i> {{ __('users.copy') }}</a></li>
                </ul>
            </div>

            {{-- ADD BUTTON (Triggers Offcanvas) --}}
            <button class="btn btn-primary" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasAddUser" aria-controls="offcanvasAddUser">
                <i class="bi bi-plus me-1"></i> {{ __('users.add_new') }}
            </button>
        </div>
    </div>

    <div class="card-datatable table-responsive">
        <table id="users-table" class="table table-hover border-top">
            <thead>
                <tr>
                    <th></th>
                    <th>{{ __('users.name') }}</th>
                    <th>{{ __('users.email') }}</th>
                    <th>{{ __('users.role') }}</th>
                    <th>{{ __('users.permissions') }}</th>
                    <th>{{ __('users.actions') }}</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>

{{-- OFFCANVAS FORM (Right Side Drawer) --}}
<div class="offcanvas offcanvas-end" tabindex="-1" id="offcanvasAddUser" aria-labelledby="offcanvasAddUserLabel">
    <div class="offcanvas-header">
        <h5 id="offcanvasAddUserLabel" class="offcanvas-title">{{ __('users.new') }}</h5>
        <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body mx-0 flex-grow-0">
        <form class="add-new-user pt-0" id="addUserForm">
            @csrf
            
            <div class="mb-3">
                <label class="form-label" for="add-user-name">{{ __('users.name') }}</label>
                <input type="text" class="form-control" id="add-user-name" placeholder="Enter Full Name" name="name" />
                <div class="invalid-feedback" id="error-name"></div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="add-user-email">{{ __('users.email') }}</label>
                <input type="text" class="form-control" id="add-user-email" placeholder="Enter Email" name="email" />
                <div class="invalid-feedback" id="error-email"></div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="add-user-password">{{ __('users.password') }}</label>
                <input type="password" class="form-control" id="add-user-password" name="password" />
                <div class="invalid-feedback" id="error-password"></div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="user-role">{{ __('users.role') }}</label>
                <select id="user-role" class="form-select" name="role_id">
                    <option value="">Select Role</option>
                    @foreach($roles as $role)
                        <option value="{{ $role->id }}">{{ $role->name }}</option>
                    @endforeach
                </select>
                <div class="invalid-feedback" id="error-role_id"></div>
            </div>

            <button type="submit" class="btn btn-primary me-sm-3 me-1 data-submit">{{ __('users.submit') }}</button>
            <button type="reset" class="btn btn-label-secondary" data-bs-dismiss="offcanvas">{{ __('users.cancel') }}</button>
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

    // 1. Helpers
    function initials(name) {
        if(!name) return '';
        return name.split(' ').map(w => w[0]).join('').toUpperCase();
    }
    function badgeClass() {
        const classes = ['bg-label-primary','bg-label-success','bg-label-warning','bg-label-danger','bg-label-secondary'];
        return classes[Math.floor(Math.random() * classes.length)];
    }

    function permissionBadgeClass(permission) {
        if (!permission) return 'bg-label-secondary';

        // Get last word (resource)
        let resource = permission.toLowerCase().trim().split(' ').pop();

        const map = {
            users: 'bg-label-primary',
            roles: 'bg-label-warning',
            permissions: 'bg-label-danger',
            floors: 'bg-label-success',
            departments: 'bg-label-info',
            blocks: 'bg-label-dark',
        };

        return map[resource] || 'bg-label-secondary';
    }
    function formatPermissionLabel(permission) {
        return permission
            .toLowerCase()
            .split(' ')
            .map(word => word.charAt(0).toUpperCase() + word.slice(1))
            .join(' ');
    }

    function roleBadgeClass(role) {
        if (!role) return 'bg-label-secondary';

        const map = {
            'Super Admin': 'bg-label-danger',   // red
            'Data Entry': 'bg-label-primary',   // blue
            'Authorizer': 'bg-label-success',   // green
        };

        return map[role] || 'bg-label-secondary';
    }
    function roleIcon(role) {
        if (role === 'Super Admin') return 'bi-shield-lock';
        if (role === 'Data Entry') return 'bi-journal-text';
        if (role === 'Authorizer') return 'bi-person-check';
        return 'bi-person';
    }


    // 2. DataTable Init
    var table = $('#users-table').DataTable({
        processing: true,
        serverSide: false, // Set to true if doing pagination on server
        ajax: {
            url: '{{ route("users.index") }}',
            dataSrc: 'data'
        },
        buttons: [
            { extend: 'print', className: 'check-print', exportOptions: { columns: [1,2,3] }},
            { extend: 'csv', className: 'check-csv', exportOptions: { columns: [1,2,3] }},
            { extend: 'excel', className: 'check-excel', exportOptions: { columns: [1,2,3] }},
            { extend: 'pdf', className: 'check-pdf', exportOptions: { columns: [1,2,3] }},
            { extend: 'copy', className: 'check-copy', exportOptions: { columns: [1,2,3] }},
        ],
        dom: '<"d-none"B><"row mx-1"<"col-md-3"l><"col-md-9 d-flex justify-content-end"f>>t<"row mx-2"<"col-md-6"i><"col-md-6"p>>',
        language: {
            search: "",
            searchPlaceholder: "Search...",
            paginate: { next: '<i class="bi bi-chevron-right"></i>', previous: '<i class="bi bi-chevron-left"></i>' }
        },
        columns: [
            {
                data: null, orderable: false, searchable: false,
                render: () => '<input class="form-check-input" type="checkbox">'
            },
            {
                data: 'name',
                render: function(data, type) {
                    if (type !== 'display') return data;
                    return `
                        <div class="avatar-wrapper">
                            <div class="avatar me-2">
                                <span class="avatar-initial rounded-circle ${badgeClass()}">${initials(data)}</span>
                            </div>
                            <div><span class="fw-semibold">${data}</span></div>
                        </div>
                    `;
                }
            },
            { data: 'email' },
            {
                data: 'role',
                render: function(role, type) {
                    if (type !== 'display') return role;
                    return `<span class="badge ${roleBadgeClass(role)}">${role}</span>`;
                }
            },
            {
                data: 'permissions',
                orderable: false,
                render: function (data, type) {
                    if (type !== 'display') return data;
                    if (!data) return '';

                    let perms = Array.isArray(data) ? data : data.split(',');

                    return perms.map(p => {
                        let perm = p.trim();
                        return `
                            <span class="badge ${permissionBadgeClass(perm)} me-1 mb-1">
                                ${formatPermissionLabel(perm)}
                            </span>
                        `;
                    }).join('');
                }
            },
            {
                data: 'action',
                orderable: false, searchable: false,
            }
        ]
    });

    // 3. Export Triggers
    $('.dt-export-print').on('mousedown', e => { e.preventDefault(); table.button('.check-print').trigger(); });
    $('.dt-export-csv').on('mousedown', e => { e.preventDefault(); table.button('.check-csv').trigger(); });
    $('.dt-export-excel').on('mousedown', e => { e.preventDefault(); table.button('.check-excel').trigger(); });
    $('.dt-export-pdf').on('mousedown', e => { e.preventDefault(); table.button('.check-pdf').trigger(); });
    $('.dt-export-copy').on('mousedown', e => { e.preventDefault(); table.button('.check-copy').trigger(); });

    // 4. AJAX Form Submission
    $('#addUserForm').on('submit', function(e) {
        e.preventDefault();

        // Clear previous errors
        $('.form-control, .form-select').removeClass('is-invalid');
        $('.invalid-feedback').text('');

        let formData = $(this).serialize();

        $.ajax({
            url: '{{ route("users.store") }}',
            type: 'POST',
            data: formData,
            success: function(response) {
                // Close offcanvas
                const offcanvasEl = document.getElementById('offcanvasAddUser');
                const offcanvas = bootstrap.Offcanvas.getInstance(offcanvasEl);
                offcanvas.hide();

                // Reset form & reload table
                $('#addUserForm')[0].reset();
                table.ajax.reload();
                
                // Optional alert
                // alert(response.success); 
            },
            error: function(xhr) {
                if(xhr.status === 422) {
                    let errors = xhr.responseJSON.errors;
                    $.each(errors, function(key, value) {
                        // Handle role_id specifically if needed, otherwise generic
                        let input = $(`[name="${key}"]`);
                        input.addClass('is-invalid');
                        $(`#error-${key}`).text(value[0]);
                    });
                } else {
                    alert('Something went wrong.');
                }
            }
        });
    });
});

// 5. Delete Function
function deleteUser(id) {
    if (!confirm("{{ __('users.delete_confirm') }}")) return;

    $.ajax({
        url: '{{ route("users.destroy") }}',
        type: 'DELETE',
        data: { id },
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        success: () => $('#users-table').DataTable().ajax.reload()
    });
}
</script>
@endpush