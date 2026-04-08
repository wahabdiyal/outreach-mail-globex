@extends('adminlte::page')

@section('title', 'Edit User')
@section('page_title', 'Edit User - ' . $user->name)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('settings.users') }}">Users</a></li>
    <li class="breadcrumb-item active">{{ $user->name }}</li>
@endsection

@section('content')
    <div class="container-fluid">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <!-- User Info Card -->
                <div class="card card-primary card-outline">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-user-edit"></i> User Details
                        </h3>
                        <div class="card-tools">
                            <span class="badge badge-{{ $user->is_active ? 'success' : 'danger' }}">
                                {{ $user->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </div>
                    </div>
                    <form action="{{ route('settings.user.update', $user) }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="card-body">
                            <!-- Full Name -->
                            <div class="form-group">
                                <label for="name" class="font-weight-bold">
                                    <i class="fas fa-user"></i> Full Name
                                </label>
                                <input type="text" name="name" id="name" class="form-control form-control-lg @error('name') is-invalid @enderror"
                                       value="{{ old('name', $user->name) }}" required>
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
                                       value="{{ old('email', $user->email) }}" required>
                                @error('email')
                                <span class="invalid-feedback">{{ $message }}</span>
                                @enderror
                            </div>

                            <!-- Active Status -->
                            <div class="form-group">
                                <div class="custom-control custom-checkbox">
                                    <input type="hidden" name="is_active" value="0">
                                    <input type="checkbox" class="custom-control-input" id="is_active"
                                           name="is_active" value="1" {{ $user->is_active ? 'checked' : '' }}>
                                    <label class="custom-control-label" for="is_active">
                                        <strong>User is active</strong>
                                    </label>
                                </div>
                                <small class="text-muted d-block mt-2">
                                    Inactive users cannot log in or access the system
                                </small>
                            </div>

                            <!-- Roles -->
                            <div class="form-group">
                                <label for="roles" class="font-weight-bold">
                                    <i class="fas fa-shield-alt"></i> Roles & Permissions
                                </label>
                                <div id="rolesContainer">
                                    <div class="custom-control custom-checkbox mb-2">
                                        <input type="checkbox" class="custom-control-input" id="role_user"
                                               name="roles[]" value="user" {{ in_array('user', $user->roles->pluck('name')->toArray()) ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="role_user">
                                            <strong>User</strong> - Basic access
                                        </label>
                                    </div>
                                    <div class="custom-control custom-checkbox mb-2">
                                        <input type="checkbox" class="custom-control-input" id="role_admin"
                                               name="roles[]" value="admin" {{ in_array('admin', $user->roles->pluck('name')->toArray()) ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="role_admin">
                                            <strong>Admin</strong> - Full system access
                                        </label>
                                    </div>
                                    <div class="custom-control custom-checkbox">
                                        <input type="checkbox" class="custom-control-input" id="role_manager"
                                               name="roles[]" value="manager" {{ in_array('manager', $user->roles->pluck('name')->toArray()) ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="role_manager">
                                            <strong>Manager</strong> - Team management access
                                        </label>
                                    </div>
                                </div>
                                <small class="text-muted d-block mt-2">Select one or more roles for this user</small>
                            </div>

                            <!-- Account Info -->
                            <div class="alert alert-info">
                                <h6 class="font-weight-bold mb-2">
                                    <i class="fas fa-info-circle"></i> Account Information
                                </h6>
                                <ul class="list-unstyled mb-0">
                                    <li><strong>Created:</strong> {{ $user->created_at->format('F d, Y H:i') }}</li>
                                    <li><strong>Last Updated:</strong> {{ $user->updated_at->format('F d, Y H:i') }}</li>
                                    @if($user->last_login_at)
                                        <li><strong>Last Login:</strong> {{ $user->last_login_at->format('F d, Y H:i') }}</li>
                                    @else
                                        <li><strong>Last Login:</strong> Never</li>
                                    @endif
                                </ul>
                            </div>
                        </div>

                        <div class="card-footer">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-save"></i> Save Changes
                            </button>
                            <a href="{{ route('settings.users') }}" class="btn btn-secondary btn-lg">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                        </div>
                    </form>
                </div>

                <!-- Danger Zone -->
                <div class="card card-danger">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-exclamation-triangle"></i> Danger Zone
                        </h3>
                    </div>
                    <div class="card-body">
                        <p class="text-muted mb-3">
                            Deleting a user will remove all their data permanently. This action cannot be undone.
                        </p>
                        <form action="{{ route('settings.user.delete', $user) }}" method="POST" style="display:inline;">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger btn-lg"
                                    onclick="return confirm('Are you absolutely sure? This cannot be undone.')">
                                <i class="fas fa-trash"></i> Delete User
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('css')
    <style>
        .form-control-lg {
            padding: 0.75rem 1rem;
        }
        .card-danger .card-header {
            background-color: #dc3545;
            color: white;
        }
        .custom-control {
            padding-left: 0;
        }
        .custom-control-label {
            margin-left: 1.5rem;
        }
    </style>
@endpush
