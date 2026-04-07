@extends('layouts.app')

@section('content')
<div class="card">
    <div class="card-header fw-bold">{{ __('dataentry.visitor_action') }}</div>

    <div class="card-body">
        <div class="visitor-actions d-flex flex-column flex-md-row align-items-stretch align-items-md-center justify-content-center gap-2">
            <!-- Create Button -->
            <a href="{{ route('visitor.create') }}" class="btn btn-primary btn-lg visitor-action-btn">
                Create
            </a>

            <!-- Mobile Input -->
            <input type="text"
                   id="mobileInput"
                   class="form-control visitor-input"
                   placeholder="Enter Mobile">

            <!-- Existing Visitor Dropdown -->
            <select id="existingVisitorSelect"
                    class="form-control visitor-input d-none">
                <option value="">Select Visitor</option>
                <option value="new">➕ Create New Visitor</option>
            </select>

            <!-- Scan QR Button -->
            <a href="{{ route('visitor.scan') }}" class="btn btn-warning btn-lg visitor-action-btn">
                Scan QR
            </a>
        </div>
    </div>
</div>
@endsection

@push('styles')
    <style>
        .visitor-actions .visitor-input,
        .visitor-actions .visitor-action-btn {
            width: 100%;
        }

        @media (min-width: 768px) {
            .visitor-actions .visitor-input {
                width: 260px;
            }

            .visitor-actions .visitor-action-btn {
                width: auto;
            }
        }
    </style>
@endpush

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const mobileInput = document.getElementById('mobileInput');
    const visitorSelect = document.getElementById('existingVisitorSelect');

    // Check mobile input on blur
    mobileInput.addEventListener('blur', function () {
        const mobile = this.value.trim();
        if (mobile.length < 8) {
            visitorSelect.classList.add('d-none');
            return;
        }

        fetch(`/visitor/check-mobile/${mobile}`)
            .then(res => res.json())
            .then(data => {
                // Reset dropdown
                visitorSelect.innerHTML = `
                    <option value="">Select Visitor</option>
                    <option value="new">➕ Create New Visitor</option>
                `;

                if (data.length > 0) {
                    data.forEach(visitor => {
                        const option = document.createElement('option');
                        option.value = visitor.id;
                        option.textContent = `${visitor.name} (${visitor.id_type})`;
                        visitorSelect.appendChild(option);
                    });
                    visitorSelect.classList.remove('d-none');
                } else {
                    visitorSelect.classList.add('d-none');
                }
            })
            .catch(err => {
                console.error('Error fetching visitors:', err);
                visitorSelect.classList.add('d-none');
            });
    });

    // Handle dropdown change
    visitorSelect.addEventListener('change', function () {
        const visitorId = this.value;

        if (!visitorId) return; // Nothing selected

        if (visitorId === 'new') {
            window.location.href = '{{ route("visitor.create") }}';
            return;
        }

        // Redirect to visit creation page with visitor ID
        window.location.href = `/visits/create/${visitorId}`;
    });
});
</script>
@endsection
