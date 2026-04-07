@extends('layouts.app')

@section('content')

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-10">

                <div class="card shadow">
                    <div class="card-header fw-bold">
                        {{ __('dataentry.Visitor_Entry_Form') }}
                    </div>

                    <div class="card-body">

                        @if(session('success'))
                            <div class="alert alert-success">
                                {{ session('success') }}
                            </div>
                        @endif

                        {{-- @if ($errors->any()) ... @endif --}}

                        <form id="visitorForm" method="POST" action="{{ route('visitor.store') }}">
                            @csrf

                            <div class="row g-3">

                                <div class="col-md-6">
                                    <label class="form-label">{{ __('dataentry.full_name') }}</label>
                                    <input type="text" name="name" class="form-control">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">{{ __('dataentry.mobile_number') }}</label>
                                    <input type="text" name="mobile" class="form-control" maxlength="10">
                                </div>

                                <div class="col-md-6 d-none" id="existingVisitorsBox">
                                    <label class="form-label text-primary">Found Existing Visitor?</label>
                                    <select class="form-control border-primary" id="existingVisitorSelect">
                                        <option value="">Select Visitor</option>
                                        <option value="new">➕ Create New Visitor</option>
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">{{ __('dataentry.document_type') }}</label>
                                    <select name="document_id" id="document_id" class="form-control">
                                        <option value="">Select Document</option>
                                        @foreach($documents as $doc)
                                            <option value="{{ $doc->id }}">{{ $doc->document_type }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">{{ __('dataentry.id_proof_number') }}</label>
                                    <input type="text" name="id_number" id="document_id"  class="form-control">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">{{ __('dataentry.age') }}</label>
                                    <input type="number" name="age" class="form-control" min="18" max="120">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">{{ __('dataentry.gender') }}</label>
                                    <select name="gender" class="form-control">
                                        <option value="">Select</option>
                                        <option>Male</option>
                                        <option>Female</option>
                                        <option>Other</option>
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">{{ __('dataentry.pincode') }}</label>
                                    <input type="text" name="pincode" class="form-control" placeholder="6-digit Pincode"
                                        maxlength="6">
                                </div>

                                <div class="col-12">
                                    <label class="form-label">{{ __('dataentry.address') }}</label>
                                    <textarea name="address" class="form-control" rows="3"></textarea>
                                </div>

                                <div class="col-12 text-end mt-3">
                                    <button type="submit" class="btn btn-primary">
                                        {{ __('dataentry.save_visitor') }}
                                    </button>
                                </div>

                            </div>
                        </form>

                    </div>
                </div>

            </div>
        </div>
    </div>

@endsection

@section('scripts')
    {{-- Safe jQuery Loading --}}
    <script>
        if (typeof jQuery === 'undefined') {
            document.write('<script src="https://code.jquery.com/jquery-3.6.0.min.js"><\/script>');
        }
    </script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-validate/1.19.5/jquery.validate.min.js"></script>

    <script>
        $(document).ready(function () {

            // Auto uppercase for PAN & Passport
            $("input[name='id_number']").on("input", function () {

                let selectedText = $("#document_id option:selected").text().toLowerCase();

                if (selectedText.includes("pan") || selectedText.includes("passport")) {
                    $(this).val($(this).val().toUpperCase());
                }
            });

            // Change maxlength dynamically
            $("#document_id").on("change", function () {

                let selectedText = $("#document_id option:selected").text().toLowerCase();
                let input = $("input[name='id_number']");

                input.val("");

                if (selectedText.includes("aadhaar")) {
                    input.attr("maxlength", 12);
                } 
                else if (selectedText.includes("pan")) {
                    input.attr("maxlength", 10);
                } 
                else if (selectedText.includes("passport")) {
                    input.attr("maxlength", 8);
                } 
                else {
                    input.removeAttr("maxlength");
                }

                input.valid();
            });

            // Custom Validation Rule
            $.validator.addMethod("dynamicDocumentCheck", function (value, element) {

                if (value.length === 0) {
                    return true;
                }


                let selectedText = $("#document_id option:selected").text().toLowerCase();

                if (!selectedText || selectedText === "select document") {
                    return false;
                }

                if (selectedText.includes("aadhaar")) {
                    return /^[0-9]{12}$/.test(value);
                }

                if (selectedText.includes("pan")) {
                    return /^[A-Z]{5}[0-9]{4}[A-Z]{1}$/.test(value);
                }

                if (selectedText.includes("passport")) {
                    return /^[A-Z]{1}[0-9]{7}$/.test(value);
                }

                return false;

            }, function () {

                let selectedText = $("#document_id option:selected").text().toLowerCase();

                if (selectedText.includes("aadhaar"))
                    return "Aadhaar must be exactly 12 digits";

                if (selectedText.includes("pan"))
                    return "PAN must be like ABCDE1234F";

                if (selectedText.includes("passport"))
                    return "Passport must be like A1234567";

                return "Please select valid document type";
    });

            // =========================
            // FORM VALIDATION
            // =========================
            $("#visitorForm").validate({
                rules: {
                    name: "required",
                    mobile: {
                        required: true,
                        digits: true,
                        minlength: 10,
                        maxlength: 10
                    },
                    document_id: "required",   // ✅ FIXED
                    id_number: {
                        dynamicDocumentCheck: {
                            depends: function(element) {
                                return $(element).val().length > 0;
                            }
                        }
                    },
                    age: {
                        required: true,
                        digits: true,
                        min: 18,
                        max: 120
                    },
                    gender: "required",
                    address: "required",
                    pincode: {
                        required: true,
                        digits: true,
                        minlength: 6,
                        maxlength: 6
                    }
                },
                messages: {
                    name: "Full name is required",
                    mobile: "Please enter a valid 10-digit mobile number",
                    document_id: "Please select an ID type", // ✅ FIXED
                    pincode: "Please enter a valid 6-digit Pincode"
                },
                errorElement: "div",
                errorClass: "text-danger small mt-1",
                highlight: function (element) {
                    $(element).addClass("is-invalid");
                },
                unhighlight: function (element) {
                    $(element).removeClass("is-invalid");
                }
            });

            // =========================
            // CHECK MOBILE
            // =========================
            $('input[name="mobile"]').on('blur', function () {
                let mobile = $(this).val();

                if (mobile.length < 10) return;

                $.ajax({
                    url: `/visitor/check-mobile/${mobile}`,
                    method: 'GET',
                    success: function (data) {
                        let box = $('#existingVisitorsBox');
                        let select = $('#existingVisitorSelect');

                        select.html(`
                            <option value="">Select Visitor</option>
                            <option value="new">➕ Create New Visitor</option>
                        `);

                        if (data.length > 0) {
                            data.forEach(visitor => {
                                select.append(`
                                    <option value="${visitor.id}">
                                        ${visitor.name} (${visitor.id_type || 'N/A'})
                                    </option>
                                `);
                            });
                            box.removeClass('d-none');
                        } else {
                            box.addClass('d-none');
                        }
                    }
                });
            });

            // =========================
            // HANDLE VISITOR SELECTION
            // =========================
            $('#existingVisitorSelect').on('change', function () {

                let visitorId = $(this).val();   // ✅ FIXED (you forgot this)

                if (visitorId === 'new' || visitorId === '') {
                    return;
                }

                window.location.href = `/visits/create/${visitorId}`;
            });

        });
    </script>
@endsection