@extends('adminlte::page')

@section('title', 'Profile Settings')
@section('page_title', 'My Profile')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Profile Settings</li>
@endsection

@section('content')
    <div class="container-fluid">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <!-- Settings Navigation Tabs -->
                <div class="card mb-4">
                    <div class="card-header bg-primary">
                        <h3 class="card-title">Settings</h3>
                    </div>
                    <div class="card-body p-0">
                        <ul class="nav nav-tabs" role="tablist">
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('settings.general') }}">
                                    <i class="fas fa-cogs"></i> General
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('settings.email') }}">
                                    <i class="fas fa-envelope"></i> Email
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('settings.limits') }}">
                                    <i class="fas fa-gauge"></i> Limits
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('settings.api') }}">
                                    <i class="fas fa-key"></i> API Keys
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link active" href="{{ route('settings.profile') }}">
                                    <i class="fas fa-user"></i> Profile
                                </a>
                            </li>
                            @can('manage_users')
                                <li class="nav-item">
                                    <a class="nav-link" href="{{ route('settings.users') }}">
                                        <i class="fas fa-users"></i> Users
                                    </a>
                                </li>
                            @endcan
                        </ul>
                    </div>
                </div>

                <!-- Profile Information -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-user-circle"></i> Profile Information
                        </h3>
                        <div class="card-tools">
                            <span class="text-muted small">Update your account details</span>
                        </div>
                    </div>
                    <form action="{{ route('settings.profile.update') }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="card-body">
                            <!-- Full Name -->
                            <div class="form-group">
                                <label for="name" class="font-weight-bold">
                                    <i class="fas fa-user"></i> Full Name
                                </label>
                                <input type="text" name="name" id="name" class="form-control form-control-lg @error('name') is-invalid @enderror"
                                       value="{{ old('name', Auth::user()->name) }}" required>
                                @error('name')
                                <span class="invalid-feedback">{{ $message }}</span>
                                @enderror
                            </div>

                            <!-- Email Address -->
                            <div class="form-group">
                                <label for="email" class="font-weight-bold">
                                    <i class="fas fa-envelope"></i> Email Address
                                </label>
                                <input type="email" name="email" id="email" class="form-control form-control-lg @error('email') is-invalid @enderror"
                                       value="{{ old('email', Auth::user()->email) }}" required>
                                @error('email')
                                <span class="invalid-feedback">{{ $message }}</span>
                                @enderror
                                <small class="text-muted d-block mt-2">Your primary email address</small>
                            </div>

                            <!-- Profile Info -->
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle"></i>
                                <strong>Account Information:</strong>
                                <ul class="list-unstyled mb-0 mt-2">
                                    <li><strong>Created:</strong> {{ Auth::user()->created_at->format('F d, Y') }}</li>
                                    <li><strong>Last Updated:</strong> {{ Auth::user()->updated_at->format('F d, Y H:i') }}</li>
                                </ul>
                            </div>
                        </div>

                        <div class="card-footer">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-save"></i> Save Changes
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Change Password -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-lock"></i> Change Password
                        </h3>
                        <div class="card-tools">
                            <span class="text-muted small">Update your security credentials</span>
                        </div>
                    </div>
                    <form action="{{ route('settings.profile.update') }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="card-body">
                            <!-- Current Password -->
                            <div class="form-group">
                                <label for="current_password" class="font-weight-bold">
                                    <i class="fas fa-key"></i> Current Password
                                </label>
                                <div class="input-group input-group-lg">
                                    <input type="password" name="current_password" id="current_password"
                                           class="form-control @error('current_password') is-invalid @enderror"
                                           autocomplete="current-password">
                                    <div class="input-group-append">
                                        <button class="btn btn-outline-secondary toggle-password" type="button" data-target="#current_password">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                </div>
                                @error('current_password')
                                <span class="invalid-feedback d-block">{{ $message }}</span>
                                @enderror
                                <small class="text-muted d-block mt-2">Enter your current password to confirm the change</small>
                            </div>

                            <!-- New Password -->
                            <div class="form-group">
                                <label for="password" class="font-weight-bold">
                                    <i class="fas fa-lock"></i> New Password
                                </label>
                                <div class="input-group input-group-lg">
                                    <input type="password" name="password" id="password"
                                           class="form-control @error('password') is-invalid @enderror"
                                           autocomplete="new-password">
                                    <div class="input-group-append">
                                        <button class="btn btn-outline-secondary toggle-password" type="button" data-target="#password">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                </div>
                                @error('password')
                                <span class="invalid-feedback d-block">{{ $message }}</span>
                                @enderror
                                <small class="text-muted d-block mt-2">
                                    Minimum 8 characters, including uppercase, lowercase, numbers, and symbols
                                </small>
                            </div>

                            <!-- Confirm Password -->
                            <div class="form-group">
                                <label for="password_confirmation" class="font-weight-bold">
                                    <i class="fas fa-lock"></i> Confirm Password
                                </label>
                                <div class="input-group input-group-lg">
                                    <input type="password" name="password_confirmation" id="password_confirmation"
                                           class="form-control @error('password_confirmation') is-invalid @enderror"
                                           autocomplete="new-password">
                                    <div class="input-group-append">
                                        <button class="btn btn-outline-secondary toggle-password" type="button" data-target="#password_confirmation">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                </div>
                                @error('password_confirmation')
                                <span class="invalid-feedback d-block">{{ $message }}</span>
                                @enderror
                            </div>

                            <!-- Password Requirements -->
                            <div class="alert alert-warning">
                                <h6 class="font-weight-bold mb-2">
                                    <i class="fas fa-shield-alt"></i> Password Requirements
                                </h6>
                                <ul class="list-unstyled mb-0">
                                    <li>
                                        <i class="fas fa-check text-success"></i> At least 8 characters long
                                    </li>
                                    <li>
                                        <i class="fas fa-check text-success"></i> Contains uppercase letters (A-Z)
                                    </li>
                                    <li>
                                        <i class="fas fa-check text-success"></i> Contains lowercase letters (a-z)
                                    </li>
                                    <li>
                                        <i class="fas fa-check text-success"></i> Contains numbers (0-9)
                                    </li>
                                    <li>
                                        <i class="fas fa-check text-success"></i> Contains special symbols (!@#$%^&*)
                                    </li>
                                </ul>
                            </div>
                        </div>

                        <div class="card-footer">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-save"></i> Update Password
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            // Toggle password visibility
            $('.toggle-password').on('click', function() {
                const target = $(this).data('target');
                const input = $(target);
                const icon = $(this).find('i');

                if (input.attr('type') === 'password') {
                    input.attr('type', 'text');
                    icon.removeClass('fa-eye').addClass('fa-eye-slash');
                } else {
                    input.attr('type', 'password');
                    icon.removeClass('fa-eye-slash').addClass('fa-eye');
                }
            });
        });
    </script>
@endpush

@push('styles')
    <style>
        .nav-tabs .nav-link {
            color: #6c757d;
            border-bottom: 3px solid transparent;
            font-weight: 500;
        }
        .nav-tabs .nav-link.active {
            border-bottom-color: #007bff;
            color: #007bff;
        }
        .form-control-lg {
            padding: 0.75rem 1rem;
        }
        .toggle-password {
            cursor: pointer;
        }
    </style>
@endpush
