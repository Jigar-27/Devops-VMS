@extends('layouts.app')

@section('content')
    <div class="card">
        <div class="card-header fw-bold">{{ __('visits.confirm_visit_qr') }}</div>

        <div class="card-body">
            <form method="POST" action="{{ route('visits.update', $qrVisit->id) }}" id="visitForm">
                @csrf

                {{-- Hidden IDs --}}
                <input type="hidden" name="visitor_id" value="{{ $qrVisit->visitor_id }}">
                <input type="hidden" name="qr_id" value="{{ $qrVisit->qr_id }}">

                {{-- VISITOR --}}
                <div class="mb-3">
                    <label>{{ __('visits.visitor') }}</label>
                    <input type="text" class="form-control" value="{{ $qrVisit->visitor->name ?? '' }}" readonly>
                </div>

                {{-- OFFICIAL --}}
                <div class="mb-3">
                    <label>{{ __('visits.official1') }}</label>
                    <select name="official_id" class="form-control">
                        <option value="">Select Official</option>
                        @foreach($officials as $official)
                            <option value="{{ $official->id }}" {{ $qrVisit->official_id == $official->id ? 'selected' : '' }}>
                                {{ $official->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- DEPARTMENT --}}
                <div class="mb-3">
                    <label>{{ __('visits.department') }}</label>
                    <select id="department" name="department_id" class="form-control">
                        <option value="">Select Department</option>
                        @foreach($departments as $department)
                            <option value="{{ $department->id }}" {{ $qrVisit->department_id == $department->id ? 'selected' : '' }}>
                                {{ $department->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- FLOOR --}}
                <div class="mb-3">
                    <label>{{ __('visits.floor') }}</label>
                    <select id="floor" name="floor_id" class="form-control">
                        <option value="">Select Floor</option>
                    </select>
                </div>

                {{-- BLOCK --}}
                <div class="mb-3">
                    <label>{{ __('visits.block') }}</label>
                    <select id="block" name="block_id" class="form-control">
                        <option value="">Select Block</option>
                    </select>
                </div>

                {{-- BUILDING --}}
                <div class="mb-3">
                    <label>{{ __('visits.building') }}</label>
                    <select id="building" name="building_id" class="form-control">
                        <option value="">Select Building</option>
                    </select>
                </div>

                {{-- VISIT DATE --}}
                <div class="mb-3">
                    <label>{{ __('visits.visit_date') }}</label>
                    <input type="date" name="visit_date" class="form-control"
                        value="{{ optional($qrVisit->visit_date)->format('Y-m-d') }}">
                </div>

                {{-- VISITOR COUNT --}}
                <div class="mb-3">
                    <label>{{ __('visits.visitor_count') }}</label>
                    <input type="number" name="visitor_count" class="form-control" min="1"
                        value="{{ $qrVisit->visitor_count ?? 1 }}">
                </div>

                {{-- PURPOSE --}}
                <div class="mb-3">
                    <label>{{ __('visits.purpose') }}</label>
                    <textarea name="purpose" class="form-control">{{ $qrVisit->purpose }}</textarea>
                </div>

                {{-- DOCUMENT --}}
                <div class="mb-3">
                    <label>{{ __('visits.document_type') }}</label>
                    <select name="document_id" class="form-control">
                        <option value="">Select Document</option>
                        @foreach($documents as $document)
                            <option value="{{ $document->id }}" {{ $qrVisit->document_id == $document->id ? 'selected' : '' }}>
                                {{ $document->document_type }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label>{{ __('visits.document_number') }}</label>
                    <input type="text" name="document_number" class="form-control" value="{{ $qrVisit->document_number }}">
                </div>

                {{-- VEHICLE --}}
                <div class="mb-3">
                    <label>{{ __('visits.has_vehicle') }}</label>
                    <select id="has_vehicle" name="has_vehicle" class="form-control">
                        <option value="no" {{ empty($qrVisit->vehicle) ? 'selected' : '' }}>No</option>
                        <option value="yes" {{ !empty($qrVisit->vehicle) ? 'selected' : '' }}>Yes</option>
                    </select>
                </div>

                <div id="vehicle_details_box" class="p-3 border rounded mb-3 bg-light"
                    style="display: {{ !empty($qrVisit->vehicle) ? 'block' : 'none' }}">

                    <div class="mb-3">
                        <label>{{ __('visits.vehicle_type') }}</label>
                        <select name="vehicle_type" class="form-control">
                            <option value="Two Wheeler" {{ optional($qrVisit->vehicle)->vehicle_type == 'Two Wheeler' ? 'selected' : '' }}>
                                Two Wheeler
                            </option>
                            <option value="Three Wheeler" {{ optional($qrVisit->vehicle)->vehicle_type == 'Three Wheeler' ? 'selected' : '' }}>
                                Three Wheeler
                            </option>
                            <option value="Four Wheeler" {{ optional($qrVisit->vehicle)->vehicle_type == 'Four Wheeler' ? 'selected' : '' }}>
                                Four Wheeler
                            </option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label>{{ __('visits.registration_number') }}</label>
                        <input type="text" name="registration_number" class="form-control"
                            value="{{ optional($qrVisit->vehicle)->registration_number }}" placeholder="e.g. GJ-01-AB-1234">
                    </div>
                </div>

                {{-- CAMERA --}}
                <div class="mb-3">
                    <label>{{ __('visits.visitor_photo') }}</label>
                    <video id="video" width="300" height="220" autoplay></video>
                    <canvas id="canvas" width="300" height="220" style="display:none;"></canvas>
                    <br><br>
                    <button type="button" class="btn btn-outline-primary" onclick="startCamera()">  {{ __('visits.start_camera') }}</button>
                    <button type="button" class="btn btn-outline-success" onclick="capturePhoto()">{{ __('visits.capture') }}</button>
                    <br>
                    <img id="photoPreview" style="display:none; max-width:220px; margin-top:10px;">
                    <input type="hidden" name="photo" id="photoInput">
                </div>

                <button class="btn btn-primary">{{ __('visits.confirm_visit') }}</button>
            </form>
        </div>
    </div>
@endsection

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
            // 1. CUSTOM VALIDATION METHOD
            $.validator.addMethod("dynamicDocumentCheck", function (value, element) {
                if (value.length === 0) {
                    return true; // Allow empty
                }
                let selectedText = $("#document_id option:selected").text().toLowerCase();
                if (this.optional(element)) return true;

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

            // 2. INITIALIZE FORM VALIDATION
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

            // 3. DOCUMENT UI LOGIC (Uppercase and MaxLength)
            // Updated selector to match your HTML select name if ID is missing
            $('select[name="document_id"]').attr('id', 'document_id'); 

            $("#document_id").on("change", function () {
                let selectedText = $(this).find("option:selected").text().toLowerCase();
                let input = $("input[name='document_number']");
                
                input.val(""); 
                if (selectedText.includes("aadhaar")) {
                    input.attr("maxlength", 12);
                } else if (selectedText.includes("pan")) {
                    input.attr("maxlength", 10);
                } else if (selectedText.includes("passport")) {
                    input.attr("maxlength", 8);
                } else {
                    input.removeAttr("maxlength");
                }
                input.valid(); 
            });

            $("input[name='document_number']").on("input", function () {
                let selectedText = $("#document_id option:selected").text().toLowerCase();
                if (selectedText.includes("pan") || selectedText.includes("passport")) {
                    $(this).val($(this).val().toUpperCase());
                }
            });

            // 4. YOUR EXISTING LOGIC (Dropdowns & Vehicles)
            $('#has_vehicle').on('change', function () {
                if ($(this).val() === 'yes') {
                    $('#vehicle_details_box').slideDown();
                } else {
                    $('#vehicle_details_box').slideUp();
                    $('input[name="registration_number"]').val('').removeClass('is-invalid');
                }
            });

            const visit = {
                department_id: "{{ $qrVisit->department_id }}",
                floor_id: "{{ $qrVisit->floor_id }}",
                block_id: "{{ $qrVisit->block_id }}",
                building_id: "{{ $qrVisit->building_id }}"
            };

            function fetchData(url, target, label, selectedId = null) {
                $.get(url, function (data) {
                    let html = `<option value="">Select ${label}</option>`;
                    data.forEach(item => {
                        let selected = selectedId == item.id ? 'selected' : '';
                        html += `<option value="${item.id}" ${selected}>${item.name}</option>`;
                    });
                    $(target).html(html).trigger('change');
                });
            }

            $('#department').on('change', function () {
                let id = $(this).val();
                $('#floor, #block, #building').html('<option value="">Select</option>');
                if (id) fetchData('/get-floors/' + id, '#floor', 'Floor', visit.floor_id);
            });

            $('#floor').on('change', function () {
                let id = $(this).val();
                $('#block, #building').html('<option value="">Select</option>');
                if (id) fetchData('/get-blocks/' + id, '#block', 'Block', visit.block_id);
            });

            $('#block').on('change', function () {
                let id = $(this).val();
                $('#building').html('<option value="">Select</option>');
                if (id) fetchData('/get-buildings/' + id, '#building', 'Building', visit.building_id);
            });

            if (visit.department_id) {
                $('#department').trigger('change');
            }
        });
    </script>
@endsection