@extends('layouts.app')

@section('content')
    <div class="card">
        <div class="card-header fw-bold">{{ __('visitors.visitors') }}</div>

        <div class="card-datatable table-responsive">
            <table id="visitors-table" class="table table-hover border-top">
                <thead>
                    <tr>
                        <th>{{ __('visitors.name') }}</th>
                        <th>{{ __('visitors.mobile') }}</th>
                        <th>{{ __('visitors.gender') }}</th>
                        <th>{{ __('visitors.created_at') }}</th>
                        <th>{{ __('visitors.more') }}</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    {{-- Modal for more details --}}
    <div class="modal fade" id="visitorDetailsModal" tabindex="-1" aria-labelledby="visitorDetailsLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="visitorDetailsLabel">{{ __('visitors.visitor_details') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="visitorDetailsBody">
                    <!-- Will be filled dynamically -->
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function () {

            const table = $('#visitors-table').DataTable({
                processing: true,
                ajax: {
                    url: '{{ route("visitor.data") }}',
                    dataSrc: 'data'
                },
                columns: [
                    { data: 'name' },
                    { data: 'mobile' },
                    { data: 'gender' },
                    { data: 'created_at' },
                    {
                        data: null,
                        orderable: false,
                        searchable: false,
                        render: function (rowData) {
                            return `
                                        <div class="dropdown">
                                            <a class="btn btn-sm btn-light" href="#" role="button" id="dropdown${rowData.id}" data-bs-toggle="dropdown" aria-expanded="false">
                                                <i class="bi bi-three-dots-vertical"></i>
                                            </a>
                                            <ul class="dropdown-menu" aria-labelledby="dropdown${rowData.id}">
                                                <li>
                                                    <a class="dropdown-item view-details" href="#" 
                                                    data-id="${rowData.id}"
                                                    data-name="${rowData.name}"
                                                    data-mobile="${rowData.mobile}"
                                                    data-gender="${rowData.gender}"
                                                    data-age="${rowData.age}"
                                                    data-address="${rowData.address}"
                                                    data-created_at="${rowData.created_at}"
                                                    data-updated_at="${rowData.updated_at}">
                                                    {{ __('visitors.view_details') }}
                                                    </a>
                                                </li>
                                            </ul>
                                        </div>
                                    `;
                        }
                    }
                ],
                order: [[3, 'desc']],
                language: {
                    searchPlaceholder: 'Search visitors...',
                    paginate: {
                        next: '<i class="bi bi-chevron-right"></i>',
                        previous: '<i class="bi bi-chevron-left"></i>'
                    }
                }
            });

            // Handle view details click
            $('#visitors-table').on('click', '.view-details', function (e) {
                e.preventDefault();

                const visitor = $(this).data();

                // Build full details list WITHOUT password
                const html = `
                <ul class="list-group list-group-flush">
                    <li class="list-group-item"><strong>{{ __('visitors.name') }}:</strong> ${visitor.name}</li>
                    <li class="list-group-item"><strong>{{ __('visitors.mobile') }}:</strong> ${visitor.mobile}</li>
                    <li class="list-group-item"><strong>{{ __('visitors.gender') }}:</strong> ${visitor.gender}</li>
                    <li class="list-group-item"><strong>{{ __('visitors.age') }}:</strong> ${visitor.age}</li>
                    <li class="list-group-item"><strong>{{ __('visitors.address') }}:</strong> ${visitor.address}</li>
                    <li class="list-group-item"><strong>{{ __('visitors.created_at') }}:</strong> ${visitor.created_at}</li>
                    <li class="list-group-item"><strong>{{ __('visitors.updated_at') }}:</strong> ${visitor.updated_at}</li>
                </ul>
            `;

                $('#visitorDetailsBody').html(html);
                new bootstrap.Modal(document.getElementById('visitorDetailsModal')).show();
            });

        });
    </script>
@endpush