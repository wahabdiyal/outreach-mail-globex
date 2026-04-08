@extends('adminlte::page')

@section('title', 'Users Management')
@section('page_title', 'Manage Users')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Users Management</li>
@endsection

@section('content')
    <div class="container-fluid">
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
                        <a class="nav-link" href="{{ route('settings.profile') }}">
                            <i class="fas fa-user"></i> Profile
                        </a>
                    </li>
                    @can('manage_users')
                        <li class="nav-item">
                            <a class="nav-link active" href="{{ route('settings.users') }}">
                                <i class="fas fa-users"></i> Users
                            </a>
                        </li>
                    @endcan
                </ul>
            </div>
        </div>

        <!-- Users Header -->
        <div class="row mb-4">
            <div class="col-md-8">
                <h2 class="mb-0">
                    <i class="fas fa-users"></i> Users
                </h2>
                <p class="text-muted">Manage user accounts and permissions</p>
            </div>
            <div class="col-md-4 text-right">
                <a href="{{ route('users.create') }}" class="btn btn-primary btn-lg">
                    <i class="fas fa-user-plus"></i> Add User
                </a>
            </div>
        </div>

        <!-- Search & Filter -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" action="{{ route('settings.users') }}" class="form-inline">
                    <div class="form-group mr-2">
                        <input type="text" name="search" class="form-control form-control-lg"
                               placeholder="Search by name or email..." value="{{ request('search') }}">
                    </div>
                    <button type="submit" class="btn btn-primary btn-lg mr-2">
                        <i class="fas fa-search"></i> Search
                    </button>
                    <a href="{{ route('settings.users') }}" class="btn btn-secondary btn-lg">
                        <i class="fas fa-times"></i> Clear
                    </a>
                </form>
            </div>
        </div>

        <!-- Users Table -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-list"></i> All Users
                </h3>
                <div class="card-tools">
                    <span class="badge badge-primary">{{ $users->total() }} users</span>
                </div>
            </div>
            <div class="card-body p-0">
                @if($users->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered mb-0">
                            <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Roles</th>
                                <th>Status</th>
                                <th>Created</th>
                                <th>Last Login</th>
                                <th>Actions</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($users as $user)
                                <tr>
                                    <td>
                                        <strong>{{ $user->name }}</strong>
                                    </td>
                                    <td>
                                        <a href="mailto:{{ $user->email }}">
                                            {{ $user->email }}
                                        </a>
                                    </td>
                                    <td>
                                        @forelse($user->roles as $role)
                                            <span class="badge badge-info">{{ $role->name }}</span>
                                        @empty
                                            <span class="badge badge-secondary">No roles</span>
                                        @endforelse
                                    </td>
                                    <td>
                                        @if($user->is_active)
                                            <span class="badge badge-success">Active</span>
                                        @else
                                            <span class="badge badge-danger">Inactive</span>
                                        @endif
                                    </td>
                                    <td>
                                        <small>{{ $user->created_at->format('M d, Y') }}</small>
                                    </td>
                                    <td>
                                        @if($user->last_login_at)
                                            <small>{{ $user->last_login_at->diffForHumans() }}</small>
                                        @else
                                            <small class="text-muted">Never</small>
                                        @endif
                                    </td>
                                    <td>
                                        <a href="{{ route('settings.users.show', $user) }}" class="btn btn-sm btn-info">
                                            <i class="fas fa-eye"></i> View
                                        </a>
                                        <form action="{{ route('settings.users.delete', $user) }}" method="POST" style="display:inline;">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-danger"
                                                    onclick="return confirm('Are you sure? This action cannot be undone.')">
                                                <i class="fas fa-trash"></i> Delete
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <div class="card-footer">
                        {{ $users->links() }}
                    </div>
                @else
                    <div class="alert alert-info text-center py-5 m-0">
                        <i class="fas fa-users fa-3x mb-3 d-block text-muted"></i>
                        <h5>No users found</h5>
                        <p class="text-muted">Get started by <a href="{{ route('users.create') }}">creating a new user</a></p>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection

@push('styles')
    <style>
        .nav-tabs .nav-link {
            color: #6c757d;
            border-bottom: 3px solid transparent;
            font-weight: 500;
        }
        .nav-tabs .nav-link:hover {
            border-bottom-color: #007bff;
            color: #007bff;
        }
        .nav-tabs .nav-link.active {
            border-bottom-color: #007bff;
            color: #007bff;
            background-color: transparent;
        }
        .table th {
            background-color: #f8f9fa;
            border-top: 2px solid #dee2e6;
        }
        .badge {
            padding: 0.35rem 0.65rem;
        }
    </style>
@endpush
