<x-guest-layout>

    <x-auth-session-status
        class="mb-4"
        :status="session('status')" />

    <div class="container-xxl">
        <div class="authentication-wrapper authentication-basic container-p-y">
            <div class="authentication-inner">

                <div class="card px-sm-6 px-0">
                    <div class="card-body">

                        {{-- <div class="app-brand justify-content-center mb-6">
                            <span class="app-brand-text fw-bold fs-4">
                                Sneat
                            </span>
                        </div> --}}

                        <h4 class="mb-1 text-center">Welcome</h4>
                        <p class="mb-6 text-center">
                            Please sign in to your account
                        </p>

                        <form class="mb-6" method="POST" action="{{ route('login') }}">
                            @csrf

                            <div class="mb-6">
                                <input
                                    type="email"
                                    name="email"
                                    class="form-control"
                                    placeholder="Email"
                                    required
                                    autofocus
                                />
                            </div>

                            <div class="mb-6">
                                <input
                                    type="password"
                                    name="password"
                                    class="form-control"
                                    placeholder="Password"
                                    required
                                />
                            </div>

                            <div class="d-grid mb-6">
                                <button type="submit" class="btn btn-primary">
                                    Sign In
                                </button>
                            </div>

                        </form>

                        {{-- <p class="text-center">
                            <span>Not a member?</span>
                            <a href="{{ route('register') }}">Sign up</a>
                        </p> --}}

                    </div>
                </div>

            </div>
        </div>
    </div>

</x-guest-layout>
