@extends('adminlte::page')

@section('title', 'API Settings')
@section('page_title', 'API Keys & Tokens')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">API Settings</li>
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
                                <a class="nav-link active" href="{{ route('settings.api') }}">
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
                                    <a class="nav-link" href="{{ route('settings.users') }}">
                                        <i class="fas fa-users"></i> Users
                                    </a>
                                </li>
                            @endcan
                        </ul>
                    </div>
                </div>

                <!-- Generate New API Key -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-plus-circle"></i> Generate New API Key
                        </h3>
                        <div class="card-tools">
                            <span class="text-muted small">Create a new API token for your application</span>
                        </div>
                    </div>
                    <form action="{{ route('settings.api.generate') }}" method="POST">
                        @csrf

                        <div class="card-body">
                            <!-- API Key Name -->
                            <div class="form-group">
                                <label for="name" class="font-weight-bold">
                                    <i class="fas fa-tag"></i> API Key Name
                                </label>
                                <input type="text" name="name" id="name"
                                       class="form-control form-control-lg @error('name') is-invalid @enderror"
                                       placeholder="e.g., Production, Mobile App, Integration"
                                       value="{{ old('name') }}" required>
                                @error('name')
                                <span class="invalid-feedback">{{ $message }}</span>
                                @enderror
                                <small class="text-muted d-block mt-2">A descriptive name for this API key</small>
                            </div>

                            <!-- Expiration Date -->
                            <div class="form-group">
                                <label for="expires_at" class="font-weight-bold">
                                    <i class="fas fa-calendar"></i> Expiration Date (Optional)
                                </label>
                                <input type="date" name="expires_at" id="expires_at"
                                       class="form-control form-control-lg @error('expires_at') is-invalid @enderror"
                                       value="{{ old('expires_at') }}">
                                @error('expires_at')
                                <span class="invalid-feedback">{{ $message }}</span>
                                @enderror
                                <small class="text-muted d-block mt-2">Leave blank for no expiration. Recommended: 90 days</small>
                            </div>

                            <!-- Permissions -->
                            <div class="form-group">
                                <label class="font-weight-bold">
                                    <i class="fas fa-lock"></i> Permissions
                                </label>
                                <div class="custom-control custom-checkbox mb-2">
                                    <input type="checkbox" class="custom-control-input" id="ability_all" value="*" checked disabled>
                                    <label class="custom-control-label" for="ability_all">
                                        <strong>All Permissions (Read & Write)</strong>
                                    </label>
                                </div>
                                <small class="text-muted d-block">
                                    API keys currently have all permissions. Granular permissions coming soon.
                                </small>
                            </div>

                            <!-- Info Alert -->
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle"></i>
                                <strong>Security Note:</strong> API keys grant full access to your account.
                                Keep them secure and never share them publicly.
                            </div>
                        </div>

                        <div class="card-footer">
                            <button type="submit" class="btn btn-success btn-lg">
                                <i class="fas fa-plus"></i> Generate API Key
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Active API Keys -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-key"></i> Active API Keys
                        </h3>
                        <div class="card-tools">
                            <span class="badge badge-primary">{{ $tokens->count() }} keys</span>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        @if($tokens->count() > 0)
                            <div class="table-responsive">
                                <table class="table table-hover table-bordered mb-0">
                                    <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Token</th>
                                        <th>Created</th>
                                        <th>Last Used</th>
                                        <th>Expires</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @foreach($tokens as $token)
                                        <tr>
                                            <td>
                                                <strong>{{ $token->name }}</strong>
                                            </td>
                                            <td>
                                                <code class="text-muted">
                                                    {{ substr($token->token, 0, 10) }}...{{ substr($token->token, -10) }}
                                                </code>
                                            </td>
                                            <td>
                                                <small>{{ $token->created_at->format('M d, Y') }}</small>
                                            </td>
                                            <td>
                                                @if($token->last_used_at)
                                                    <small>{{ $token->last_used_at->diffForHumans() }}</small>
                                                @else
                                                    <small class="text-muted">Never used</small>
                                                @endif
                                            </td>
                                            <td>
                                                @if($token->expires_at)
                                                    @if($token->expires_at->isPast())
                                                        <span class="badge badge-danger">Expired</span>
                                                    @else
                                                        <small>{{ $token->expires_at->format('M d, Y') }}</small>
                                                    @endif
                                                @else
                                                    <small class="text-muted">No expiry</small>
                                                @endif
                                            </td>
                                            <td>
                                                @if($token->expires_at && $token->expires_at->isPast())
                                                    <span class="badge badge-danger">Expired</span>
                                                @else
                                                    <span class="badge badge-success">Active</span>
                                                    @endif
                                            </td>
                                            <td>
                                                <button type="button" class="btn btn-sm btn-info" data-toggle="modal" data-target="#copyModal{{ $token->id }}">
                                                    <i class="fas fa-copy"></i> Copy
                                                </button>
                                                <form action="{{ route('settings.api.revoke', $token) }}" method="POST" style="display:inline;">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')">
                                                        <i class="fas fa-trash"></i> Revoke
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>

                                        <!-- Copy Modal -->
                                        <div class="modal fade" id="copyModal{{ $token->id }}" tabindex="-1">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title">Copy API Key</h5>
                                                        <button type="button" class="close" data-dismiss="modal">
                                                            <span>&times;</span>
                                                        </button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <p class="text-muted mb-3">Copy this token to use in your application:</p>
                                                        <div class="input-group input-group-lg">
                                                            <input type="text" class="form-control token-input" value="{{ $token->token }}" readonly>
                                                            <div class="input-group-append">
                                                                <button class="btn btn-primary copy-token" type="button">
                                                                    <i class="fas fa-copy"></i> Copy
                                                                </button>
                                                            </div>
                                                        </div>
                                                        <div class="alert alert-warning mt-3 mb-0">
                                                            <i class="fas fa-exclamation-triangle"></i>
                                                            <strong>Warning:</strong> This token will never be shown again.
                                                            Save it in a secure location.
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="alert alert-info text-center py-5 m-0">
                                <i class="fas fa-key fa-3x mb-3 d-block text-muted"></i>
                                <h5>No API keys yet</h5>
                                <p class="text-muted">Generate your first API key to get started</p>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- API Documentation -->
                <div class="row mt-4">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header bg-info">
                                <h3 class="card-title">
                                    <i class="fas fa-book"></i> API Documentation
                                </h3>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <h6 class="font-weight-bold mb-3">Getting Started</h6>
                                        <ul class="list-unstyled">
                                            <li class="mb-2">
                                                <a href="/docs/api" target="_blank">
                                                    <i class="fas fa-external-link-alt"></i> API Reference
                                                </a>
                                            </li>
                                            <li class="mb-2">
                                                <a href="/docs/authentication" target="_blank">
                                                    <i class="fas fa-external-link-alt"></i> Authentication Guide
                                                </a>
                                            </li>
                                            <li class="mb-2">
                                                <a href="/docs/examples" target="_blank">
                                                    <i class="fas fa-external-link-alt"></i> Code Examples
                                                </a>
                                            </li>
                                        </ul>
                                    </div>
                                    <div class="col-md-6">
                                        <h6 class="font-weight-bold mb-3">API Endpoints</h6>
                                        <ul class="list-unstyled">
                                            <li class="mb-2">
                                                <code class="bg-light p-1 rounded">/api/campaigns</code> - Manage campaigns
                                            </li>
                                            <li class="mb-2">
                                                <code class="bg-light p-1 rounded">/api/bloggers</code> - Access blogger database
                                            </li>
                                            <li class="mb-2">
                                                <code class="bg-light p-1 rounded">/api/emails</code> - Email operations
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            $('.copy-token').on('click', function() {
                const input = $(this).closest('.input-group').find('.token-input');
                input.select();
                document.execCommand('copy');

                const btn = $(this);
                const originalText = btn.html();
                btn.html('<i class="fas fa-check"></i> Copied!');

                setTimeout(function() {
                    btn.html(originalText);
                }, 2000);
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
        code {
            color: #d63384;
            background-color: #f8f9fa;
            padding: 0.25rem 0.5rem;
            border-radius: 0.25rem;
        }
        .table td {
            vertical-align: middle;
        }
    </style>
@endpush
