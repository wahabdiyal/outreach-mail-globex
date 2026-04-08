@extends('adminlte::page')

@section('title', $account->label)
@section('page_title', 'Gmail Account Details')

@section('content_header')
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">{{ $account->label }}</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('gmail.accounts.index') }}">Gmail Accounts</a></li>
                        <li class="breadcrumb-item active">{{ $account->label }}</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
@endsection


@section('content')
    <div class="container-fluid">
        <!-- Header -->
        <div class="row mb-3">
            <div class="col-md-12">
                <div class="card card-outline card-{{ $account->health_color }}">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fab fa-google text-danger"></i>
                            {{ $account->label }}
                        </h3>
                        <div class="card-tools">
                            <span class="badge badge-{{ $account->health_color }} badge-lg">
                                @if($account->health_status === 'healthy')
                                    <i class="fas fa-heart"></i> Healthy
                                @else
                                    <i class="fas fa-exclamation-circle"></i>
                                    {{ ucfirst(str_replace('_', ' ', $account->health_status)) }}
                                @endif
                            </span>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <!-- Account Info -->
                            <div class="col-md-6">
                                <h5 class="font-weight-bold mb-3">
                                    <i class="fas fa-user"></i> Account Information
                                </h5>
                                <dl class="row">
                                    <dt class="col-sm-5">Email Address:</dt>
                                    <dd class="col-sm-7">
                                        <a href="mailto:{{ $account->email }}">
                                            {{ $account->email }}
                                        </a>
                                    </dd>

                                    <dt class="col-sm-5">Account Name:</dt>
                                    <dd class="col-sm-7">
                                        {{ $accountInfo['name'] ?? $account->label }}
                                    </dd>

                                    <dt class="col-sm-5">Status:</dt>
                                    <dd class="col-sm-7">
                                        @if($account->is_active)
                                            <span class="badge badge-success">
                                                <i class="fas fa-check-circle"></i> Active
                                            </span>
                                        @else
                                            <span class="badge badge-secondary">
                                                <i class="fas fa-pause-circle"></i> Inactive
                                            </span>
                                        @endif

                                        @if($account->is_verified)
                                            <span class="badge badge-success">
                                                <i class="fas fa-shield-alt"></i> Verified
                                            </span>
                                        @else
                                            <span class="badge badge-warning">
                                                <i class="fas fa-exclamation-circle"></i> Unverified
                                            </span>
                                        @endif
                                    </dd>

                                    <dt class="col-sm-5">Connected Since:</dt>
                                    <dd class="col-sm-7">
                                        {{ $account->created_at->format('M d, Y H:i') }}
                                    </dd>

                                    <dt class="col-sm-5">Last Updated:</dt>
                                    <dd class="col-sm-7">
                                        {{ $account->updated_at->format('M d, Y H:i') }}
                                    </dd>
                                </dl>
                            </div>

                            <!-- Verification Info -->
                            <div class="col-md-6">
                                <h5 class="font-weight-bold mb-3">
                                    <i class="fas fa-shield-alt"></i> Verification Details
                                </h5>
                                <dl class="row">
                                    <dt class="col-sm-5">Verified At:</dt>
                                    <dd class="col-sm-7">
                                        {{ $account->verified_at?->format('M d, Y H:i') ?? 'Not verified' }}
                                    </dd>

                                    <dt class="col-sm-5">Token Status:</dt>
                                    <dd class="col-sm-7">
                                        @if($account->token_expires_at)
                                            @if($account->token_expires_at < now())
                                                <span class="badge badge-danger">Expired</span>
                                            @elseif($account->token_expires_at < now()->addDays(7))
                                                <span class="badge badge-warning">Expiring Soon</span>
                                            @else
                                                <span class="badge badge-success">Valid</span>
                                            @endif
                                        @else
                                            <span class="badge badge-secondary">No expiry</span>
                                        @endif
                                    </dd>

                                    <dt class="col-sm-5">Token Expires:</dt>
                                    <dd class="col-sm-7">
                                        {{ $account->token_expires_at?->format('M d, Y H:i') ?? 'Unknown' }}
                                    </dd>
                                </dl>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Metrics Row -->
        <div class="row mb-3">
            <!-- Daily Limit -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-info">
                        <h3 class="card-title">Daily Sending Limit</h3>
                    </div>
                    <div class="card-body">
                        <div class="text-center mb-3">
                            <h2 class="text-info font-weight-bold">
                                {{ $account->daily_sent }} / {{ $account->daily_limit }}
                            </h2>
                            <small class="text-muted">emails sent today</small>
                        </div>
                        <div class="progress" style="height: 25px;">
                            @php
                                $percentage = ($account->daily_sent / $account->daily_limit) * 100;
                                $color = $percentage >= 90 ? 'danger' : ($percentage >= 70 ? 'warning' : 'success');
                            @endphp
                            <div class="progress-bar bg-{{ $color }}" style="width: {{ min($percentage, 100) }}%">
                                {{ round($percentage) }}%
                            </div>
                        </div>
                        <small class="text-muted mt-2 d-block">
                            {{ $account->daily_limit - $account->daily_sent }} remaining
                        </small>
                    </div>
                </div>
            </div>

            <!-- Success Rate -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-success">
                        <h3 class="card-title">Success Rate</h3>
                    </div>
                    <div class="card-body">
                        <div class="text-center mb-3">
                            <h2 class="text-success font-weight-bold">
                                {{ $account->success_rate ?? 0 }}%
                            </h2>
                            <small class="text-muted">delivery success</small>
                        </div>
                        <div class="progress" style="height: 25px;">
                            @php
                                $successColor = $account->success_rate >= 90 ? 'success' : ($account->success_rate >= 80 ? 'warning' : 'danger');
                            @endphp
                            <div class="progress-bar bg-{{ $successColor }}" style="width: {{ $account->success_rate ?? 0 }}%">
                                {{ $account->success_rate ?? 0 }}%
                            </div>
                        </div>
                        @if($account->success_rate < 80)
                            <div class="alert alert-warning mt-2 mb-0">
                                <small>
                                    <i class="fas fa-exclamation-triangle"></i>
                                    Low success rate - check your sending practices
                                </small>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Actions Row -->
        <div class="row mb-3">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header bg-secondary">
                        <h3 class="card-title">Account Actions</h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h5 class="font-weight-bold mb-3">
                                    <i class="fas fa-cogs"></i> Maintenance
                                </h5>
                                <div class="button-group mb-3">
                                    @if(!$account->is_verified)
                                        <button class="btn btn-warning btn-sm verify-account" data-id="{{ $account->id }}">
                                            <i class="fas fa-shield-alt"></i> Verify Account
                                        </button>
                                    @else
                                        <span class="badge badge-success">
                                        <i class="fas fa-check-circle"></i> Verified
                                    </span>
                                    @endif

                                    <button class="btn btn-info btn-sm test-connection" data-id="{{ $account->id }}">
                                        <i class="fas fa-plug"></i> Test Connection
                                    </button>

                                    @if($account->token_expires_at && $account->token_expires_at < now()->addDays(7))
                                        <button class="btn btn-primary btn-sm refresh-token" data-id="{{ $account->id }}">
                                            <i class="fas fa-sync-alt"></i> Refresh Token
                                        </button>
                                    @endif
                                </div>
                            </div>

                            <div class="col-md-6">
                                <h5 class="font-weight-bold mb-3">
                                    <i class="fas fa-trash"></i> Danger Zone
                                </h5>
                                <button class="btn btn-danger btn-sm disconnect-account" data-id="{{ $account->id }}">
                                    <i class="fas fa-unlink"></i> Disconnect Account
                                </button>
                                <small class="text-muted d-block mt-2">
                                    This will remove the account from this application (Gmail account remains unchanged)
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Statistics -->
        <div class="row mb-3">
            <!-- Email Statistics -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Email Statistics</h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 text-center mb-3">
                                <h5 class="text-muted">Total Sent</h5>
                                <h3 class="text-primary font-weight-bold">
                                    {{ $account->total_sent ?? 0 }}
                                </h3>
                            </div>
                            <div class="col-md-6 text-center mb-3">
                                <h5 class="text-muted">Total Delivered</h5>
                                <h3 class="text-success font-weight-bold">
                                    {{ $account->total_delivered ?? 0 }}
                                </h3>
                            </div>
                            <div class="col-md-6 text-center">
                                <h5 class="text-muted">Total Bounced</h5>
                                <h3 class="text-danger font-weight-bold">
                                    {{ $account->total_bounced ?? 0 }}
                                </h3>
                            </div>
                            <div class="col-md-6 text-center">
                                <h5 class="text-muted">Total Failed</h5>
                                <h3 class="text-warning font-weight-bold">
                                    {{ $account->total_failed ?? 0 }}
                                </h3>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Rate Limits -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Rate Limit Information</h3>
                    </div>
                    <div class="card-body">
                        <dl class="row">
                            <dt class="col-sm-6">Daily Limit:</dt>
                            <dd class="col-sm-6">
                                <strong>{{ $account->daily_limit }}</strong> emails/day
                            </dd>

                            <dt class="col-sm-6">Per-Minute Limit:</dt>
                            <dd class="col-sm-6">
                                <strong>25</strong> emails/minute
                            </dd>

                            <dt class="col-sm-6">Remaining Today:</dt>
                            <dd class="col-sm-6">
                                <span class="badge badge-{{ $account->daily_sent >= $account->daily_limit ? 'danger' : 'success' }}">
                                    {{ $account->daily_limit - $account->daily_sent }}
                                </span>
                            </dd>

                            <dt class="col-sm-6">Reset Time:</dt>
                            <dd class="col-sm-6">
                                <small class="text-muted">Midnight (UTC)</small>
                            </dd>
                        </dl>
                    </div>
                </div>
            </div>
        </div>

        <!-- Information Cards -->
        <div class="row">
            <!-- Security Info -->
            <div class="col-md-6">
                <div class="card card-primary">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-lock"></i> Security Information
                        </h3>
                    </div>
                    <div class="card-body">
                        <ul class="list-unstyled">
                            <li class="mb-2">
                                <i class="fas fa-check-circle text-success"></i>
                                <strong>OAuth 2.0 Authentication</strong>
                                <br>
                                <small class="text-muted">Your password is never stored</small>
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-check-circle text-success"></i>
                                <strong>Access Tokens</strong>
                                <br>
                                <small class="text-muted">Automatically refreshed when needed</small>
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-check-circle text-success"></i>
                                <strong>Encrypted Storage</strong>
                                <br>
                                <small class="text-muted">Tokens are encrypted in database</small>
                            </li>
                            <li>
                                <i class="fas fa-check-circle text-success"></i>
                                <strong>Revoke Anytime</strong>
                                <br>
                                <small class="text-muted">Disconnect to revoke access immediately</small>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Usage Guidelines -->
            <div class="col-md-6">
                <div class="card card-info">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-lightbulb"></i> Usage Guidelines
                        </h3>
                    </div>
                    <div class="card-body">
                        <ul class="list-unstyled">
                            <li class="mb-2">
                                <strong>⏰ Respect Rate Limits</strong>
                                <br>
                                <small class="text-muted">Keep daily sending under limit to avoid blocks</small>
                            </li>
                            <li class="mb-2">
                                <strong>📊 Monitor Health</strong>
                                <br>
                                <small class="text-muted">Check health status regularly from dashboard</small>
                            </li>
                            <li class="mb-2">
                                <strong>✅ Verify Recipients</strong>
                                <br>
                                <small class="text-muted">Ensure email addresses are valid before sending</small>
                            </li>
                            <li>
                                <strong>🔄 Refresh Tokens</strong>
                                <br>
                                <small class="text-muted">Tokens expire in 1 hour and refresh automatically</small>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Test Connection Modal -->
    <div class="modal fade" id="testModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Test Connection</h5>
                    <button type="button" class="close" data-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>
                <div class="modal-body" id="testContent">
                    <div class="text-center">
                        <div class="spinner-border text-primary" role="status">
                            <span class="sr-only">Testing...</span>
                        </div>
                        <p class="mt-2 text-muted">Testing connection...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('js')
    <script>
        $(document).ready(function() {
            // Test connection
            $('.test-connection').click(function() {
                var accountId = $(this).data('id');
                $('#testModal').modal('show');

                $.ajax({
                    url: '/gmail/accounts/' + accountId + '/test',
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        $('#testContent').html(`
                            <div class="text-center">
                                <i class="fas fa-check-circle text-success fa-3x mb-3"></i>
                                <h5>Connection Successful!</h5>
                                <p class="text-muted">Your Gmail account is properly connected.</p>
                            </div>
                        `);
                        setTimeout(function() {
                            $('#testModal').modal('hide');
                            showSuccess(response.message);
                        }, 1500);
                    },
                    error: function(xhr) {
                        $('#testContent').html(`
                            <div class="text-center">
                                <i class="fas fa-times-circle text-danger fa-3x mb-3"></i>
                                <h5>Connection Failed</h5>
                                <p class="text-muted">${xhr.responseJSON.message || 'Unable to connect to Gmail'}</p>
                            </div>
                        `);
                        setTimeout(function() {
                            $('#testModal').modal('hide');
                            showError('Connection test failed');
                        }, 2000);
                    }
                });
            });

            // Verify account
            $('.verify-account').click(function() {
                var accountId = $(this).data('id');
                confirmAction('Verify this Gmail account?', function() {
                    $.ajax({
                        url: '/gmail/accounts/' + accountId + '/verify',
                        type: 'POST',
                        data: {
                            _token: '{{ csrf_token() }}'
                        },
                        beforeSend: function() {
                            showLoading();
                        },
                        success: function(response) {
                            hideLoading();
                            showSuccess(response.message);
                            setTimeout(function() {
                                location.reload();
                            }, 1500);
                        },
                        error: function(xhr) {
                            hideLoading();
                            showError(xhr.responseJSON.message || 'Failed to verify account');
                        }
                    });
                });
            });

            // Refresh token
            $('.refresh-token').click(function() {
                var accountId = $(this).data('id');
                confirmAction('Refresh authentication token?', function() {
 
                    $.ajax({
                        url: '/gmail/accounts/' + accountId + '/refresh',
                        type: 'POST',
                        data: {
                            _token: '{{ csrf_token() }}'
                        },
                        beforeSend: function() {
                            showLoading();
                        },
                        success: function(response) {
                            hideLoading();
                            showSuccess(response.message);
                            setTimeout(function() {
                                location.reload();
                            }, 1500);
                        },
                        error: function(xhr) {
                            hideLoading();
                            showError(xhr.responseJSON.message || 'Failed to refresh token');
                        }
                    });
                });
            });

            // Disconnect account
            $('.disconnect-account').click(function() {
                var accountId = $(this).data('id');
                confirmAction('Disconnect this Gmail account? You can reconnect anytime.', function() {
                    $.ajax({
                        url: '/api/gmail/' + accountId,
                        type: 'DELETE',
                        data: {
                            _token: '{{ csrf_token() }}'
                        },
                        beforeSend: function() {
                            showLoading();
                        },
                        success: function(response) {
                            hideLoading();
                            showSuccess(response.message);
                            setTimeout(function() {
                                window.location.href = '{{ route("gmail.accounts.index") }}';
                            }, 1500);
                        },
                        error: function(xhr) {
                            hideLoading();
                            showError(xhr.responseJSON.message || 'Failed to disconnect account');
                        }
                    });
                });
            });
        });
    </script>
@endpush

@push('styles')
    <style>
        .card-outline {
            border-top: 3px solid;
        }
        .progress {
            background-color: #e9ecef;
        }
        .button-group {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        .button-group .btn {
            white-space: nowrap;
        }
        dl.row {
            margin-bottom: 0;
        }
        dl.row dt {
            font-weight: 600;
        }
    </style>
@endpush
