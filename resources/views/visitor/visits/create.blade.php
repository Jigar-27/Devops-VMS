@extends('layouts.app')

@section('content')
    <div class="card">
        <div class="card-header">{{ __('visitors.add_visit') }}</div>
        <div class="card-body">
            <form id="visitForm" action="{{ route('visit.store.visitor') }}" method="POST">
                @csrf
                <input type="hidden" name="flow" value="visitor">

                <div class="mb-3">
                    <label>{{ __('visitors.officials') }}</label>
                    <select name="official_id" class="form-control">
                        <option value="">Select Official</option>
                        @foreach($officials as $official)
                            <option value="{{ $official->id }}">{{ $official->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label>{{ __('visitors.departments') }}</label>
                    <select name="department_id" class="form-control">
                        <option value="">Select Department</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label>{{ __('visitors.visit_date') }}</label>
                    <input type="date" name="visit_date" class="form-control" value="{{ date('Y-m-d') }}">
                </div>

                <div class="mb-3">
                    <label>{{ __('visitors.visitor_count') }}</label>
                    <input type="number" name="visitor_count" class="form-control" min="1" value="1">
                </div>

                <div class="mb-3">
                    <label>{{ __('visitors.purpose') }}</label>
                    <textarea name="purpose" class="form-control"></textarea>
                </div>

                <div class="mb-3">
                    <label>{{ __('visitors.documents') }}</label>
                    <select name="document_id" id="document_id" class="form-control">
                        <option value="">Select Document</option>
                        @foreach($documents as $doc)
                            <option value="{{ $doc->id }}">{{ $doc->document_type }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label>{{ __('visitors.document_number') }}</label>
                    <input type="text" name="document_number" id="document_number" class="form-control">
                </div>

                <button type="submit" class="btn btn-primary">{{ __('visitors.add_visit') }}</button>
            </form>
        </div>
    </div>
@endsection

@section('scripts')
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-validate/1.19.5/jquery.validate.min.js"></script>

    <script>
        $(document).ready(function () {

            // Auto uppercase ONLY for PAN & Passport
            $("#document_number").on("input", function () {

                let selectedText = $("#document_id option:selected").text().toLowerCase();

                if (selectedText.includes("pan") || selectedText.includes("passport")) {
                    $(this).val($(this).val().toUpperCase());
                }
            });

            // Change maxlength dynamically
            $("#document_id").on("change", function () {

                let selectedText = $("#document_id option:selected").text().toLowerCase();

                $("#document_number").val(""); 

                if (selectedText.includes("aadhaar")) {
                    $("#document_number").attr("maxlength", 12);
                } 
                else if (selectedText.includes("pan")) {
                    $("#document_number").attr("maxlength", 10);
                } 
                else if (selectedText.includes("passport")) {
                    $("#document_number").attr("maxlength", 8);
                } 
                else {
                    $("#document_number").removeAttr("maxlength");
                }

                $("#document_number").valid();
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
                    return /^[0-9]{12}$/.test(value); // EXACT 12 digits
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

            // Form Validation
            $("#visitForm").validate({
                ignore: [],
                rules: {
                    official_id: { required: true },
                    department_id: { required: true },
                    visit_date: { required: true },
                    visitor_count: { required: true, digits: true, min: 1 },
                    purpose: { required: true },
                    document_id: { required: true },
                    document_number: {
                        dynamicDocumentCheck: {
                            depends: function(element) {
                                return $(element).val().length > 0;
                            }
                        }
                    }
                },
                messages: {
                    official_id: "Please select official",
                    department_id: "Please select department",
                    visit_date: "Please select visit date",
                    visitor_count: {
                        required: "Enter visitor count",
                        digits: "Only numbers allowed",
                        min: "Minimum 1 visitor required"
                    },
                    purpose: "Please enter purpose",
                    document_id: "Please select document type",
                    document_number: {
                        required: "Please enter document number"
                    }
                },
                errorClass: "text-danger small",
                errorElement: "div",
                highlight: function (element) {
                    $(element).addClass("border-danger");
                },
                unhighlight: function (element) {
                    $(element).removeClass("border-danger");
                }
            });

        });
    </script>
@endsection