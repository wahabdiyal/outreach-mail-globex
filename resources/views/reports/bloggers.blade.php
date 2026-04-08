@extends('adminlte::page')

@section('title', 'Blogger Analytics')
@section('page_title', 'Blogger Analytics & Reports')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Blogger Analytics</li>
@endsection

@section('content')
    <div class="container-fluid">
        <!-- Key Metrics -->
        <div class="row mb-3">
            <div class="col-md-3">
                <div class="info-box">
                    <span class="info-box-icon bg-danger">
                        <i class="fas fa-users"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Total Bloggers</span>
                        <span class="info-box-number">{{ $insights['total'] }}</span>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="info-box">
                    <span class="info-box-icon bg-success">
                        <i class="fas fa-check-circle"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Active Bloggers</span>
                        <span class="info-box-number">{{ $insights['by_status']['active'] ?? 0 }}</span>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="info-box">
                    <span class="info-box-icon bg-info">
                        <i class="fas fa-comments"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Has Replied</span>
                        <span class="info-box-number">{{ $insights['engagement_stats']['has_replied'] }}</span>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="info-box">
                    <span class="info-box-icon bg-warning">
                        <i class="fas fa-percentage"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Avg Reply Rate</span>
                        <span class="info-box-number">{{ round($insights['engagement_stats']['average_reply_rate'], 2) }}%</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Insights Charts -->
        <div class="row mb-3">
            <!-- Status Distribution -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Blogger Status Distribution</h3>
                    </div>
                    <div class="card-body">
                        <canvas id="statusChart" height="100"></canvas>
                    </div>
                </div>
            </div>

            <!-- Engagement Stats -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Engagement Summary</h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="text-center mb-3">
                                    <h6 class="text-muted">Never Contacted</h6>
                                    <h4 class="text-info font-weight-bold">
                                        {{ $insights['engagement_stats']['never_contacted'] }}
                                    </h4>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="text-center mb-3">
                                    <h6 class="text-muted">Contacted Once</h6>
                                    <h4 class="text-warning font-weight-bold">
                                        {{ $insights['engagement_stats']['contacted_once'] }}
                                    </h4>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="text-center mb-3">
                                    <h6 class="text-muted">Multiple Contacts</h6>
                                    <h4 class="text-success font-weight-bold">
                                        {{ $insights['engagement_stats']['contacted_multiple'] }}
                                    </h4>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="text-center">
                                    <h6 class="text-muted">Have Replied</h6>
                                    <h4 class="text-success font-weight-bold">
                                        {{ $insights['engagement_stats']['has_replied'] }}
                                    </h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- DR & Price Distribution -->
        <div class="row mb-3">
            <!-- Domain Rating Distribution -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Domain Rating Distribution</h3>
                    </div>
                    <div class="card-body">
                        <canvas id="drChart" height="80"></canvas>
                    </div>
                </div>
            </div>

            <!-- Price Distribution -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Guest Posting Price Distribution</h3>
                    </div>
                    <div class="card-body">
                        <canvas id="priceChart" height="80"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Top Niches -->
        <div class="row mb-3">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Top 10 Niches by Blogger Count</h3>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover table-bordered mb-0">
                                <thead>
                                <tr>
                                    <th>Niche</th>
                                    <th>Count</th>
                                    <th>Progress</th>
                                </tr>
                                </thead>
                                <tbody>
                                @forelse($insights['by_niche'] as $niche)
                                    <tr>
                                        <td>
                                            <strong>{{ $niche->niche }}</strong>
                                        </td>
                                        <td>
                                            <span class="badge badge-info">{{ $niche->count }}</span>
                                        </td>
                                        <td>
                                            <div style="width: 200px;">
                                                @php
                                                    $percentage = ($niche->count / $insights['total']) * 100;
                                                @endphp
                                                <div class="progress" style="height: 20px;">
                                                    <div class="progress-bar bg-info" style="width: {{ $percentage }}%">
                                                        {{ round($percentage, 1) }}%
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center text-muted">No niche data available</td>
                                    </tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bloggers List -->
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Blogger Database</h3>
                        <div class="card-tools">
                            <input type="text" class="form-control form-control-sm" id="bloggerSearch"
                                   placeholder="Search bloggers..." style="width: 200px;">
                        </div>
                    </div>
                    <div class="card-body p-0">
                        @if($bloggers->count() > 0)
                            <div class="table-responsive">
                                <table class="table table-hover table-bordered mb-0">
                                    <thead>
                                    <tr>
                                        <th>Blog Name</th>
                                        <th>Email</th>
                                        <th>Status</th>
                                        <th>Niche</th>
                                        <th>DR</th>
                                        <th>Price</th>
                                        <th>Contacts</th>
                                        <th>Replies</th>
                                        <th>Reply Rate</th>
                                        <th>Quality</th>
                                        <th>Actions</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @foreach($bloggers as $blogger)
                                        <tr>
                                            <td>
                                                <a href="{{ route('bloggers.show', $blogger) }}">
                                                    <strong>{{ $blogger->blog_name }}</strong>
                                                </a>
                                            </td>
                                            <td>
                                                <a href="mailto:{{ $blogger->email }}">
                                                    {{ $blogger->email }}
                                                </a>
                                            </td>
                                            <td>
                                        <span class="badge badge-{{ $blogger->status_color }}">
                                            {{ ucfirst($blogger->status) }}
                                        </span>
                                            </td>
                                            <td>
                                                <small class="text-muted">{{ $blogger->niche ?? '-' }}</small>
                                            </td>
                                            <td>
                                                <strong class="text-info">{{ $blogger->domain_rating ?? '-' }}</strong>
                                            </td>
                                            <td>
                                                @if($blogger->guest_posting_price > 0)
                                                    <span class="badge badge-warning">
                                                ${{ $blogger->guest_posting_price }}
                                            </span>
                                                @else
                                                    <small class="text-muted">-</small>
                                                @endif
                                            </td>
                                            <td>
                                                <strong>{{ $blogger->contact_count ?? 0 }}</strong>
                                            </td>
                                            <td>
                                                <strong class="text-success">{{ $blogger->reply_count ?? 0 }}</strong>
                                            </td>
                                            <td>
                                        <span class="badge badge-{{ $blogger->reply_rate_color }}">
                                            {{ round($blogger->reply_rate ?? 0, 2) }}%
                                        </span>
                                            </td>
                                            <td>
                                        <span class="badge badge-{{ $blogger->email_quality_color }}">
                                            {{ $blogger->email_quality_score ?? 0 }}/100
                                        </span>
                                            </td>
                                            <td>
                                                <a href="{{ route('bloggers.show', $blogger) }}" class="btn btn-sm btn-info">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>

                            <!-- Pagination -->
                            <div class="card-footer">
                                {{ $bloggers->links() }}
                            </div>
                        @else
                            <div class="alert alert-info text-center py-5 m-0">
                                <i class="fas fa-inbox fa-3x mb-3 d-block text-muted"></i>
                                <h5>No bloggers found</h5>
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
            // Status Chart
            @php
                $statusData = $insights['by_status'] ?? [];
            @endphp
            const statusCtx = document.getElementById('statusChart').getContext('2d');
            new Chart(statusCtx, {
                type: 'doughnut',
                data: {
                    labels: Object.keys(@json($statusData)),
                    datasets: [{
                        data: Object.values(@json($statusData)),
                        backgroundColor: [
                            '#28a745',
                            '#ffc107',
                            '#dc3545',
                            '#6c757d'
                        ]
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });

            // DR Chart
            const drCtx = document.getElementById('drChart').getContext('2d');
            new Chart(drCtx, {
                type: 'bar',
                data: {
                    labels: Object.keys(@json($insights['dr_distribution'])),
                    datasets: [{
                        label: 'Bloggers',
                        data: Object.values(@json($insights['dr_distribution'])),
                        backgroundColor: '#17a2b8',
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
                            display: false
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

            // Price Chart
            const priceCtx = document.getElementById('priceChart').getContext('2d');
            new Chart(priceCtx, {
                type: 'bar',
                data: {
                    labels: Object.keys(@json($insights['price_distribution'])),
                    datasets: [{
                        label: 'Bloggers',
                        data: Object.values(@json($insights['price_distribution'])),
                        backgroundColor: '#ffc107',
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
                            display: false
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

            // Search functionality
            $('#bloggerSearch').on('keyup', function() {
                var searchText = $(this).val().toLowerCase();
                $('tbody tr').each(function() {
                    var row = $(this);
                    var blogName = row.find('td').eq(0).text().toLowerCase();
                    var email = row.find('td').eq(1).text().toLowerCase();
                    row.toggle(blogName.includes(searchText) || email.includes(searchText));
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
        .table th {
            background-color: #f8f9fa;
            border-top: 2px solid #dee2e6;
        }
        .progress {
            background-color: #e9ecef;
        }
    </style>
@endpush

