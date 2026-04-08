@extends('adminlte::page')
@section('title', 'Dashboard')
@section('page_title', 'Dashboard')

@section('breadcrumb')
    <li class="breadcrumb-item active">Dashboard</li>
@endsection

@section('content')
    <div class="container-fluid">
        <!-- Info boxes -->
        <div class="row">
            <div class="col-12 col-sm-6 col-md-3">
                <div class="info-box">
                    <span class="info-box-icon bg-info elevation-1"><i class="fas fa-rocket"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Campaigns</span>
                        <span class="info-box-number">
                            {{ $stats['campaigns']['total'] }}
                            <small>Total</small>
                        </span>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-md-3">
                <div class="info-box mb-3">
                    <span class="info-box-icon bg-success elevation-1"><i class="fas fa-users"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Bloggers</span>
                        <span class="info-box-number">{{ $stats['bloggers']['total'] }}</span>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-md-3">
                <div class="info-box mb-3">
                    <span class="info-box-icon bg-warning elevation-1"><i class="fas fa-envelope"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Emails Sent</span>
                        <span class="info-box-number">{{ $stats['emails']['sent_today'] }}</span>
                        <small>Today</small>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-md-3">
                <div class="info-box mb-3">
                    <span class="info-box-icon bg-danger elevation-1"><i class="fas fa-dollar-sign"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Avg. Price</span>
                        <span class="info-box-number">${{ number_format($stats['quotes']['average_price'], 2) }}</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Left col -->
            <div class="col-md-8">
                <!-- Campaign Performance -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Campaign Performance (Last 7 Days)</h3>
                        <div class="card-tools">
                            <button type="button" class="btn btn-tool" data-card-widget="collapse">
                                <i class="fas fa-minus"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="chart">
                            <canvas id="campaignChart" style="min-height: 250px; height: 250px; max-height: 250px; max-width: 100%;"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Recent Campaigns -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Recent Campaigns</h3>
                        <div class="card-tools">
                            <a href="{{ route('campaigns.create') }}" class="btn btn-sm btn-primary">
                                <i class="fas fa-plus"></i> New Campaign
                            </a>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        @forelse($recentCampaigns as $campaign)
                            @if($loop->first)
                                <table class="table table-striped table-hover">
                                    <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Status</th>
                                        <th>Progress</th>
                                        <th>Reply Rate</th>
                                        <th>Action</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @endif
                                    <tr>
                                        <td><strong>{{ $campaign->name }}</strong></td>
                                        <td>
                                    <span class="badge badge-{{ $campaign->status_color }}">
                                        {{ ucfirst($campaign->status) }}
                                    </span>
                                        </td>
                                        <td>
                                            <div class="progress progress-xs">
                                                <div class="progress-bar bg-{{ $campaign->progress_color }}"
                                                     style="width: {{ $campaign->progress_percentage }}%">
                                                </div>
                                            </div>
                                            <small>{{ $campaign->progress_percentage }}%</small>
                                        </td>
                                        <td>
                                    <span class="badge badge-{{ $campaign->reply_rate_color }}">
                                        {{ $campaign->reply_rate }}%
                                    </span>
                                        </td>
                                        <td>
                                            <a href="{{ route('campaigns.show', $campaign) }}" class="btn btn-sm btn-info">
                                                <i class="fas fa-eye"></i> View
                                            </a>
                                        </td>
                                    </tr>
                                    @if($loop->last)
                                    </tbody>
                                </table>
                            @endif
                        @empty
                            <div class="alert alert-info m-3">
                                <i class="fas fa-info-circle"></i> No campaigns yet.
                                <a href="{{ route('campaigns.create') }}">Create your first campaign</a>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- Right col -->
            <div class="col-md-4">
                <!-- Quick Stats -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Quick Stats</h3>
                    </div>
                    <div class="card-body">
                        <div class="list-group">
                            <div class="list-group-item">
                                <div class="d-flex w-100 justify-content-between">
                                    <h5 class="mb-1">Running Campaigns</h5>
                                    <span class="badge bg-success">{{ $stats['campaigns']['running'] }}</span>
                                </div>
                                <p class="mb-1 text-muted">Active campaigns sending emails</p>
                            </div>
                            <div class="list-group-item">
                                <div class="d-flex w-100 justify-content-between">
                                    <h5 class="mb-1">Today's Replies</h5>
                                    <span class="badge bg-info">{{ $stats['emails']['replied_today'] }}</span>
                                </div>
                                <p class="mb-1 text-muted">Email replies received today</p>
                            </div>
                            <div class="list-group-item">
                                <div class="d-flex w-100 justify-content-between">
                                    <h5 class="mb-1">New Quotes</h5>
                                    <span class="badge bg-warning">{{ $stats['quotes']['today'] }}</span>
                                </div>
                                <p class="mb-1 text-muted">Price quotes collected today</p>
                            </div>
                            <div class="list-group-item">
                                <div class="d-flex w-100 justify-content-between">
                                    <h5 class="mb-1">Email Limit</h5>
                                    <span class="badge bg-{{ $stats['limits']['remaining'] > 0 ? 'success' : 'danger' }}">
                                        {{ $stats['limits']['remaining'] }}/{{ $stats['limits']['daily'] }}
                                    </span>
                                </div>
                                <p class="mb-1 text-muted">Daily emails remaining</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Price Quotes -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Recent Price Quotes</h3>
                    </div>
                    <div class="card-body p-0">
                        @forelse($recentQuotes as $quote)
                            <div class="d-flex p-3 border-bottom">
                                <div class="mr-3">
                                    <i class="fas fa-tag fa-2x text-warning"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <a href="{{ route('bloggers.show', $quote->blogger_id) }}" class="h6 font-weight-bold">
                                        {{ $quote->blogger->name ?? 'Unknown' }}
                                    </a>
                                    <p class="text-muted small mb-0">
                                        {{ ucfirst($quote->intent) }} -
                                        <span class="badge badge-{{ $quote->intent_color }}">
                                            ${{ number_format($quote->guest_posting_price, 2) }}
                                        </span>
                                    </p>
                                </div>
                            </div>
                        @empty
                            <div class="alert alert-info m-3 mb-0">
                                No price quotes yet.
                            </div>
                        @endforelse
                    </div>
                    @if(count($recentQuotes) > 0)
                        <div class="card-footer text-center">
                            <a href="{{ route('quotes.index') }}" class="text-uppercase small">View All Quotes</a>
                        </div>
                    @endif
                </div>

                <!-- Gmail Accounts Status -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Gmail Accounts</h3>
                    </div>
                    <div class="card-body">
                        @forelse($gmailAccounts as $account)
                            <div class="mb-3">
                                <div class="d-flex justify-content-between mb-1">
                                    <small class="font-weight-bold">{{ $account->email }}</small>
                                    <small class="text-muted">
                                        {{ $account->daily_sent }}/{{ $account->daily_limit }}
                                    </small>
                                </div>
                                <div class="progress progress-sm">
                                    <div class="progress-bar bg-{{ $account->health_color }}"
                                         style="width: {{ min(100, ($account->daily_sent / $account->daily_limit) * 100) }}%">
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="alert alert-info mb-0">
                                No active Gmail accounts configured.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
    <script>
        $(function () {
            // Campaign Chart
            var ctx = document.getElementById('campaignChart');
            if (ctx) {
                new Chart(ctx.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: {!! json_encode($chartData['labels']) !!},
                        datasets: [
                            {
                                label: 'Emails Sent',
                                data: {!! json_encode($chartData['sent']) !!},
                                backgroundColor: '#3c8dbc',
                                borderColor: '#367fa9',
                                borderWidth: 1
                            },
                            {
                                label: 'Replies Received',
                                data: {!! json_encode($chartData['replied']) !!},
                                backgroundColor: '#00a65a',
                                borderColor: '#008d4c',
                                borderWidth: 1
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: true,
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
            }

            // Real-time updates every 30 seconds
            function updateDashboard() {
                axios.get('/api/dashboard/stats')
                    .then(function (response) {
                        var data = response.data;
                        // آپ یہاں DOM اپڈیٹ کر سکتے ہیں
                    })
                    .catch(function (error) {
                        console.error('Failed to update dashboard:', error);
                    });
            }

            // Initial update
            updateDashboard();

            // Update every 30 seconds
            setInterval(updateDashboard, 30000);
        });
    </script>
@endpush
