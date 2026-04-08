@extends('adminlte::page')

@section('title', $campaign->name)
@section('page_title', $campaign->name)

@section('content_header')
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">{{ $campaign->name }}</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('campaigns.index') }}">Campaigns</a></li>
                        <li class="breadcrumb-item active">{{ $campaign->name }}</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-8">
                <!-- Campaign Details Card -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Campaign Details</h3>
                        <div class="card-tools">
                            <div class="btn-group">
                                @if($campaign->status == 'draft')
                                    <a href="{{ route('campaigns.edit', $campaign) }}" class="btn btn-sm btn-warning">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <button class="btn btn-sm btn-success launch-campaign" data-id="{{ $campaign->id }}">
                                        <i class="fas fa-rocket"></i> Launch
                                    </button>
                                @endif
                                @if($campaign->status == 'running')
                                    <button class="btn btn-sm btn-warning pause-campaign" data-id="{{ $campaign->id }}">
                                        <i class="fas fa-pause"></i> Pause
                                    </button>
                                @endif
                                @if($campaign->status == 'paused')
                                    <button class="btn btn-sm btn-success resume-campaign" data-id="{{ $campaign->id }}">
                                        <i class="fas fa-play"></i> Resume
                                    </button>
                                @endif
                                @if(in_array($campaign->status, ['draft', 'completed', 'failed']))
                                    <button class="btn btn-sm btn-danger delete-campaign" data-id="{{ $campaign->id }}">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <table class="table table-bordered">
                                    <tr>
                                        <th width="40%">Status</th>
                                        <td>
                                        <span class="badge badge-{{ $campaign->status_color }}">
                                            {{ ucfirst($campaign->status) }}
                                        </span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>Type</th>
                                        <td>{{ ucfirst(str_replace('_', ' ', $campaign->type)) }}</td>
                                    </tr>
                                    <tr>
                                        <th>Target Count</th>
                                        <td>{{ $campaign->target_count }}</td>
                                    </tr>
                                    <tr>
                                        <th>Progress</th>
                                        <td>
                                            <div class="progress progress-sm">
                                                <div class="progress-bar bg-{{ $campaign->progress_color }}"
                                                     style="width: {{ $campaign->progress_percentage }}%"></div>
                                            </div>
                                            <small>{{ $campaign->sent_count }}/{{ $campaign->target_count }} ({{ $campaign->progress_percentage }}%)</small>
                                        </td>
                                    </tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <table class="table table-bordered">
                                    <tr>
                                        <th width="40%">Created</th>
                                        <td>{{ $campaign->created_at->format('M d, Y H:i') }}</td>
                                    </tr>
                                    @if($campaign->started_at)
                                        <tr>
                                            <th>Started</th>
                                            <td>{{ $campaign->started_at->format('M d, Y H:i') }}</td>
                                        </tr>
                                    @endif
                                    @if($campaign->completed_at)
                                        <tr>
                                            <th>Completed</th>
                                            <td>{{ $campaign->completed_at->format('M d, Y H:i') }}</td>
                                        </tr>
                                    @endif
                                    @if($campaign->scheduled_for)
                                        <tr>
                                            <th>Scheduled For</th>
                                            <td>{{ $campaign->scheduled_for->format('M d, Y H:i') }}</td>
                                        </tr>
                                    @endif
                                </table>
                            </div>
                        </div>

                        @if($campaign->description)
                            <div class="row mt-3">
                                <div class="col-md-12">
                                    <h5>Description</h5>
                                    <p>{{ $campaign->description }}</p>
                                </div>
                            </div>
                        @endif

                        @if($campaign->filters)
                            <div class="row mt-3">
                                <div class="col-md-12">
                                    <h5>Blogger Filters</h5>
                                    <div class="row">
                                        @if(isset($campaign->filters['min_dr']) || isset($campaign->filters['max_dr']))
                                            <div class="col-md-3">
                                                <strong>DR Range:</strong>
                                                {{ $campaign->filters['min_dr'] ?? '0' }} - {{ $campaign->filters['max_dr'] ?? '100' }}
                                            </div>
                                        @endif
                                        @if(isset($campaign->filters['niche']))
                                            <div class="col-md-3">
                                                <strong>Niche:</strong> {{ $campaign->filters['niche'] }}
                                            </div>
                                        @endif
                                        @if(isset($campaign->filters['country']))
                                            <div class="col-md-3">
                                                <strong>Country:</strong> {{ strtoupper($campaign->filters['country']) }}
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Performance Stats Card -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Performance Statistics</h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3 col-sm-6">
                                <div class="info-box">
                                    <span class="info-box-icon bg-info"><i class="fas fa-paper-plane"></i></span>
                                    <div class="info-box-content">
                                        <span class="info-box-text">Sent</span>
                                        <span class="info-box-number">{{ $stats['sent'] }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3 col-sm-6">
                                <div class="info-box">
                                    <span class="info-box-icon bg-success"><i class="fas fa-envelope-open"></i></span>
                                    <div class="info-box-content">
                                        <span class="info-box-text">Opened</span>
                                        <span class="info-box-number">{{ $stats['opened'] }}</span>
                                        <span class="info-box-text">{{ $stats['open_rate'] }}% Rate</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3 col-sm-6">
                                <div class="info-box">
                                    <span class="info-box-icon bg-warning"><i class="fas fa-reply"></i></span>
                                    <div class="info-box-content">
                                        <span class="info-box-text">Replied</span>
                                        <span class="info-box-number">{{ $stats['replied'] }}</span>
                                        <span class="info-box-text">{{ $stats['reply_rate'] }}% Rate</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3 col-sm-6">
                                <div class="info-box">
                                    <span class="info-box-icon bg-danger"><i class="fas fa-dollar-sign"></i></span>
                                    <div class="info-box-content">
                                        <span class="info-box-text">Price Quotes</span>
                                        <span class="info-box-number">{{ $stats['price_shared'] }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Emails Card -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Recent Emails</h3>
                        <div class="card-tools">
                            <a href="{{ route('campaigns.index') }}" class="btn btn-sm btn-primary">
                                View All
                            </a>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-striped">
                            <thead>
                            <tr>
                                <th>Blogger</th>
                                <th>Status</th>
                                <th>Sent</th>
                                <th>Replied</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($campaign->sentEmails as $email)
                                <tr>
                                    <td>
                                        <a href="{{ route('bloggers.show', $email->blogger_id) }}">
                                            {{ $email->blogger->name }}
                                        </a>
                                    </td>
                                    <td>
                                    <span class="badge badge-{{ $email->status == 'replied' ? 'success' : ($email->status == 'sent' ? 'info' : 'secondary') }}">
                                        {{ ucfirst($email->status) }}
                                    </span>
                                    </td>
                                    <td>{{ $email->sent_at ? $email->sent_at->format('M d, H:i') : 'Pending' }}</td>
                                    <td>
                                        @if($email->replied_at)
                                            {{ $email->replied_at->format('M d, H:i') }}
                                        @else
                                            <span class="text-muted">No reply</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <!-- Quick Actions Card -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Quick Actions</h3>
                    </div>
                    <div class="card-body">
                        <div class="list-group">
                            <a href="#" class="list-group-item list-group-item-action">
                                <i class="fas fa-chart-line mr-2"></i> View Detailed Analytics
                            </a>
                            <a href="#" class="list-group-item list-group-item-action">
                                <i class="fas fa-download mr-2"></i> Export Campaign Data
                            </a>
                            <a href="#" class="list-group-item list-group-item-action">
                                <i class="fas fa-sync mr-2"></i> Retry Failed Emails
                            </a>
                            @if($campaign->status == 'running')
                                <a href="#" class="list-group-item list-group-item-action text-warning pause-campaign" data-id="{{ $campaign->id }}">
                                    <i class="fas fa-pause mr-2"></i> Pause Campaign
                                </a>
                            @endif
                            @if($campaign->status == 'paused')
                                <a href="#" class="list-group-item list-group-item-action text-success resume-campaign" data-id="{{ $campaign->id }}">
                                    <i class="fas fa-play mr-2"></i> Resume Campaign
                                </a>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Price Quotes Card -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Recent Price Quotes</h3>
                    </div>
                    <div class="card-body p-0">
                        <ul class="products-list product-list-in-card pl-2 pr-2">
                            @foreach($campaign->priceQuotes as $quote)
                                <li class="item">
                                    <div class="product-img">
                                        <img src="{{ asset('vendor/adminlte/dist/img/default-150x150.png') }}" alt="Blogger" class="img-size-50">
                                    </div>
                                    <div class="product-info">
                                        <a href="{{ route('bloggers.show', $quote->blogger_id) }}" class="product-title">
                                            {{ $quote->blogger->name }}
                                            <span class="badge badge-{{ $quote->intent == 'price_shared' ? 'success' : 'warning' }} float-right">
                                        ${{ $quote->guest_posting_price }}
                                    </span>
                                        </a>
                                        <span class="product-description">
                                    {{ ucfirst($quote->intent) }} - {{ ucfirst($quote->confidence) }} Confidence
                                </span>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>

                <!-- Campaign Info Card -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Campaign Information</h3>
                    </div>
                    <div class="card-body">
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                Primary Template
                                <span>
                                @if($campaign->primaryTemplate)
                                        <a href="{{ route('templates.show', $campaign->primaryTemplate) }}">
                                    {{ $campaign->primaryTemplate->name }}
                                </a>
                                    @else
                                        <span class="text-danger">Not Set</span>
                                    @endif
                            </span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                Follow-up Template
                                <span>
                                @if($campaign->followupTemplate)
                                        <a href="{{ route('templates.show', $campaign->followupTemplate) }}">
                                    {{ $campaign->followupTemplate->name }}
                                </a>
                                    @else
                                        <span class="text-muted">None</span>
                                    @endif
                            </span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                Priority
                                <span class="badge badge-{{ $campaign->priority >= 8 ? 'danger' : ($campaign->priority >= 5 ? 'warning' : 'info') }}">
                                {{ $campaign->priority }}/10
                            </span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                Average Reply Time
                                <span>
                                @if($stats['replied'] > 0)
                                        {{ round($campaign->sentEmails->whereNotNull('replied_at')->avg(function($email) {
                                            return $email->sent_at->diffInHours($email->replied_at);
                                        })) }} hours
                                    @else
                                        <span class="text-muted">N/A</span>
                                    @endif
                            </span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('js')
    <script>
        $(document).ready(function() {
            // Launch campaign
            $('.launch-campaign').click(function() {
                var campaignId = $(this).data('id');
                confirmAction('Are you sure you want to launch this campaign?', function() {
                    $.ajax({
                        url: '/campaigns/' + campaignId + '/launch',
                        type: 'POST',
                        data: {
                            _token: '{{ csrf_token() }}',
                            _method: 'POST'
                        },
                        success: function(response) {
                            showSuccess('Campaign launched successfully!');
                            setTimeout(function() {
                                location.reload();
                            }, 1500);
                        },
                        error: function(xhr) {
                            showError(xhr.responseJSON.message || 'Failed to launch campaign');
                        }
                    });
                });
            });

            // Pause campaign
            $('.pause-campaign').click(function() {
                var campaignId = $(this).data('id');
                confirmAction('Are you sure you want to pause this campaign?', function() {
                    $.ajax({
                        url: '/campaigns/' + campaignId + '/pause',
                        type: 'POST',
                        data: {
                            _token: '{{ csrf_token() }}',
                            _method: 'POST'
                        },
                        success: function(response) {
                            showSuccess('Campaign paused successfully!');
                            setTimeout(function() {
                                location.reload();
                            }, 1500);
                        },
                        error: function(xhr) {
                            showError(xhr.responseJSON.message || 'Failed to pause campaign');
                        }
                    });
                });
            });

            // Resume campaign
            $('.resume-campaign').click(function() {
                var campaignId = $(this).data('id');
                confirmAction('Are you sure you want to resume this campaign?', function() {
                    $.ajax({
                        url: '/campaigns/' + campaignId + '/resume',
                        type: 'POST',
                        data: {
                            _token: '{{ csrf_token() }}',
                            _method: 'POST'
                        },
                        success: function(response) {
                            showSuccess('Campaign resumed successfully!');
                            setTimeout(function() {
                                location.reload();
                            }, 1500);
                        },
                        error: function(xhr) {
                            showError(xhr.responseJSON.message || 'Failed to resume campaign');
                        }
                    });
                });
            });

            // Delete campaign
            $('.delete-campaign').click(function() {
                var campaignId = $(this).data('id');
                confirmAction('Are you sure you want to delete this campaign? This action cannot be undone.', function() {
                    $.ajax({
                        url: '/campaigns/' + campaignId,
                        type: 'DELETE',
                        data: {
                            _token: '{{ csrf_token() }}',
                            _method: 'DELETE'
                        },
                        success: function(response) {
                            showSuccess('Campaign deleted successfully!');
                            setTimeout(function() {
                                window.location.href = '/campaigns';
                            }, 1500);
                        },
                        error: function(xhr) {
                            showError(xhr.responseJSON.message || 'Failed to delete campaign');
                        }
                    });
                });
            });
        });
    </script>
@endpush