@extends('layouts.app')

{{-- 1. FETCH DATA DIRECTLY --}}
@php
    $pages = \App\Models\Page::orderBy('created_at', 'desc')->get();
    $user = auth()->user();

    $isWebAdmin = auth()->guard('web')->check() 
        && auth()->user()->hasAnyRole(['SUPER_ADMIN', 'ADMIN']);
@endphp

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <h4 class="fw-bold py-3 mb-4">
        <span class="text-muted fw-light">{{__('sidebar.system')}} /</span> {{__('sidebar.settings')}}
    </h4>

    <div class="row">
        {{-- ========================================== --}}
        {{-- BLOCK 1: GENERAL SETTINGS (Language)       --}}
        {{-- ========================================== --}}
        <div class="col-md-12">
            <div class="card mb-4">
                <div class="card-header border-bottom mb-3">
                        <h5 class="mb-0">{{__('sidebar.General_Settings')}}</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label d-block">
                                <i class="bx bx-globe me-1"></i> {{__('sidebar.Language')}}
                            </label>

                            <div class="dropdown">
                                <button class="btn btn-outline-secondary dropdown-toggle w-100 text-start" type="button"
                                    data-bs-toggle="dropdown" aria-expanded="false">
                                    {{ app()->getLocale() === 'en' ? 'English' : (app()->getLocale() === 'hi' ? 'हिन्दी' : 'ગુજરાતી') }}
                                </button>

                                <ul class="dropdown-menu w-100">
                                    <li>
                                        <a class="dropdown-item {{ app()->getLocale() === 'en' ? 'active' : '' }}"
                                            href="{{ route('language.change', 'en') }}">
                                            English
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item {{ app()->getLocale() === 'hi' ? 'active' : '' }}"
                                            href="{{ route('language.change', 'hi') }}">
                                            हिन्दी
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item {{ app()->getLocale() === 'gu' ? 'active' : '' }}"
                                            href="{{ route('language.change', 'gu') }}">
                                            ગુજરાતી
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @if($isWebAdmin)
            {{-- ========================================== --}}
            {{-- BLOCK 2: CUSTOM PAGES (List)               --}}
            {{-- ========================================== --}}
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header border-bottom d-flex justify-content-between align-items-center mb-3">
                        <h5 class="mb-0">{{ __('sidebar.Custom_Pages') }}</h5>
                        
                        {{-- Create Button --}}
                        <a href="{{ route('pages.create') }}" class="btn btn-primary btn-sm">
                            <i class="bx bx-plus me-1"></i> {{ __('sidebar.Create_New') }}
                        </a>
                    </div>

                    <div class="card-body p-0"> 
                        <div class="table-responsive text-nowrap">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>{{ __('sidebar.Title') }}</th>
                                        <th class="text-end">{{ __('sidebar.Actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="table-border-bottom-0">
                                    @if($pages->count() > 0)
                                        @foreach($pages as $page)
                                            <tr>
                                                <td>
                                                    <a href="{{ route('pages.show', $page->slug) }}" class="fw-semibold text-body">
                                                        {{ $page->title }}
                                                    </a>
                                                    <div class="small text-muted" style="font-size: 0.75rem;">
                                                        /{{ $page->slug }}
                                                    </div>
                                                </td>
                                                <td class="text-end">
                                                    <a href="{{ route('pages.edit', $page->id) }}" class="btn btn-icon btn-outline-secondary btn-sm" title="Edit">
                                                        <span class="bx bx-edit-alt"></span>
                                                    </a>
                                                </td>
                                            </tr>
                                        @endforeach
                                    @else
                                        <tr>
                                            <td colspan="2" class="text-center text-muted py-4">
                                                No pages created yet.
                                            </td>
                                        </tr>
                                    @endif
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            {{-- ========================================== --}}
            {{-- BLOCK 3: ACTIVITY LOGS                     --}}
            {{-- ========================================== --}}
            <div class="col-md-12 mt-4">
                <div class="card">
                    <div class="card-header border-bottom d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">{{ __('sidebar.Activity_Logs') }}</h5>

                        <div class="d-flex gap-2">
                            <select id="activityFilter" class="form-select form-select-sm">
                                <option value="">{{ __('sidebar.All_Priorities') }}</option>
                                <option value="Critical">Critical</option>
                                <option value="High">High</option>
                                <option value="Medium">Medium</option>
                                <option value="Low">Low</option>
                            </select>
                        </div>
                    </div>

                    <div class="card-body p-0">
                        <div class="table-responsive text-nowrap">
                            <table id="activityTable" class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>{{ __('sidebar.User') }}</th>
                                        <th>{{ __('sidebar.Operation') }}</th>
                                        <th>{{ __('sidebar.Priority') }}</th>
                                        <th>{{ __('sidebar.Time') }}</th>
                                    </tr>
                                </thead>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        @endif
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
$(document).ready(function() {
    var table = $('#activityTable').DataTable({
        processing: true,
        serverSide: true, // MUST be true for your controller logic
        ajax: {
            url: "{{ route('activity.logs.data') }}",
            data: function (d) {
                d.priority = $('#activityFilter').val();
            },
        },
        // Standard buttons and dom setup...
        dom: '<"row mx-1"<"col-md-3"l><"col-md-9 d-flex justify-content-end align-items-center gap-2"Bf>>t<"row mx-2"<"col-md-6"i><"col-md-6"p>>',
        buttons: [{
            extend: 'collection',
            className: 'btn btn-label-primary btn-sm dropdown-toggle me-2',
            text: '<i class="bi bi-download me-1"></i> {{ __('sidebar.export') }}',
            buttons: ['print', 'csv', 'excel', 'pdf', 'copy']
        }],
        columns: [
            {
                data: 'user_name',
                name: 'user_name', 
                render: function(data, type) {
                    if (type !== 'display') return data;
                    let initials = data ? data.split(' ').map(n => n[0]).join('').toUpperCase() : 'S';
                    return `
                        <div class="d-flex align-items-center">
                            <div class="avatar avatar-sm me-2">
                                <span class="avatar-initial rounded-circle bg-label-primary">${initials}</span>
                            </div>
                            <span class="fw-bold">${data ?? 'System'}</span>
                        </div>`;
                }
            },

            {
                data: 'description',
                name: 'description' 
            },

            {
                data: 'priority',
                name: 'priority', 
                render: function(data) {
                    let badge = 'bg-label-secondary';
                    let p = data ? data.toLowerCase() : 'low';
                    if (p === 'critical') badge = 'bg-label-danger';
                    else if (p === 'high') badge = 'bg-label-warning';
                    else if (p === 'medium') badge = 'bg-label-info';
                    else if (p === 'low') badge = 'bg-label-success';
                    return `<span class="badge ${badge} text-capitalize">${data ?? 'Low'}</span>`;
                }
            },

            {
                data: 'created_at',
                name: 'created_at' 
            }
        ]
    });

    $('#activityFilter').on('change', function() {
        table.ajax.reload();
    });
});
</script>
@endpush

