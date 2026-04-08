@extends('adminlte::page')

@section('title', 'Campaign Reports')
@section('page_title', 'Campaign Reports')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Campaign Reports</li>
@endsection

@section('content')
    <div class="container-fluid">
        <!-- Summary Stats -->
        <div class="row mb-3">
            <div class="col-md-3">
                <div class="info-box">
                    <span class="info-box-icon bg-primary">
                        <i class="fas fa-envelope-open"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Total Campaigns</span>
                        <span class="info-box-number">{{ $summary['total_campaigns'] }}</span>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="info-box">
                    <span class="info-box-icon bg-info">
                        <i class="fas fa-envelope"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Total Emails Sent</span>
                        <span class="info-box-number">{{ $summary['total_emails_sent'] }}</span>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="info-box">
                    <span class="info-box-icon bg-success">
                        <i class="fas fa-reply"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Total Replies</span>
                        <span class="info-box-number">{{ $summary['total_replies'] }}</span>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="info-box">
                    <span class="info-box-icon bg-warning">
                        <i class="fas fa-dollar-sign"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Price Quotes</span>
                        <span class="info-box-number">{{ $summary['total_price_quotes'] }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Performance Metrics -->
        <div class="row mb-3">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Average Metrics</h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 text-center">
                                <h5 class="text-muted">Avg Reply Rate</h5>
                                <h3 class="text-primary font-weight-bold">
                                    {{ round($summary['average_reply_rate'], 2) }}%
                                </h3>
                            </div>
                            <div class="col-md-6 text-center">
                                <h5 class="text-muted">Avg Conversion Rate</h5>
                                <h3 class="text-success font-weight-bold">
                                    {{ round($summary['average_conversion_rate'], 2) }}%
                                </h3>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Best & Worst Performers</h3>
                    </div>
                    <div class="card-body">
                        @if($summary['best_performing'])
                            <div class="mb-3">
                                <h6 class="text-success font-weight-bold">
                                    <i class="fas fa-trophy"></i> Best Performing
                                </h6>
                                <p class="mb-1">
                                    <strong>{{ $summary['best_performing']->name }}</strong>
                                </p>
                                <small class="text-muted">
                                    Reply Rate: <strong>{{ round($summary['best_performing']->reply_rate, 2) }}%</strong>
                                </small>
                            </div>
                        @endif

                        @if($summary['worst_performing'])
                            <div>
                                <h6 class="text-warning font-weight-bold">
                                    <i class="fas fa-arrow-down"></i> Lowest Performing
                                </h6>
                                <p class="mb-1">
                                    <strong>{{ $summary['worst_performing']->name }}</strong>
                                </p>
                                <small class="text-muted">
                                    Reply Rate: <strong>{{ round($summary['worst_performing']->reply_rate, 2) }}%</strong>
                                </small>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Campaigns Table -->
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">All Campaigns</h3>
                        <div class="card-tools">
                            <input type="text" class="form-control form-control-sm" id="campaignSearch"
                                   placeholder="Search campaigns..." style="width: 200px;">
                        </div>
                    </div>
                    <div class="card-body p-0">
                        @if($campaigns->count() > 0)
                            <div class="table-responsive">
                                <table class="table table-hover table-bordered">
                                    <thead>
                                    <tr>
                                        <th>Campaign Name</th>
                                        <th>Template</th>
                                        <th>Status</th>
                                        <th>Progress</th>
                                        <th>Emails Sent</th>
                                        <th>Replies</th>
                                        <th>Reply Rate</th>
                                        <th>Quotes</th>
                                        <th>Conv. Rate</th>
                                        <th>Actions</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @foreach($campaigns as $campaign)
                                        <tr>
                                            <td>
                                                <a href="{{ route('campaigns.show', $campaign) }}">
                                                    <strong>{{ $campaign->name }}</strong>
                                                </a>
                                            </td>
                                            <td>
                                                @if($campaign->primaryTemplate)
                                                    <small>{{ $campaign->primaryTemplate->name }}</small>
                                                @else
                                                    <small class="text-muted">-</small>
                                                @endif
                                            </td>
                                            <td>
                                        <span class="badge badge-{{ $campaign->status === 'running' ? 'success' : ($campaign->status === 'completed' ? 'info' : 'secondary') }}">
                                            {{ ucfirst($campaign->status) }}
                                        </span>
                                            </td>
                                            <td>
                                                <div style="width: 120px;">
                                                    <small>{{ $campaign->sent_count }} / {{ $campaign->target_count }}</small>
                                                    <div class="progress" style="height: 18px;">
                                                        <div class="progress-bar bg-{{ $campaign->progress_percentage >= 75 ? 'success' : ($campaign->progress_percentage >= 50 ? 'warning' : 'info') }}"
                                                             style="width: {{ min($campaign->progress_percentage, 100) }}%">
                                                            {{ round($campaign->progress_percentage) }}%
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <strong>{{ $campaign->sent_count }}</strong>
                                            </td>
                                            <td>
                                                <strong class="text-success">{{ $campaign->replied_count }}</strong>
                                            </td>
                                            <td>
                                        <span class="badge badge-{{ $campaign->reply_rate >= 20 ? 'success' : ($campaign->reply_rate >= 10 ? 'warning' : 'danger') }}">
                                            {{ round($campaign->reply_rate, 2) }}%
                                        </span>
                                            </td>
                                            <td>
                                                <strong class="text-warning">{{ $campaign->price_shared_count }}</strong>
                                            </td>
                                            <td>
                                        <span class="badge badge-info">
                                            {{ round($campaign->conversion_rate, 2) }}%
                                        </span>
                                            </td>
                                            <td>
                                                <a href="{{ route('campaigns.show', $campaign) }}" class="btn btn-sm btn-info">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="alert alert-info text-center py-5 m-0">
                                <i class="fas fa-inbox fa-3x mb-3 d-block text-muted"></i>
                                <h5>No campaigns yet</h5>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            // Search functionality
            $('#campaignSearch').on('keyup', function() {
                var searchText = $(this).val().toLowerCase();
                $('tbody tr').each(function() {
                    var row = $(this);
                    var campaignName = row.find('td:first').text().toLowerCase();
                    row.toggle(campaignName.includes(searchText));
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
