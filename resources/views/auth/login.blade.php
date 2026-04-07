<x-guest-layout>

    @if(session('message'))
        <div class="alert alert-success mb-4 text-center">{{ session('message') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger mb-4 text-center">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="container-xxl">
        <div class="authentication-wrapper authentication-basic container-p-y">
            <div class="authentication-inner">

                <div class="card px-sm-6 px-0">
                    <div class="card-body">

                        <h4 class="mb-1 text-center">Visitor Login</h4>
                        <p class="mb-6 text-center">
                            {{ session('otp_sent') ? 'Please enter the OTP sent to your mobile' : 'Enter your mobile number to continue' }}
                        </p>

                        <form id="authForm" class="mb-6" method="POST" 
                              action="{{ session('otp_sent') ? route('visitor.otp.verify') : route('visitor.login') }}">
                            @csrf

                            <div class="mb-3">
                                <label class="form-label">Mobile Number</label>
                                <input 
                                    type="text" 
                                    name="mobile" 
                                    class="form-control {{ session('otp_sent') ? 'bg-light' : '' }}" 
                                    placeholder="Enter 10-digit Mobile" 
                                    maxlength="10"
                                    
                                    {{-- If OTP sent, fill value and lock it. Else, keep it empty/editable --}}
                                    value="{{ session('otp_sent') ? session('mobile') : old('mobile') }}"
                                    {{ session('otp_sent') ? 'readonly' : 'required autofocus' }}
                                />
                            </div>

                            @if(session('otp_sent'))
                                <div class="mb-3">
                                    <label class="form-label">Enter OTP</label>
                                    <input 
                                        type="text" 
                                        name="otp" 
                                        class="form-control text-center fw-bold" 
                                        placeholder="X X X X X X" 
                                        maxlength="6"
                                        style="letter-spacing: 5px; font-size: 1.1rem;"
                                        required 
                                        autofocus
                                    >
                                </div>
                            @endif

                            <div class="d-grid mb-6">
                                <button type="submit" class="btn btn-primary">
                                    {{ session('otp_sent') ? 'Verify & Login' : 'Get OTP' }}
                                </button>
                            </div>

                            @if(session('otp_sent'))
                                <div class="text-center">
                                    <a href="{{ route('login') }}" class="small text-danger">Change Mobile Number</a>
                                </div>
                            @else
                                <p class="text-center">
                                    <span>Not a member?</span>
                                    <a href="{{ route('register') }}">Sign up</a>
                                </p>
                            @endif

                        </form>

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
            $j("#authForm").validate({
                rules: {
                    mobile: { required: true, digits: true, minlength: 10, maxlength: 10 },
                    otp: { required: true, digits: true, minlength: 6, maxlength: 6 }
                },
                messages: {
                    mobile: { required: "Enter Mobile", digits: "Numbers only", minlength: "10 Digits" },
                    otp: { required: "Enter OTP", digits: "Numbers only", minlength: "6 Digits" }
                },
                errorElement: "div",
                errorClass: "text-danger small mt-1",
                highlight: function(element) { $j(element).addClass("is-invalid"); },
                unhighlight: function(element) { $j(element).removeClass("is-invalid"); }
            });
        });
    </script>

</x-guest-layout>