@extends('adminlte::page')

@section('title', 'Gmail Accounts')
@section('page_title', 'Gmail Accounts')

@section('content_header')
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">Gmail Accounts</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item active">Gmail Accounts</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
@endsection
 

@section('content')
    <div class="container-fluid">
        <!-- Header & Stats -->
        <div class="row mb-3">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header bg-primary">
                        <h3 class="card-title">Connected Gmail Accounts</h3>
                        <div class="card-tools">
                            <a href="{{ route('gmail.accounts.create') }}" class="btn btn-success btn-sm">
                                <i class="fas fa-plus"></i> Connect Account
                            </a>
                            <a href="{{ route('gmail.accounts.health') }}" class="btn btn-info btn-sm ml-2">
                                <i class="fas fa-heartbeat"></i> Health Check
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        @if($accounts->count() > 0)
                            <div class="row mb-4">
                                <div class="col-md-3">
                                    <div class="info-box">
                                    <span class="info-box-icon bg-info">
                                        <i class="fas fa-envelope"></i>
                                    </span>
                                        <div class="info-box-content">
                                            <span class="info-box-text">Total Accounts</span>
                                            <span class="info-box-number">{{ $accounts->count() }}</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="info-box">
                                    <span class="info-box-icon bg-success">
                                        <i class="fas fa-check-circle"></i>
                                    </span>
                                        <div class="info-box-content">
                                            <span class="info-box-text">Active</span>
                                            <span class="info-box-number">{{ $accounts->where('is_active', true)->count() }}</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="info-box">
                                    <span class="info-box-icon bg-warning">
                                        <i class="fas fa-shield-alt"></i>
                                    </span>
                                        <div class="info-box-content">
                                            <span class="info-box-text">Verified</span>
                                            <span class="info-box-number">{{ $accounts->where('is_verified', true)->count() }}</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="info-box">
                                    <span class="info-box-icon bg-danger">
                                        <i class="fas fa-exclamation-triangle"></i>
                                    </span>
                                        <div class="info-box-content">
                                            <span class="info-box-text">Issues</span>
                                            <span class="info-box-number">
                                            {{ $accounts->where('health_status', '!=', 'healthy')->count() }}
                                        </span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Accounts Grid -->
                            <div class="row">
                                @foreach($accounts as $account)
                                    <div class="col-md-6 col-lg-4 mb-3">
                                        <div class="card card-outline card-{{ $account->health_color }} h-100">
                                            <div class="card-header">
                                                <h3 class="card-title">
                                                    <i class="fab fa-google text-danger"></i>
                                                    {{ $account->label }}
                                                </h3>
                                                <div class="card-tools">
                                                    @if($account->health_status === 'healthy')
                                                        <span class="badge badge-success">
                                                    <i class="fas fa-heart"></i> Healthy
                                                </span>
                                                    @else
                                                        <span class="badge badge-{{ $account->health_color }}">
                                                    <i class="fas fa-exclamation-circle"></i>
                                                    {{ ucfirst(str_replace('_', ' ', $account->health_status)) }}
                                                </span>
                                                    @endif
                                                </div>
                                            </div>
                                            <div class="card-body">
                                                <!-- Email & Status -->
                                                <div class="mb-3">
                                                    <strong class="text-muted">Email Address</strong>
                                                    <p class="mb-0">
                                                        <a href="mailto:{{ $account->email }}">
                                                            {{ $account->email }}
                                                        </a>
                                                    </p>
                                                </div>

                                                <!-- Verification Status -->
                                                <div class="mb-3">
                                                    <strong class="text-muted">Status</strong>
                                                    <div class="mt-2">
                                                        @if($account->is_verified)
                                                            <span class="badge badge-success">
                                                        <i class="fas fa-check-circle"></i> Verified
                                                    </span>
                                                        @else
                                                            <span class="badge badge-warning">
                                                        <i class="fas fa-exclamation-circle"></i> Unverified
                                                    </span>
                                                        @endif

                                                        @if($account->is_active)
                                                            <span class="badge badge-info">
                                                        <i class="fas fa-power-off"></i> Active
                                                    </span>
                                                        @else
                                                            <span class="badge badge-secondary">
                                                        <i class="fas fa-pause-circle"></i> Inactive
                                                    </span>
                                                        @endif
                                                    </div>
                                                </div>

                                                <!-- Sending Limits -->
                                                <div class="mb-3">
                                                    <strong class="text-muted">Daily Limit</strong>
                                                    <div class="mt-2">
                                                        <small>
                                                            {{ $account->daily_sent }} / {{ $account->daily_limit }}
                                                        </small>
                                                        <div class="progress" style="height: 20px;">
                                                            @php
                                                                $percentage = ($account->daily_sent / $account->daily_limit) * 100;
                                                                $color = $percentage >= 90 ? 'danger' : ($percentage >= 70 ? 'warning' : 'success');
                                                            @endphp
                                                            <div class="progress-bar bg-{{ $color }}"
                                                                 style="width: {{ min($percentage, 100) }}%">
                                                                {{ round($percentage) }}%
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>

                                                <!-- Success Rate -->
                                                <div class="mb-3">
                                                    <strong class="text-muted">Success Rate</strong>
                                                    <p class="mb-0 mt-2">
                                                <span class="badge badge-{{ $account->success_rate >= 90 ? 'success' : ($account->success_rate >= 80 ? 'warning' : 'danger') }}">
                                                    {{ $account->success_rate ?? 0 }}%
                                                </span>
                                                    </p>
                                                </div>

                                                <!-- Token Status -->
                                                @if($account->token_expires_at)
                                                    <div class="mb-3">
                                                        <strong class="text-muted">Token Expires</strong>
                                                        <p class="mb-0 mt-2">
                                                            <small>
                                                                @if($account->token_expires_at < now())
                                                                    <span class="badge badge-danger">Expired</span>
                                                                @elseif($account->token_expires_at < now()->addDays(7))
                                                                    <span class="badge badge-warning">Expiring Soon</span>
                                                                @else
                                                                    <span class="badge badge-success">Valid</span>
                                                                @endif
                                                                {{ $account->token_expires_at->format('M d, Y') }}
                                                            </small>
                                                        </p>
                                                    </div>
                                                @endif

                                                <!-- Connection Status -->
                                                <div class="mb-3">
                                                    <strong class="text-muted">Connected</strong>
                                                    <p class="mb-0 mt-2">
                                                        <small class="text-muted">
                                                            {{ $account->created_at->format('M d, Y H:i') }}
                                                        </small>
                                                    </p>
                                                </div>
                                            </div>

                                            <div class="card-footer">
                                                <a href="{{ route('gmail.accounts.show', $account) }}" class="btn btn-sm btn-primary">
                                                    <i class="fas fa-eye"></i> View Details
                                                </a>
                                                <button class="btn btn-sm btn-info test-connection" data-id="{{ $account->id }}">
                                                    <i class="fas fa-plug"></i> Test
                                                </button>
                                                <button class="btn btn-sm btn-danger disconnect-account" data-id="{{ $account->id }}">
                                                    <i class="fas fa-unlink"></i> Disconnect
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="alert alert-info text-center py-5">
                                <i class="fas fa-inbox fa-3x mb-3 d-block text-muted"></i>
                                <h5>No Gmail Accounts Connected</h5>
                                <p class="text-muted mb-0">
                                    Connect your first Gmail account to start sending emails.
                                </p>
                                <a href="{{ route('gmail.accounts.create') }}" class="btn btn-primary btn-sm mt-3">
                                    <i class="fas fa-plus"></i> Connect Account
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Guidelines Card -->
        <div class="row">
            <div class="col-md-12">
                <div class="card card-primary">
                    <div class="card-header">
                        <h3 class="card-title">Gmail Account Guidelines</h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h5 class="font-weight-bold mb-3">
                                    <i class="fas fa-lightbulb text-warning"></i> Best Practices
                                </h5>
                                <ul class="list-unstyled">
                                    <li class="mb-2">
                                        <i class="fas fa-check text-success"></i>
                                        Use dedicated Gmail accounts for outreach campaigns
                                    </li>
                                    <li class="mb-2">
                                        <i class="fas fa-check text-success"></i>
                                        Keep daily sending under 200 emails to avoid rate limits
                                    </li>
                                    <li class="mb-2">
                                        <i class="fas fa-check text-success"></i>
                                        Monitor success rates and health status regularly
                                    </li>
                                    <li class="mb-2">
                                        <i class="fas fa-check text-success"></i>
                                        Refresh tokens before expiration
                                    </li>
                                </ul>
                            </div>
                            <div class="col-md-6">
                                <h5 class="font-weight-bold mb-3">
                                    <i class="fas fa-exclamation-triangle text-danger"></i> Important Notes
                                </h5>
                                <ul class="list-unstyled">
                                    <li class="mb-2">
                                        <i class="fas fa-info-circle text-info"></i>
                                        Gmail API has daily rate limits per account
                                    </li>
                                    <li class="mb-2">
                                        <i class="fas fa-info-circle text-info"></i>
                                        Access tokens expire after 1 hour and refresh automatically
                                    </li>
                                    <li class="mb-2">
                                        <i class="fas fa-info-circle text-info"></i>
                                        Enable "Less secure app access" if using regular Gmail
                                    </li>
                                    <li class="mb-2">
                                        <i class="fas fa-info-circle text-info"></i>
                                        Use App Passwords if 2FA is enabled
                                    </li>
                                </ul>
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
            // Test connection
            $('.test-connection').click(function() {
                var accountId = $(this).data('id');
                var btn = $(this);

                $.ajax({
                    url: '/api/gmail/' + accountId + '/test',
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    beforeSend: function() {
                        btn.prop('disabled', true);
                        showLoading();
                    },
                    success: function(response) {
                        hideLoading();
                        btn.prop('disabled', false);
                        showSuccess(response.message);
                        setTimeout(function() {
                            location.reload();
                        }, 1500);
                    },
                    error: function(xhr) {
                        hideLoading();
                        btn.prop('disabled', false);
                        showError(xhr.responseJSON.message || 'Connection test failed');
                    }
                });
            });

            // Disconnect account
            $('.disconnect-account').click(function() {
                var accountId = $(this).data('id');
                confirmAction('Disconnect this Gmail account?', function() {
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
                                location.reload();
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
        .info-box {
            margin-bottom: 15px;
        }
        .card-outline {
            border-top: 3px solid;
        }
        .progress {
            background-color: #e9ecef;
        }
        .card-header .card-tools {
            position: absolute;
            right: 1rem;
            top: 0.5rem;
        }
    </style>
@endpush
