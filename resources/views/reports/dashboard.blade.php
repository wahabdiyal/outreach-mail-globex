@extends('adminlte::page')

@section('title', 'Dashboard')
@section('page_title', 'Campaign Dashboard')

@section('breadcrumb')
    <li class="breadcrumb-item active">Dashboard</li>
@endsection

@section('content')
    <div class="container-fluid">
        <!-- Campaign Stats -->
        <div class="row mb-3">
            <div class="col-md-3">
                <div class="info-box">
                    <span class="info-box-icon bg-primary">
                        <i class="fas fa-envelope-open"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Total Campaigns</span>
                        <span class="info-box-number">{{ $stats['campaigns']['total'] }}</span>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="info-box">
                    <span class="info-box-icon bg-success">
                        <i class="fas fa-play-circle"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Running</span>
                        <span class="info-box-number">{{ $stats['campaigns']['running'] }}</span>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="info-box">
                    <span class="info-box-icon bg-info">
                        <i class="fas fa-check-circle"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Completed</span>
                        <span class="info-box-number">{{ $stats['campaigns']['completed'] }}</span>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="info-box">
                    <span class="info-box-icon bg-warning">
                        <i class="fas fa-reply"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Avg Reply Rate</span>
                        <span class="info-box-number">{{ round($stats['campaigns']['average_reply_rate'], 2) }}%</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Blogger & Email Stats -->
        <div class="row mb-3">
            <div class="col-md-3">
                <div class="info-box">
                    <span class="info-box-icon bg-danger">
                        <i class="fas fa-users"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Total Bloggers</span>
                        <span class="info-box-number">{{ $stats['bloggers']['total'] }}</span>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="info-box">
                    <span class="info-box-icon bg-success">
                        <i class="fas fa-check"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Active Bloggers</span>
                        <span class="info-box-number">{{ $stats['bloggers']['active'] }}</span>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="info-box">
                    <span class="info-box-icon bg-info">
                        <i class="fas fa-dollar-sign"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Have Pricing</span>
                        <span class="info-box-number">{{ $stats['bloggers']['has_price'] }}</span>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="info-box">
                    <span class="info-box-icon bg-secondary">
                        <i class="fas fa-comments"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Blogger Reply Rate</span>
                        <span class="info-box-number">{{ round($stats['bloggers']['average_reply_rate'], 2) }}%</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Email & Quote Stats -->
        <div class="row mb-3">
            <div class="col-md-3">
                <div class="info-box">
                    <span class="info-box-icon bg-primary">
                        <i class="fas fa-envelope"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Emails Sent</span>
                        <span class="info-box-number">{{ $stats['emails']['total_sent'] }}</span>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="info-box">
                    <span class="info-box-icon bg-warning">
                        <i class="fas fa-clock"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Sent Today</span>
                        <span class="info-box-number">{{ $stats['emails']['sent_today'] }}</span>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="info-box">
                    <span class="info-box-icon bg-success">
                        <i class="fas fa-reply-all"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Replied Today</span>
                        <span class="info-box-number">{{ $stats['emails']['replied_today'] }}</span>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="info-box">
                    <span class="info-box-icon bg-info">
                        <i class="fas fa-hourglass-half"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Avg Reply Time</span>
                        <span class="info-box-number">{{ round($stats['emails']['average_reply_time']) }}h</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quote Stats -->
        <div class="row mb-3">
            <div class="col-md-3">
                <div class="info-box">
                    <span class="info-box-icon bg-danger">
                        <i class="fas fa-file-invoice-dollar"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Price Quotes</span>
                        <span class="info-box-number">{{ $stats['quotes']['total'] }}</span>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="info-box">
                    <span class="info-box-icon bg-success">
                        <i class="fas fa-plus-circle"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Today's Quotes</span>
                        <span class="info-box-number">{{ $stats['quotes']['today'] }}</span>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="info-box">
                    <span class="info-box-icon bg-warning">
                        <i class="fas fa-dollar-sign"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Avg Price</span>
                        <span class="info-box-number">${{ round($stats['quotes']['average_price'], 2) }}</span>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="info-box">
                    <span class="info-box-icon bg-info">
                        <i class="fas fa-percentage"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Conversion Rate</span>
                        <span class="info-box-number">{{ $stats['quotes']['conversion_rate'] }}%</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Charts Row 1 -->
        <div class="row mb-3">
            <!-- Daily Performance Chart -->
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Daily Performance (Last 30 Days)</h3>
                    </div>
                    <div class="card-body">
                        <canvas id="performanceChart" height="80"></canvas>
                    </div>
                </div>
            </div>

            <!-- Quick Stats -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header bg-primary">
                        <h3 class="card-title">Quick Stats</h3>
                    </div>
                    <div class="card-body">
                        <dl class="row">
                            <dt class="col-sm-6">Today's Sends:</dt>
                            <dd class="col-sm-6">
                                <strong class="text-primary">{{ $stats['emails']['sent_today'] }}</strong>
                            </dd>

                            <dt class="col-sm-6">Today's Replies:</dt>
                            <dd class="col-sm-6">
                                <strong class="text-success">{{ $stats['emails']['replied_today'] }}</strong>
                            </dd>

                            <dt class="col-sm-6">Active Campaigns:</dt>
                            <dd class="col-sm-6">
                                <strong class="text-info">{{ $stats['campaigns']['running'] }}</strong>
                            </dd>

                            <dt class="col-sm-6">Bloggers w/ Price:</dt>
                            <dd class="col-sm-6">
                                <strong class="text-warning">{{ $stats['bloggers']['has_price'] }}</strong>
                            </dd>

                            <dt class="col-sm-6">New Quotes (Today):</dt>
                            <dd class="col-sm-6">
                                <strong class="text-danger">{{ $stats['quotes']['today'] }}</strong>
                            </dd>

                            <dt class="col-sm-6">Avg Reply Time:</dt>
                            <dd class="col-sm-6">
                                <strong class="text-secondary">{{ round($stats['emails']['average_reply_time']) }}h</strong>
                            </dd>
                        </dl>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Navigation -->
        <div class="row mb-3">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header bg-secondary">
                        <h3 class="card-title">Quick Navigation</h3>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-md-3 mb-2">
                                <a href="{{ route('reports.campaigns') }}" class="btn btn-outline-primary btn-block">
                                    <i class="fas fa-chart-line"></i> Campaign Reports
                                </a>
                            </div>
                            <div class="col-md-3 mb-2">
                                <a href="{{ route('reports.bloggers') }}" class="btn btn-outline-danger btn-block">
                                    <i class="fas fa-users"></i> Blogger Analytics
                                </a>
                            </div>
                            <div class="col-md-3 mb-2">
                                <a href="{{ route('reports.email') }}" class="btn btn-outline-info btn-block">
                                    <i class="fas fa-envelope"></i> Email Analytics
                                </a>
                            </div>
                            <div class="col-md-3 mb-2">
                                <a href="{{ route('reports.export') }}" class="btn btn-outline-success btn-block">
                                    <i class="fas fa-download"></i> Export Data
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Key Insights -->
        <div class="row">
            <div class="col-md-12">
                <div class="card card-primary">
                    <div class="card-header">
                        <h3 class="card-title">Key Insights</h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h5 class="font-weight-bold mb-2">
                                    <i class="fas fa-lightbulb text-warning"></i> Performance Summary
                                </h5>
                                <ul class="list-unstyled text-muted">
                                    <li class="mb-2">
                                        <i class="fas fa-envelope"></i>
                                        <strong>{{ $stats['emails']['total_sent'] }}</strong> total emails sent across all campaigns
                                    </li>
                                    <li class="mb-2">
                                        <i class="fas fa-reply"></i>
                                        <strong>{{ round($stats['campaigns']['average_reply_rate'], 2) }}%</strong> average reply rate on campaigns
                                    </li>
                                    <li class="mb-2">
                                        <i class="fas fa-hourglass-half"></i>
                                        Average response time is <strong>{{ round($stats['emails']['average_reply_time']) }} hours</strong>
                                    </li>
                                    <li>
                                        <i class="fas fa-dollar-sign"></i>
                                        <strong>{{ $stats['quotes']['conversion_rate'] }}%</strong> of replies include pricing information
                                    </li>
                                </ul>
                            </div>

                            <div class="col-md-6">
                                <h5 class="font-weight-bold mb-2">
                                    <i class="fas fa-chart-bar text-success"></i> Recommendations
                                </h5>
                                <ul class="list-unstyled text-muted">
                                    <li class="mb-2">
                                        📊 <strong>Review best campaigns:</strong> Analyze top performers for successful strategies
                                    </li>
                                    <li class="mb-2">
                                        📈 <strong>Track daily metrics:</strong> Monitor sending and reply patterns to optimize timing
                                    </li>
                                    <li class="mb-2">
                                        🎯 <strong>Focus on pricing:</strong> {{ $stats['bloggers']['has_price'] }} bloggers have pricing available
                                    </li>
                                    <li>
                                        ✉️ <strong>Test new templates:</strong> Different templates may have different reply rates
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
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
    <script>
        $(document).ready(function() {
            // Prepare chart data
            const dailyData = @json($dailyData);
            const dates = Object.keys(dailyData);
            const sentData = dates.map(d => dailyData[d].sent);
            const repliedData = dates.map(d => dailyData[d].replied);
            const quotesData = dates.map(d => dailyData[d].quotes);

            // Performance Chart
            const ctx = document.getElementById('performanceChart').getContext('2d');
            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: dates,
                    datasets: [
                        {
                            label: 'Emails Sent',
                            data: sentData,
                            borderColor: '#17a2b8',
                            backgroundColor: 'rgba(23, 162, 184, 0.1)',
                            borderWidth: 2,
                            fill: true,
                            tension: 0.4
                        },
                        {
                            label: 'Replies Received',
                            data: repliedData,
                            borderColor: '#28a745',
                            backgroundColor: 'rgba(40, 167, 69, 0.1)',
                            borderWidth: 2,
                            fill: true,
                            tension: 0.4
                        },
                        {
                            label: 'Price Quotes',
                            data: quotesData,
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
        });
    </script>
@endpush

@push('styles')
    <style>
        .info-box {
            margin-bottom: 15px;
        }
        .card {
            border-top: 3px solid #e9ecef;
        }
        .card-primary {
            border-top-color: #007bff;
        }
    </style>
@endpush
