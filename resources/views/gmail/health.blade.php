@extends('adminlte::page')

@section('title', 'Gmail Accounts Health')
@section('page_title', 'Gmail Accounts Health Check')

@section('content_header')
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">Health Check</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('gmail.accounts.index') }}">Gmail Accounts</a></li>
                        <li class="breadcrumb-item active">Health Check</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
@endsection


@section('content')
    <div class="container-fluid">
        <!-- Overview Stats -->
        <div class="row mb-3">
            <div class="col-md-3">
                <div class="info-box">
                    <span class="info-box-icon bg-info">
                        <i class="fas fa-envelope"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Total Accounts</span>
                        <span class="info-box-number">{{ $stats['total'] }}</span>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="info-box">
                    <span class="info-box-icon bg-success">
                        <i class="fas fa-heart"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Healthy</span>
                        <span class="info-box-number">{{ $stats['healthy'] }}</span>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="info-box">
                    <span class="info-box-icon bg-warning">
                        <i class="fas fa-exclamation-circle"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Issues</span>
                        <span class="info-box-number">
                            {{ $stats['total'] - $stats['healthy'] }}
                        </span>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="info-box">
                    <span class="info-box-icon bg-danger">
                        <i class="fas fa-ban"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Limit Reached</span>
                        <span class="info-box-number">{{ $stats['limit_reached'] }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Health Chart -->
        <div class="row mb-3">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Health Overview</h3>
                    </div>
                    <div class="card-body">
                        <canvas id="healthChart" height="80"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Accounts Health Table -->
        <div class="row mb-3">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Account Health Details</h3>
                    </div>
                    <div class="card-body">
                        @if($accounts->count() > 0)
                            <div class="table-responsive">
                                <table class="table table-hover table-bordered">
                                    <thead>
                                    <tr>
                                        <th>Account</th>
                                        <th>Status</th>
                                        <th>Daily Limit</th>
                                        <th>Success Rate</th>
                                        <th>Token</th>
                                        <th>Health</th>
                                        <th>Actions</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @foreach($accounts as $account)
                                        <tr>
                                            <td>
                                                <a href="{{ route('gmail.accounts.show', $account) }}">
                                                    <strong>{{ $account->label }}</strong>
                                                </a>
                                                <br>
                                                <small class="text-muted">{{ $account->email }}</small>
                                            </td>
                                            <td>
                                                @if($account->is_active)
                                                    <span class="badge badge-success">Active</span>
                                                @else
                                                    <span class="badge badge-secondary">Inactive</span>
                                                @endif
                                            </td>
                                            <td>
                                                <div style="width: 150px;">
                                                    <small>{{ $account->daily_sent }} / {{ $account->daily_limit }}</small>
                                                    <div class="progress" style="height: 18px;">
                                                        @php
                                                            $percentage = ($account->daily_sent / $account->daily_limit) * 100;
                                                            $color = $percentage >= 90 ? 'danger' : ($percentage >= 70 ? 'warning' : 'success');
                                                        @endphp
                                                        <div class="progress-bar bg-{{ $color }}" style="width: {{ min($percentage, 100) }}%">
                                                            {{ round($percentage) }}%
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                        <span class="badge badge-{{ $account->success_rate >= 90 ? 'success' : ($account->success_rate >= 80 ? 'warning' : 'danger') }}">
                                            {{ $account->success_rate ?? 0 }}%
                                        </span>
                                            </td>
                                            <td>
                                                @if($account->token_expires_at)
                                                    @if($account->token_expires_at < now())
                                                        <span class="badge badge-danger">
                                                    <i class="fas fa-times-circle"></i> Expired
                                                </span>
                                                    @elseif($account->token_expires_at < now()->addDays(1))
                                                        <span class="badge badge-danger">
                                                    <i class="fas fa-exclamation-circle"></i> Expiring
                                                </span>
                                                    @elseif($account->token_expires_at < now()->addDays(7))
                                                        <span class="badge badge-warning">
                                                    <i class="fas fa-clock"></i> Soon
                                                </span>
                                                    @else
                                                        <span class="badge badge-success">
                                                    <i class="fas fa-check-circle"></i> Valid
                                                </span>
                                                    @endif
                                                @else
                                                    <span class="badge badge-secondary">Unknown</span>
                                                @endif
                                            </td>
                                            <td>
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
                                            </td>
                                            <td>
                                                <a href="{{ route('gmail.accounts.show', $account) }}" class="btn btn-sm btn-info" title="View">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="alert alert-info text-center">
                                <i class="fas fa-inbox"></i> No Gmail accounts connected
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Issue Recommendations -->
        <div class="row">
            <div class="col-md-12">
                <div class="card card-warning">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-lightbulb"></i> Health Check Recommendations
                        </h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h5 class="font-weight-bold mb-2">
                                    <i class="fas fa-heart text-success"></i> Healthy Status
                                </h5>
                                <ul class="list-unstyled text-muted">
                                    <li><i class="fas fa-check"></i> Account is active and verified</li>
                                    <li><i class="fas fa-check"></i> Daily sending limit not reached</li>
                                    <li><i class="fas fa-check"></i> Success rate is above 80%</li>
                                    <li><i class="fas fa-check"></i> Token is valid and not expiring soon</li>
                                </ul>
                            </div>

                            <div class="col-md-6">
                                <h5 class="font-weight-bold mb-2">
                                    <i class="fas fa-exclamation-circle text-warning"></i> Issues & Fixes
                                </h5>
                                <ul class="list-unstyled text-muted">
                                    <li><i class="fas fa-check"></i> <strong>Limit Reached:</strong> Wait until daily reset at midnight UTC</li>
                                    <li><i class="fas fa-check"></i> <strong>Token Expiring:</strong> Click refresh token button immediately</li>
                                    <li><i class="fas fa-check"></i> <strong>Low Success:</strong> Check recipient email addresses</li>
                                    <li><i class="fas fa-check"></i> <strong>Unverified:</strong> Complete account verification process</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Health Status Legend -->
        <div class="row">
            <div class="col-md-12">
                <div class="card card-secondary">
                    <div class="card-header">
                        <h3 class="card-title">Health Status Legend</h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3 text-center mb-3">
                                <div class="health-badge">
                                    <span class="badge badge-success badge-lg" style="font-size: 14px; padding: 10px 15px;">
                                        <i class="fas fa-heart"></i> Healthy
                                    </span>
                                    <p class="text-muted mt-2 small">All systems operational</p>
                                </div>
                            </div>

                            <div class="col-md-3 text-center mb-3">
                                <div class="health-badge">
                                    <span class="badge badge-warning badge-lg" style="font-size: 14px; padding: 10px 15px;">
                                        <i class="fas fa-exclamation-circle"></i> Warning
                                    </span>
                                    <p class="text-muted mt-2 small">Some limits approaching</p>
                                </div>
                            </div>

                            <div class="col-md-3 text-center mb-3">
                                <div class="health-badge">
                                    <span class="badge badge-danger badge-lg" style="font-size: 14px; padding: 10px 15px;">
                                        <i class="fas fa-times-circle"></i> Critical
                                    </span>
                                    <p class="text-muted mt-2 small">Immediate action needed</p>
                                </div>
                            </div>

                            <div class="col-md-3 text-center mb-3">
                                <div class="health-badge">
                                    <span class="badge badge-secondary badge-lg" style="font-size: 14px; padding: 10px 15px;">
                                        <i class="fas fa-pause-circle"></i> Inactive
                                    </span>
                                    <p class="text-muted mt-2 small">Account is paused</p>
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
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
    <script>
        $(document).ready(function() {
            // Health Chart
            @php
                $healthStats = [
                    'healthy' => $stats['healthy'] ?? 0,
                    'limit_reached' => $stats['limit_reached'] ?? 0,
                    'issues' => max(0, ($stats['total'] ?? 0) - ($stats['healthy'] ?? 0) - ($stats['limit_reached'] ?? 0))
                ];
            @endphp

            const healthCtx = document.getElementById('healthChart').getContext('2d');
            new Chart(healthCtx, {
                type: 'bar',
                data: {
                    labels: ['Healthy', 'Limit Reached', 'Other Issues'],
                    datasets: [{
                        label: 'Account Count',
                        data: [
                            {{ $healthStats['healthy'] }},
                            {{ $healthStats['limit_reached'] }},
                            {{ $healthStats['issues'] }}
                        ],
                        backgroundColor: [
                            '#28a745',
                            '#ffc107',
                            '#dc3545'
                        ],
                        borderColor: '#333',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    indexAxis: 'x',
                    plugins: {
                        legend: {
                            display: true,
                            position: 'top'
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                stepSize: 1
                            }
                        }
                    }
                }
            });
        });
    </script>
@endpush

@push('styles')
    <style>
        .info-box {
            margin-bottom: 15px;
        }
        .health-badge {
            padding: 15px;
            border: 1px solid #dee2e6;
            border-radius: 4px;
            height: 100%;
        }
        .table-responsive {
            overflow-x: auto;
        }
        .badge-lg {
            display: inline-block;
        }
    </style>
@endpush
