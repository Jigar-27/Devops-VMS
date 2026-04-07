@extends('layouts.app')

@section('content')

<div class="container-xxl flex-grow-1 container-p-y">
    
    @if(session('success'))
        <div class="alert alert-success alert-dismissible" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error) <li>{{ $error }}</li> @endforeach
            </ul>
        </div>
    @endif

    <div class="row">
        <div class="col-12">
            <div class="card mb-4">
                <div class="user-profile-header-banner">
                    <div style="height: 150px; background: linear-gradient(90deg, #6ac1c5 0%, #bda5b3 100%); border-radius: 0.5rem 0.5rem 0 0;"></div>
                </div>
                
                <div class="user-profile-header d-flex flex-column flex-sm-row text-sm-start text-center mb-4">
                    <div class="flex-shrink-0 mt-n2 mx-sm-0 mx-auto">
                        <div style="width: 120px; height: 120px; margin-top: -60px; margin-left: 20px; border: 5px solid #fff; border-radius: 10px; overflow: hidden; background: #E6E6FA;">
                             @if(isset($user->visitorProfile) && optional($user->visitorProfile)->photo)
                                <img src="{{ asset('assets/img/avatars/1.png') }}" alt="user image" class="d-block h-auto ms-0 ms-sm-4 rounded user-profile-img" style="width:100%; height:100%; object-fit:cover"> 
                             @else
                                <div class="d-flex justify-content-center align-items-center h-100 fw-bold fs-1 text-primary">
                                    {{ substr($user->name, 0, 1) }}
                                </div>
                             @endif
                        </div>
                    </div>

                    <div class="flex-grow-1 mt-3 mt-sm-5">
                        <div class="d-flex align-items-md-end align-items-sm-start align-items-center justify-content-md-between justify-content-start mx-4 flex-md-row flex-column gap-4">
                            <div class="user-profile-info">
                                <h4 class="mb-0">{{ $user->name }}</h4>
                                <ul class="list-inline mb-0 d-flex align-items-center flex-wrap justify-content-sm-start justify-content-center gap-2 mt-1">
                                    <li class="list-inline-item fw-semibold">
                                        <i class='bx bx-id-card'></i> {{ $user->role->name ?? 'User' }}
                                    </li>
                                    <li class="list-inline-item fw-semibold">
                                        <i class='bx bx-calendar-alt'></i> Joined {{ $user->created_at->format('F Y') }}
                                    </li>
                                </ul>
                            </div>
                            <button type="submit" form="profileForm" class="btn btn-primary text-nowrap">
                                <i class='bx bx-save me-1'></i> Save Changes
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row">
        <div class="col-md-12">
            <div class="card mb-4">
                <h5 class="card-header">Profile Details</h5>
                
                <div class="card-body">
                    <form id="profileForm" method="POST" action="{{ route('profile.update') }}">
                        @csrf
                        @method('PUT')

                        <div class="row">
                            <div class="mb-3 col-md-6">
                                <label for="name" class="form-label">Full Name</label>
                                <input class="form-control" type="text" id="name" name="name" value="{{ old('name', $user->name) }}" autofocus />
                            </div>

                            <div class="mb-3 col-md-6">
                                <label for="email" class="form-label">E-mail</label>
                                <input class="form-control" type="text" id="email" name="email" value="{{ old('email', $user->email) }}" />
                            </div>

                            <div class="mb-3 col-md-6">
                                <label class="form-label" for="mobile">Mobile Number</label>
                                <div class="input-group input-group-merge">
                                    <input type="text" id="mobile" name="mobile" class="form-control" value="{{ old('mobile', $user->mobile) }}" maxlength="10" />
                                </div>
                            </div>

                            <div class="col-12"><hr class="my-2"></div>

                            {{-- START: Hide Password Section for VISITORS --}}
                            @if(!$isVisitor) 
                                <div class="col-12">
                                    <h6 class="mt-2 text-primary fw-bold"><i class="bx bx-lock-alt"></i> Change Password</h6>
                                    <p class="small text-muted mb-3">Leave these fields blank if you don't want to change your password.</p>
                                </div>

                                <div class="mb-3 col-md-12">
                                    <label for="current_password" class="form-label">Current Password <span class="text-muted small">(Required to set new password)</span></label>
                                    <input class="form-control" type="password" id="current_password" name="current_password" autocomplete="current-password"/>
                                </div>

                                <div class="mb-3 col-md-6">
                                    <label for="password" class="form-label">New Password</label>
                                    <input class="form-control" type="password" id="password" name="password" autocomplete="new-password"/>
                                </div>

                                <div class="mb-3 col-md-6">
                                    <label for="password_confirmation" class="form-label">Confirm New Password</label>
                                    <input class="form-control" type="password" id="password_confirmation" name="password_confirmation" />
                                </div>
                            @endif
                            {{-- END: Password Section --}}

                            @if($isVisitor)
                                <div class="col-12">
                                    <h6 class="mt-2 text-primary fw-bold"><i class="bx bx-user-pin"></i> Visitor Details</h6>
                                    <hr class="mt-0 mb-3">
                                </div>

                                <div class="mb-3 col-md-6">
                                    <label for="address" class="form-label">Address</label>
                                    <input type="text" class="form-control" id="address" name="address" value="{{ old('address', $user->visitorProfile->address ?? '') }}" />
                                </div>

                                <div class="mb-3 col-md-6">
                                    <label for="pincode" class="form-label">Pincode</label>
                                    <input type="text" class="form-control" id="pincode" name="pincode" maxlength="6" value="{{ old('pincode', $user->visitorProfile->pincode ?? '') }}" />
                                </div>

                                <div class="mb-3 col-md-6">
                                    <label for="age" class="form-label">Age</label>
                                    <input type="number" class="form-control" id="age" name="age" min="1" max="120" value="{{ old('age', $user->visitorProfile->age ?? '') }}" />
                                </div>

                                <div class="mb-3 col-md-6">
                                    <label for="gender" class="form-label">Gender</label>
                                    <select id="gender" name="gender" class="form-select">
                                        <option value="">Select Gender</option>
                                        <option value="male" {{ (old('gender', $user->visitorProfile->gender ?? '') == 'male' || (isset($user->visitorProfile) && strtolower($user->visitorProfile->gender) == 'male')) ? 'selected' : '' }}>Male</option>
                                        <option value="female" {{ (old('gender', $user->visitorProfile->gender ?? '') == 'female' || (isset($user->visitorProfile) && strtolower($user->visitorProfile->gender) == 'female')) ? 'selected' : '' }}>Female</option>
                                        <option value="other" {{ (old('gender', $user->visitorProfile->gender ?? '') == 'other' || (isset($user->visitorProfile) && strtolower($user->visitorProfile->gender) == 'other')) ? 'selected' : '' }}>Other</option>
                                    </select>
                                </div>
                            @endif

                        </div>
                        
                        <div class="mt-2">
                            <button type="submit" class="btn btn-primary me-2">Save changes</button>
                            <button type="reset" class="btn btn-outline-secondary">Cancel</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection