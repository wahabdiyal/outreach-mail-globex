@extends('adminlte::page')

@section('title', 'Email Analytics')
@section('page_title', 'Email Analytics & Performance')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Email Analytics</li>
@endsection

@section('content')
    <div class="container-fluid">
        <!-- KPI Metrics -->
        <div class="row mb-3">
            <div class="col-md-2">
                <div class="info-box">
                    <span class="info-box-icon bg-primary">
                        <i class="fas fa-envelope"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Emails Sent</span>
                        <span class="info-box-number">{{ $stats['total_sent'] }}</span>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="info-box">
                    <span class="info-box-icon bg-info">
                        <i class="fas fa-check-circle"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Delivered</span>
                        <span class="info-box-number">{{ $stats['total_delivered'] }}</span>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="info-box">
                    <span class="info-box-icon bg-success">
                        <i class="fas fa-eye"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Opened</span>
                        <span class="info-box-number">{{ $stats['total_opened'] }}</span>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="info-box">
                    <span class="info-box-icon bg-warning">
                        <i class="fas fa-hand-pointer"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Clicked</span>
                        <span class="info-box-number">{{ $stats['total_clicked'] }}</span>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="info-box">
                    <span class="info-box-icon bg-success">
                        <i class="fas fa-reply"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Replied</span>
                        <span class="info-box-number">{{ $stats['total_replied'] }}</span>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="info-box">
                    <span class="info-box-icon bg-secondary">
                        <i class="fas fa-hourglass-half"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Avg Reply Time</span>
                        <span class="info-box-number">{{ round($stats['average_reply_time']) }}h</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Performance Rates -->
        <div class="row mb-3">
            <div class="col-md-3">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Delivery Rate</h3>
                    </div>
                    <div class="card-body text-center">
                        <h3 class="text-info font-weight-bold">{{ $stats['delivery_rate'] }}%</h3>
                        <div class="progress">
                            <div class="progress-bar bg-info" style="width: {{ $stats['delivery_rate'] }}%"></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Open Rate</h3>
                    </div>
                    <div class="card-body text-center">
                        <h3 class="text-success font-weight-bold">{{ $stats['open_rate'] }}%</h3>
                        <div class="progress">
                            <div class="progress-bar bg-success" style="width: {{ $stats['open_rate'] }}%"></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Click Rate</h3>
                    </div>
                    <div class="card-body text-center">
                        <h3 class="text-warning font-weight-bold">{{ $stats['click_rate'] }}%</h3>
                        <div class="progress">
                            <div class="progress-bar bg-warning" style="width: {{ $stats['click_rate'] }}%"></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Reply Rate</h3>
                    </div>
                    <div class="card-body text-center">
                        <h3 class="text-success font-weight-bold">{{ $stats['reply_rate'] }}%</h3>
                        <div class="progress">
                            <div class="progress-bar bg-success" style="width: {{ $stats['reply_rate'] }}%"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Performance Charts -->
        <div class="row mb-3">
            <!-- Daily Performance -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Daily Performance (Last 30 Days)</h3>
                    </div>
                    <div class="card-body">
                        <canvas id="dailyChart" height="80"></canvas>
                    </div>
                </div>
            </div>

            <!-- Hourly Performance -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Hourly Performance</h3>
                    </div>
                    <div class="card-body">
                        <canvas id="hourlyChart" height="80"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Template Performance -->
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Template Performance (Top 10)</h3>
                    </div>
                    <div class="card-body p-0">
                        @if($templatePerformance->count() > 0)
                            <div class="table-responsive">
                                <table class="table table-hover table-bordered mb-0">
                                    <thead>
                                    <tr>
                                        <th>Template Name</th>
                                        <th>Emails Sent</th>
                                        <th>Replies</th>
                                        <th>Reply Rate</th>
                                        <th>Avg Reply Time</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @foreach($templatePerformance as $template)
                                        <tr>
                                            <td>
                                                <strong>{{ $template->name }}</strong>
                                            </td>
                                            <td>
                                                <span class="badge badge-primary">{{ $template->sent }}</span>
                                            </td>
                                            <td>
                                                <span class="badge badge-success">{{ $template->replied ?? 0 }}</span>
                                            </td>
                                            <td>
                                                @php
                                                    $replyRate = $template->sent > 0 ? round(($template->replied / $template->sent) * 100, 2) : 0;
                                                @endphp
                                                <span class="badge badge-{{ $replyRate >= 20 ? 'success' : ($replyRate >= 10 ? 'warning' : 'danger') }}">
                                            {{ $replyRate }}%
                                        </span>
                                            </td>
                                            <td>
                                                <small class="text-muted">{{ $template->avg_reply_time ?? '-' }} hours</small>
                                            </td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="alert alert-info text-center py-5 m-0">
                                <i class="fas fa-inbox fa-3x mb-3 d-block text-muted"></i>
                                <h5>No template data available</h5>
                            </div>
                        @endif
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
            // Daily Performance Chart
            @php
                $dailyDates = $dailyPerformance->pluck('date')->toArray();
                $dailySent = $dailyPerformance->pluck('sent')->toArray();
                $dailyOpened = $dailyPerformance->pluck('opened')->toArray();
                $dailyReplied = $dailyPerformance->pluck('replied')->toArray();
            @endphp

            const dailyCtx = document.getElementById('dailyChart').getContext('2d');
            new Chart(dailyCtx, {
                type: 'line',
                data: {
                    labels: @json($dailyDates),
                    datasets: [
                        {
                            label: 'Emails Sent',
                            data: @json($dailySent),
                            borderColor: '#17a2b8',
                            backgroundColor: 'rgba(23, 162, 184, 0.1)',
                            borderWidth: 2,
                            fill: true,
                            tension: 0.4
                        },
                        {
                            label: 'Opened',
                            data: @json($dailyOpened),
                            borderColor: '#28a745',
                            backgroundColor: 'rgba(40, 167, 69, 0.1)',
                            borderWidth: 2,
                            fill: true,
                            tension: 0.4
                        },
                        {
                            label: 'Replied',
                            data: @json($dailyReplied),
                            borderColor: '#ffc107',
                            backgroundColor: 'rgba(255, 193, 7, 0.1)',
                            borderWidth: 2,
                            fill: true,
                            tension: 0.4
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: {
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

            // Hourly Performance Chart
            @php
                $hourlyHours = $hourlyPerformance->pluck('hour')->toArray();
                $hourlySent = $hourlyPerformance->pluck('sent')->toArray();
                $hourlyReplied = $hourlyPerformance->pluck('replied')->toArray();
            @endphp

            const hourlyCtx = document.getElementById('hourlyChart').getContext('2d');
            new Chart(hourlyCtx, {
                type: 'bar',
                data: {
                    labels: @json(array_map(fn($h) => $h . ':00', $hourlyHours)),
                    datasets: [
                        {
                            label: 'Sent',
                            data: @json($hourlySent),
                            backgroundColor: '#17a2b8',
                            borderColor: '#333',
                            borderWidth: 1
                        },
                        {
                            label: 'Replied',
                            data: @json($hourlyReplied),
                            backgroundColor: '#28a745',
                            borderColor: '#333',
                            borderWidth: 1
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    indexAxis: 'x',
                    plugins: {
                        legend: {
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
        .table th {
            background-color: #f8f9fa;
            border-top: 2px solid #dee2e6;
        }
        .progress {
            background-color: #e9ecef;
            height: 25px;
        }
        .progress-bar {
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
        }
    </style>
@endpush
