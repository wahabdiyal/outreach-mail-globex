@extends('adminlte::page')

@section('title', $blogger->name)
@section('page_title', 'Blogger Profile')

<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0">{{ $blogger->name }}</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('bloggers.index') }}">Bloggers</a></li>
                    <li class="breadcrumb-item active">{{ $blogger->name }}</li>
                </ol>
            </div>
        </div>
    </div>
</div> 

@section('content')
    <div class="container-fluid">
        <!-- Profile Header -->
        <div class="row mb-3">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header bg-primary">
                        <h3 class="card-title font-weight-bold">{{ $blogger->name }}</h3>
                        <div class="card-tools">
                            <a href="{{ route('bloggers.edit', $blogger) }}" class="btn btn-sm btn-warning">
                                <i class="fas fa-edit"></i> Edit
                            </a>
                            <button class="btn btn-sm btn-danger delete-blogger" data-id="{{ $blogger->id }}">
                                <i class="fas fa-trash"></i> Delete
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <!-- Basic Info -->
                            <div class="col-md-6">
                                <div class="info-box">
                                    <span class="info-box-icon bg-info"><i class="fas fa-envelope"></i></span>
                                    <div class="info-box-content">
                                        <span class="info-box-text">Email</span>
                                        <span class="info-box-number">
                                            <a href="mailto:{{ $blogger->email }}">{{ $blogger->email }}</a>
                                            <br>
                                            <small class="text-muted">
                                                <i class="fas fa-envelope text-{{ $blogger->email_quality_color }}"></i>
                                                Quality: {{ $blogger->email_quality_score }}%
                                            </small>
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="info-box">
                                    <span class="info-box-icon bg-success"><i class="fas fa-globe"></i></span>
                                    <div class="info-box-content">
                                        <span class="info-box-text">Website</span>
                                        <span class="info-box-number">
                                            <a href="{{ $blogger->website }}" target="_blank">
                                                {{ parse_url($blogger->website, PHP_URL_HOST) }}
                                                <i class="fas fa-external-link-alt"></i>
                                            </a>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <!-- Niche & Country -->
                            <div class="col-md-6">
                                <div class="info-box">
                                    <span class="info-box-icon bg-warning"><i class="fas fa-tag"></i></span>
                                    <div class="info-box-content">
                                        <span class="info-box-text">Niche</span>
                                        <span class="info-box-number">{{ $blogger->niche ?? 'General' }}</span>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="info-box">
                                    <span class="info-box-icon bg-danger"><i class="fas fa-map-marker-alt"></i></span>
                                    <div class="info-box-content">
                                        <span class="info-box-text">Country</span>
                                        <span class="info-box-number">
                                            @if($blogger->country)
                                                <span class="badge badge-secondary">{{ strtoupper($blogger->country) }}</span>
                                            @else
                                                <span class="text-muted">Not specified</span>
                                            @endif
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Status -->
                        <div class="row mt-2">
                            <div class="col-md-12">
                                <h5 class="font-weight-bold mb-3">Status Information</h5>
                                <div class="d-flex gap-3">
                                    <div>
                                        <strong>Status:</strong>
                                        <span class="badge badge-{{ $blogger->status_color }} badge-lg">
                                            {{ ucfirst($blogger->status) }}
                                        </span>
                                    </div>
                                    <div>
                                        <strong>Last Contact:</strong>
                                        @if($blogger->last_contacted)
                                            <span class="badge badge-secondary">{{ $blogger->last_contacted->diffForHumans() }}</span>
                                        @else
                                            <span class="badge badge-light">Never</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- SEO & Traffic Metrics -->
        <div class="row mb-3">
            <div class="col-md-4">
                <div class="small-box bg-info">
                    <div class="inner">
                        <h3>{{ $blogger->domain_rating ?? 'N/A' }}</h3>
                        <p>Domain Rating (DR)</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="small-box bg-success">
                    <div class="inner">
                        <h3>{{ $blogger->monthly_traffic ? number_format($blogger->monthly_traffic) : 'N/A' }}</h3>
                        <p>Monthly Traffic</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-users"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="small-box bg-warning">
                    <div class="inner">
                        <h3>{{ $engagement['reply_rate'] ?? '0' }}%</h3>
                        <p>Reply Rate</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-reply"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pricing Information -->
        <div class="row mb-3">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header bg-success">
                        <h3 class="card-title">Pricing Information</h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="card card-outline card-primary">
                                    <div class="card-header">
                                        <h5 class="card-title">Guest Posting</h5>
                                    </div>
                                    <div class="card-body text-center">
                                        <h4 class="font-weight-bold">
                                            @if($blogger->guest_posting_price > 0)
                                                {{ $blogger->currency ?? 'USD' }} ${{ number_format($blogger->guest_posting_price, 2) }}
                                            @else
                                                <span class="text-muted">Not Available</span>
                                            @endif
                                        </h4>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="card card-outline card-success">
                                    <div class="card-header">
                                        <h5 class="card-title">Link Insertion</h5>
                                    </div>
                                    <div class="card-body text-center">
                                        <h4 class="font-weight-bold">
                                            @if($blogger->link_insertion_price > 0)
                                                {{ $blogger->currency ?? 'USD' }} ${{ number_format($blogger->link_insertion_price, 2) }}
                                            @else
                                                <span class="text-muted">Not Available</span>
                                            @endif
                                        </h4>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="card card-outline card-warning">
                                    <div class="card-header">
                                        <h5 class="card-title">Press Release</h5>
                                    </div>
                                    <div class="card-body text-center">
                                        <h4 class="font-weight-bold">
                                            @if($blogger->press_release_price > 0)
                                                {{ $blogger->currency ?? 'USD' }} ${{ number_format($blogger->press_release_price, 2) }}
                                            @else
                                                <span class="text-muted">Not Available</span>
                                            @endif
                                        </h4>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Engagement Stats -->
        <div class="row mb-3">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header bg-info">
                        <h3 class="card-title">Engagement Statistics</h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3">
                                <div class="text-center">
                                    <h3 class="text-info font-weight-bold">{{ $engagement['total_emails'] ?? 0 }}</h3>
                                    <p class="text-muted">Total Emails Sent</p>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="text-center">
                                    <h3 class="text-success font-weight-bold">{{ $engagement['replied'] ?? 0 }}</h3>
                                    <p class="text-muted">Replied</p>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="text-center">
                                    <h3 class="text-warning font-weight-bold">{{ $engagement['opened'] ?? 0 }}</h3>
                                    <p class="text-muted">Opened</p>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="text-center">
                                    <h3 class="text-danger font-weight-bold">{{ $engagement['clicked'] ?? 0 }}</h3>
                                    <p class="text-muted">Clicked</p>
                                </div>
                            </div>
                        </div>

                        <!-- Progress Bars -->
                        <div class="row mt-4">
                            <div class="col-md-12">
                                <h5 class="font-weight-bold">Engagement Rates</h5>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <p class="mb-2">
                                    <strong>Open Rate:</strong>
                                    @if($engagement['total_emails'] > 0)
                                        {{ round(($engagement['opened'] / $engagement['total_emails']) * 100, 2) }}%
                                    @else
                                        0%
                                    @endif
                                </p>
                                <div class="progress progress-sm">
                                    <div class="progress-bar bg-success"
                                         style="width: {{ $engagement['total_emails'] > 0 ? round(($engagement['opened'] / $engagement['total_emails']) * 100, 2) : 0 }}%">
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <p class="mb-2">
                                    <strong>Reply Rate:</strong>
                                    @if($engagement['total_emails'] > 0)
                                        {{ round(($engagement['replied'] / $engagement['total_emails']) * 100, 2) }}%
                                    @else
                                        0%
                                    @endif
                                </p>
                                <div class="progress progress-sm">
                                    <div class="progress-bar bg-info"
                                         style="width: {{ $engagement['total_emails'] > 0 ? round(($engagement['replied'] / $engagement['total_emails']) * 100, 2) : 0 }}%">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Email Activity -->
        @if($blogger->sentEmails->count() > 0)
            <div class="row mb-3">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-header bg-primary">
                            <h3 class="card-title">Recent Email Activity</h3>
                        </div>
                        <div class="card-body table-responsive p-0">
                            <table class="table table-hover">
                                <thead> 
<tr>
    <th>Campaign</th>
    <th>Template</th>
    <th>Status</th>
    <th>Sent Date</th>
    <th>Opened</th>
    <th>Clicked</th>
    <th>Replied</th>
    <th>Actions</th>
</tr>
</thead>
<tbody>
@foreach($blogger->sentEmails->take(10) as $email)
    <tr>
        <td>
            <a href="{{ route('campaigns.show', $email->campaign) }}">
                {{ $email->campaign->name }}
            </a>
        </td>
        <td>
            <span class="badge badge-light">{{ $email->template->name }}</span>
        </td>
        <td>
                                        <span class="badge badge-{{ $email->status == 'delivered' ? 'success' : ($email->status == 'failed' ? 'danger' : 'warning') }}">
                                            {{ ucfirst($email->status) }}
                                        </span>
        </td>
        <td>
            <small>{{ $email->sent_at?->format('M d, Y H:i') ?? 'N/A' }}</small>
        </td>
        <td>
            @if($email->opened_at)
                <i class="fas fa-check text-success"></i>
                <small>{{ $email->opened_at->diffForHumans() }}</small>
            @else
                <i class="fas fa-times text-muted"></i>
            @endif
        </td>
        <td>
            @if($email->clicked_at)
                <i class="fas fa-check text-success"></i>
                <small>{{ $email->clicked_at->diffForHumans() }}</small>
            @else
                <i class="fas fa-times text-muted"></i>
            @endif
        </td>
        <td>
            @if($email->replied_at)
                <i class="fas fa-check text-success"></i>
                <small>{{ $email->replied_at->diffForHumans() }}</small>
            @else
                <i class="fas fa-times text-muted"></i>
            @endif
        </td>
        <td>
            <a href="javascript:void(0)" class="btn btn-xs btn-info view-email" data-id="{{ $email->id }}">
                <i class="fas fa-eye"></i>
            </a>
        </td>
    </tr>
@endforeach
</tbody>
</table>
</div>
</div>
</div>
</div>
@endif

<!-- Price Quotes History -->
@if($blogger->priceQuotes->count() > 0)
    <div class="row mb-3">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header bg-primary">
                    <h3 class="card-title">Price Quotes History</h3>
                </div>
                <div class="card-body table-responsive p-0">
                    <table class="table table-hover">
                        <thead>
                        <tr>
                            <th>Campaign</th>
                            <th>Type</th>
                            <th>Price</th>
                            <th>Intent</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($blogger->priceQuotes->take(10) as $quote)
                            <tr>
                                <td>
                                    <a href="{{ route('campaigns.show', $quote->campaign) }}">
                                        {{ $quote->campaign->name }}
                                    </a>
                                </td>
                                <td>
                                    <span class="badge badge-info">{{ ucfirst(str_replace('_', ' ', $quote->type)) }}</span>
                                </td>
                                <td>
                                    <strong>{{ $quote->currency ?? 'USD' }} ${{ number_format($quote->price, 2) }}</strong>
                                </td>
                                <td>
                                        <span class="badge badge-{{ $quote->intent == 'accepted' ? 'success' : ($quote->intent == 'rejected' ? 'danger' : 'warning') }}">
                                            {{ ucfirst(str_replace('_', ' ', $quote->intent)) }}
                                        </span>
                                </td>
                                <td>
                                    <span class="badge badge-secondary">{{ ucfirst($quote->status) }}</span>
                                </td>
                                <td>
                                    <small>{{ $quote->created_at->format('M d, Y') }}</small>
                                </td>
                                <td>
                                    <a href="javascript:void(0)" class="btn btn-xs btn-info view-quote" data-id="{{ $quote->id }}">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endif

<!-- Associated Campaigns -->
@if($blogger->campaigns->count() > 0)
    <div class="row mb-3">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header bg-primary">
                    <h3 class="card-title">Associated Campaigns</h3>
                </div>
                <div class="card-body table-responsive p-0">
                    <table class="table table-hover">
                        <thead>
                        <tr>
                            <th>Campaign Name</th>
                            <th>Type</th>
                            <th>Status</th>
                            <th>Progress</th>
                            <th>Started</th>
                            <th>Actions</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($blogger->campaigns->take(10) as $campaign)
                            <tr>
                                <td>
                                    <a href="{{ route('campaigns.show', $campaign) }}">
                                        {{ $campaign->name }}
                                    </a>
                                </td>
                                <td>
                                    <span class="badge badge-light">{{ ucfirst(str_replace('_', ' ', $campaign->type)) }}</span>
                                </td>
                                <td>
                                        <span class="badge badge-{{ $campaign->status_color }}">
                                            {{ ucfirst($campaign->status) }}
                                        </span>
                                </td>
                                <td>
                                    <div class="progress progress-xs">
                                        <div class="progress-bar bg-success"
                                             style="width: {{ $campaign->progress_percentage }}%">
                                        </div>
                                    </div>
                                    <small>{{ $campaign->progress_percentage }}%</small>
                                </td>
                                <td>
                                    <small>{{ $campaign->started_at?->format('M d, Y') ?? 'Not started' }}</small>
                                </td>
                                <td>
                                    <a href="{{ route('campaigns.show', $campaign) }}" class="btn btn-xs btn-info">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endif

<!-- Notes Section -->
@if($blogger->notes)
    <div class="row mb-3">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header bg-secondary">
                    <h3 class="card-title">Notes</h3>
                </div>
                <div class="card-body">
                    <p>{{ $blogger->notes }}</p>
                </div>
            </div>
        </div>
    </div>
    @endif
    </div>

    <!-- View Email Modal -->
    <div class="modal fade" id="viewEmailModal" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Email Details</h5>
                    <button type="button" class="close" data-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>
                <div class="modal-body" id="emailContent">
                    <!-- Content loaded via AJAX -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- View Quote Modal -->
    <div class="modal fade" id="viewQuoteModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Quote Details</h5>
                    <button type="button" class="close" data-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>
                <div class="modal-body" id="quoteContent">
                    <!-- Content loaded via AJAX -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
    @endsection

    @push('styles')
        <style>
            .info-box {
                margin-bottom: 15px;
            }
            .progress-sm {
                height: 8px;
            }
            .gap-3 {
                gap: 15px;
            }
        </style>
    @endpush

    @push('scripts')
        <script>
            $(document).ready(function() {
                // View email
                $('.view-email').click(function() {
                    var emailId = $(this).data('id');
                    $.ajax({
                        url: '/api/emails/' + emailId,
                        type: 'GET',
                        success: function(response) {
                            $('#emailContent').html(response.html);
                            $('#viewEmailModal').modal('show');
                        },
                        error: function() {
                            showError('Failed to load email');
                        }
                    });
                });

                // View quote
                $('.view-quote').click(function() {
                    var quoteId = $(this).data('id');
                    $.ajax({
                        url: '/api/quotes/' + quoteId,
                        type: 'GET',
                        success: function(response) {
                            $('#quoteContent').html(response.html);
                            $('#viewQuoteModal').modal('show');
                        },
                        error: function() {
                            showError('Failed to load quote');
                        }
                    });
                });

                // Delete blogger
                $('.delete-blogger').click(function() {
                    var bloggerId = $(this).data('id');
                    confirmAction('Are you sure you want to delete this blogger? This action cannot be undone.', function() {
                        $.ajax({
                            url: '/api/bloggers/' + bloggerId,
                            type: 'DELETE',
                            data: {
                                _token: '{{ csrf_token() }}'
                            },
                            success: function(response) {
                                showSuccess(response.message);
                                setTimeout(function() {
                                    window.location.href = '{{ route("bloggers.index") }}';
                                }, 1500);
                            },
                            error: function(xhr) {
                                showError(xhr.responseJSON.message || 'Failed to delete blogger');
                            }
                        });
                    });
                });
            });
        </script>
    @endpush
