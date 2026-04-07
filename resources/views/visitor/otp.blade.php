<x-guest-layout>

@if(session('message'))
<div class="alert alert-info">{{ session('message') }}</div>
@endif

@if ($errors->any())
<div class="alert alert-danger mb-4">
    {{ $errors->first() }}
</div>
@endif

<div class="container-xxl">
    <div class="authentication-wrapper authentication-basic container-p-y">
        <div class="authentication-inner">
            <div class="card px-sm-6 px-0">
                <div class="card-body">

                    <h4 class="mb-1 text-center">Enter OTP</h4>

                    <form method="POST" action="{{ route('visitor.otp.verify') }}">
                        @csrf

                        <div class="mb-6">
                            <input type="text" name="otp" class="form-control"
                                   placeholder="Enter OTP" required autofocus>
                        </div>

                        <div class="mb-6 d-grid">
                            <button type="submit" class="btn btn-primary">
                                Verify OTP
                            </button>
                        </div>

                    </form>

                </div>
            </div>
        </div>
    </div>
</div>

</x-guest-layout>
