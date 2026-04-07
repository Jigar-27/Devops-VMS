@extends('layouts.app')

@section('content')

    <div class="card">
        <div class="card-header fw-bold">{{ __('visits.create_visit') }}</div>

        <div class="card-body">
            @if (session('error'))
                <div class="alert alert-danger">
                    {{ session('error') }}
                </div>
            @endif

            <form id="visitForm" method="POST" action="{{ route('visits.store') }}">
                @csrf

                <input type="hidden" name="visitor_id" value="{{ $visitor->id }}">

                <div class="mb-3">
                    <label>{{ __('visits.official1') }}</label>
                    <select name="official_id" class="form-control">
                        <option value="">Select Official</option>
                        @foreach($officials as $official)
                            <option value="{{ $official->id }}">{{ $official->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label>{{ __('visits.department') }}</label>
                    <select id="department" name="department_id" class="form-control">
                        <option value="">Select Department</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                        @endforeach
                    </select>
                </div>


                <div class="mb-3">
                    <label>{{ __('visits.floor') }}</label>
                    <select id="floor" name="floor_id" class="form-control">
                        <option value="">Select Floor</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label>{{ __('visits.block') }}</label>
                    <select id="block" name="block_id" class="form-control">
                        <option value="">Select Block</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label>{{ __('visits.building') }}</label>
                    <select id="building" name="building_id" class="form-control">
                        <option value="">Select Building</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label>{{ __('visits.visit_date1') }}</label>
                    <input type="date" name="visit_date" class="form-control">
                </div>
                
                <div class="mb-3">
                    <label>{{ __('visits.visitor_count') }}</label>
                    <input type="number" name="visitor_count" class="form-control" value="1" min="1">
                </div>

                <div class="mb-3">
                    <label>{{ __('visits.purpose1') }}</label>
                    <textarea name="purpose" class="form-control"></textarea>
                </div>

                <div class="mb-3">
                    <label>{{ __('visits.document_type') }}</label>
                    <select name="document_id" id="document_id" class="form-control">
                        <option value="">Select Document</option>
                        @foreach($documents as $doc)
                            <option value="{{ $doc->id }}">{{ $doc->document_type }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label>{{ __('visits.document_number') }}</label>
                    <input type="text" name="document_number" id="document_number" class="form-control">
                </div>

                <div class="mb-3">
                    <label>{{ __('visits.has_vehicle') }}</label>
                    <select id="has_vehicle" name="has_vehicle" class="form-control">
                        <option value="no">No</option>
                        <option value="yes">Yes</option>
                    </select>
                </div>

                <div id="vehicle_details_box" style="display:none;" class="p-3 border rounded mb-3 bg-light">
                    <div class="mb-3">
                        <label>{{ __('visits.vehicle_type') }}</label>
                        <select name="vehicle_type" class="form-control">
                            <option value="Two Wheeler">Two Wheeler</option>
                            <option value="Three Wheeler">Three Wheeler</option> <option value="Four Wheeler">Four Wheeler</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label>{{ __('visits.vehicle_number') }}</label>
                        <input type="text" name="registration_number" class="form-control" placeholder="e.g. GJ-01-AB-1234">
                    </div>
                </div>
                <div class="mb-3">
                    <label>{{ __('visits.visitor_photo') }}</label>
                    <div class="camera-box">
                        <video id="video" width="300" height="220" autoplay></video>
                        <canvas id="canvas" width="300" height="220" style="display:none;"></canvas>

                        <br><br>
                        <button type="button" class="btn btn-outline-primary" onclick="startCamera()">{{ __('visits.start_camera') }}</button>
                        <button type="button" class="btn btn-outline-success" onclick="capturePhoto()">{{ __('visits.capture') }}</button>

                        <br>
                        <img id="photoPreview" style="display:none; max-width:220px; margin-top: 10px;">
                        <input type="hidden" name="photo" id="photoInput">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">{{ __('visits.confirm_visit') }}</button>
            </form>
        </div>
    </div>
@endsection

@push('styles')
    <style>
        .camera-box video,
        .camera-box canvas,
        .camera-box img {
            max-width: 100%;
            height: auto;
        }
    </style>
@endpush

@section('scripts')
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-validate/1.19.5/jquery.validate.min.js"></script>

    <script>
        let video = document.getElementById('video');
        let canvas = document.getElementById('canvas');
        let photoInput = document.getElementById('photoInput');
        let preview = document.getElementById('photoPreview');

        function startCamera() {
            navigator.mediaDevices.getUserMedia({ video: true })
                .then(stream => video.srcObject = stream)
                .catch(() => alert("Camera permission denied"));
        }

        function capturePhoto() {
            canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
            let imgData = canvas.toDataURL('image/png');
            photoInput.value = imgData;
            preview.src = imgData;
            preview.style.display = 'block';
        }

        $(document).ready(function () {

            // 1. Define the Custom Validation Method (Outside of any events)
            $.validator.addMethod("dynamicDocumentCheck", function (value, element) {

                if (value.length === 0) {
                    return true; // Allow empty
                }
                let selectedText = $("#document_id option:selected").text().toLowerCase();
                
                if (selectedText.includes("aadhaar")) {
                    return /^[0-9]{12}$/.test(value);
                }
                if (selectedText.includes("pan")) {
                    return /^[A-Z]{5}[0-9]{4}[A-Z]{1}$/.test(value);
                }
                if (selectedText.includes("passport")) {
                    return /^[A-Z]{1}[0-9]{7}$/.test(value);
                }
                return true; 
            }, function () {
                let selectedText = $("#document_id option:selected").text().toLowerCase();
                if (selectedText.includes("aadhaar")) return "Aadhaar must be exactly 12 digits";
                if (selectedText.includes("pan")) return "PAN must be like ABCDE1234F";
                if (selectedText.includes("passport")) return "Passport must be like A1234567";
                return "Invalid document format";
            });

            // 2. Initialize the Form Validation
            $("#visitForm").validate({
                rules: {
                    official_id: "required",
                    department_id: "required",
                    floor_id: "required",
                    block_id: "required",
                    building_id: "required",
                    visit_date: "required",
                    visitor_count: { required: true, digits: true, min: 1 },
                    purpose: "required",
                    document_id: "required",
                    document_number: {
                        dynamicDocumentCheck: {
                            depends: function(element) {
                                return $(element).val().length > 0;
                            }
                        }
                    },
                    registration_number: {
                        required: function(element) {
                            return $("#has_vehicle").val() === "yes";
                        }
                    }
                },
                messages: {
                    department_id: "Please select a department",
                    visit_date: "Date is required",
                    document_id: "Please select a document type",
                    registration_number: "Registration number is required for vehicles"
                },
                errorClass: "text-danger small",
                errorElement: "div",
                highlight: function (element) { $(element).addClass("is-invalid"); },
                unhighlight: function (element) { $(element).removeClass("is-invalid"); }
            });

            // 3. Document ID UI Logic (Uppercase and MaxLength)
            $("#document_id").on("change", function () {
                let selectedText = $(this).find("option:selected").text().toLowerCase();
                let input = $("input[name='document_number']");
                
                input.val(""); // Clear input when type changes

                if (selectedText.includes("aadhaar")) {
                    input.attr("maxlength", 12);
                } else if (selectedText.includes("pan")) {
                    input.attr("maxlength", 10);
                } else if (selectedText.includes("passport")) {
                    input.attr("maxlength", 8);
                } else {
                    input.removeAttr("maxlength");
                }
                input.valid(); // Trigger validation check
            });

            $("input[name='document_number']").on("input", function () {
                let selectedText = $("#document_id option:selected").text().toLowerCase();
                if (selectedText.includes("pan") || selectedText.includes("passport")) {
                    $(this).val($(this).val().toUpperCase());
                }
            });

            // 4. Dependent Dropdowns Logic
            $('#department').on('change', function () {
                let id = $(this).val();
                $('#floor, #block, #building').html('<option value="">Select</option>');
                if (id) {
                    fetch('/get-floors/' + id).then(res => res.json()).then(data => {
                        $('#floor').html('<option value="">Select Floor</option>');
                        data.forEach(f => {
                            $('#floor').append(`<option value="${f.id}">${f.name} (${f.block_name} - ${f.building_name})</option>`);
                        });
                    });
                }
            });

            $('#floor').on('change', function () {
                let id = $(this).val();
                fetch('/get-blocks/' + id).then(res => res.json()).then(data => {
                    $('#block').html('<option value="">Select Block</option>');
                    data.forEach(b => { $('#block').append(`<option value="${b.id}">${b.name}</option>`); });
                });
            });

            $('#block').on('change', function () {
                let id = $(this).val();
                fetch('/get-buildings/' + id).then(res => res.json()).then(data => {
                    $('#building').html('<option value="">Select Building</option>');
                    data.forEach(b => { $('#building').append(`<option value="${b.id}">${b.name}</option>`); });
                });
            });

            $('#has_vehicle').on('change', function() {
                if($(this).val() === 'yes') { 
                    $('#vehicle_details_box').slideDown(); 
                } else { 
                    $('#vehicle_details_box').slideUp(); 
                    $('input[name="registration_number"]').val('').removeClass('is-invalid'); 
                }
            });
        });
    </script>
@endsection
