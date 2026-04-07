<x-guest-layout>
    <div class="container-xxl">
        <div class="authentication-wrapper authentication-basic container-p-y">
            <div class="authentication-inner">

                <div class="card px-sm-6 px-0">
                    <div class="card-body">

                        <h4 class="mb-1 text-center">Welcome</h4>
                        <p class="mb-6 text-center">Please Register here</p>

                        @if ($errors->any())
                            <div class="alert alert-danger">
                                <ul class="mb-0">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form id="registerForm" method="POST" action="{{ route('visitors.register') }}" class="mb-6">
                            @csrf

                            <div class="mb-3">
                                <label class="form-label">Full Name</label>
                                <input type="text" name="name" class="form-control" placeholder="Enter your full name" />
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Mobile Number</label>
                                <input type="text" name="mobile" class="form-control" placeholder="Enter your mobile number" />
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Address</label>
                                <input type="text" name="address" class="form-control" placeholder="Enter your address" />
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Pincode</label>
                                <input 
                                    type="text" 
                                    name="pincode" 
                                    class="form-control" 
                                    placeholder="Enter 6-digit Pincode" 
                                    maxlength="6"
                                />
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Age</label>
                                <input type="number" name="age" class="form-control" placeholder="Enter your age" />
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Gender</label>
                                <select name="gender" class="form-control">
                                    <option value="">Select Gender</option>
                                    <option value="male">Male</option>
                                    <option value="female">Female</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>

                            {{-- <div class="mb-3">
                                <label class="form-label">Password</label>
                                <input type="password" id="password" name="password" class="form-control" placeholder="&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;" />
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Confirm Password</label>
                                <input type="password" name="password_confirmation" class="form-control" placeholder="&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;" />
                            </div> --}}

                            <div class="mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="terms" name="terms" />
                                    <label class="form-check-label" for="terms">
                                        I agree to <a href="javascript:void(0);">privacy policy & terms</a>
                                    </label>
                                </div>
                                <div id="terms-error-container"></div>
                            </div>

                            <button type="submit" class="btn btn-primary d-grid w-100">Sign up</button>
                        </form>
                        <p class="text-center mt-3">
                            <span>Already have an account?</span>
                            <a href="{{ route('login') }}">Sign in instead</a>
                        </p>

                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- SCRIPTS --}}
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-validate/1.19.5/jquery.validate.min.js"></script>

    <script>
        var $j = jQuery.noConflict(true);

        $j(document).ready(function() {
            $j("#registerForm").validate({
                rules: {
                    name: "required",
                    mobile: {
                        required: true,
                        digits: true,
                        minlength: 10,
                        maxlength: 10
                    },
                    address: "required",
                    // PINCODE VALIDATION RULES
                    pincode: {
                        required: true,
                        digits: true,
                        minlength: 6,
                        maxlength: 6
                    },
                    age: {
                        required: true,
                        digits: true,
                        min: 18,
                        max: 120
                    },
                    gender: "required",
                    password: {
                        required: true,
                        minlength: 8
                    },
                    password_confirmation: {
                        required: true,
                        equalTo: "#password"
                    },
                    terms: "required"
                },
                messages: {
                    name: "Please enter your full name",
                    mobile: "Please enter a valid 10-digit mobile number",
                    pincode: "Please enter a valid 6-digit Pincode",
                    password_confirmation: "Passwords do not match",
                    terms: "You must agree to the terms"
                },
                errorElement: "div",
                errorClass: "text-danger small mt-1",
                highlight: function(element) {
                    $j(element).addClass("is-invalid");
                },
                unhighlight: function(element) {
                    $j(element).removeClass("is-invalid");
                },
                errorPlacement: function (error, element) {
                    if (element.attr("name") == "terms") {
                        error.appendTo("#terms-error-container");
                    } else {
                        error.insertAfter(element);
                    }
                }
            });
        });
    </script>
</x-guest-layout>