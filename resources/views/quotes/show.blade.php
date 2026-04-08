@extends('adminlte::page')

@section('title', 'Price Quote Details')
@section('page_title', 'Price Quote Details')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('quotes.index') }}">Price Quotes</a></li>
    <li class="breadcrumb-item active">Details</li>
@endsection

@section('content')
    <div class="container-fluid">
        <!-- Header -->
        <div class="row mb-3">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header bg-primary">
                        <h3 class="card-title">Price Quote Details</h3>
                        <div class="card-tools">
                            <a href="{{ route('quotes.index') }}" class="btn btn-sm btn-default">
                                <i class="fas fa-arrow-left"></i> Back
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <!-- Blogger Info -->
                            <div class="col-md-6">
                                <h5 class="font-weight-bold mb-3">
                                    <i class="fas fa-user"></i> Blogger Information
                                </h5>
                                <dl class="row">
                                    <dt class="col-sm-5">Name:</dt>
                                    <dd class="col-sm-7">
                                        <a href="{{ route('bloggers.show', $quote->blogger) }}" class="font-weight-bold">
                                            {{ $quote->blogger->name }}
                                        </a>
                                    </dd>

                                    <dt class="col-sm-5">Email:</dt>
                                    <dd class="col-sm-7">
                                        <a href="mailto:{{ $quote->blogger->email }}">
                                            {{ $quote->blogger->email }}
                                        </a>
                                    </dd>

                                    <dt class="col-sm-5">Website:</dt>
                                    <dd class="col-sm-7">
                                        <a href="{{ $quote->blogger->website }}" target="_blank">
                                            {{ $quote->blogger->website }}
                                            <i class="fas fa-external-link-alt"></i>
                                        </a>
                                    </dd>

                                    <dt class="col-sm-5">Niche:</dt>
                                    <dd class="col-sm-7">
                                        <span class="badge badge-info">{{ $quote->blogger->niche }}</span>
                                    </dd>

                                    <dt class="col-sm-5">Domain Rating:</dt>
                                    <dd class="col-sm-7">
                                        @if($quote->blogger->domain_rating)
                                            <span class="badge badge-success">{{ $quote->blogger->domain_rating }}</span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </dd>
                                </dl>
                            </div>

                            <!-- Campaign Info -->
                            <div class="col-md-6">
                                <h5 class="font-weight-bold mb-3">
                                    <i class="fas fa-bullhorn"></i> Campaign Information
                                </h5>
                                <dl class="row">
                                    <dt class="col-sm-5">Campaign:</dt>
                                    <dd class="col-sm-7">
                                        <a href="{{ route('campaigns.show', $quote->campaign) }}" class="font-weight-bold">
                                            {{ $quote->campaign->name }}
                                        </a>
                                    </dd>

                                    <dt class="col-sm-5">Type:</dt>
                                    <dd class="col-sm-7">
                                        <span class="badge badge-light">{{ ucfirst(str_replace('_', ' ', $quote->campaign->type)) }}</span>
                                    </dd>

                                    <dt class="col-sm-5">Status:</dt>
                                    <dd class="col-sm-7">
                                        <span class="badge badge-{{ $quote->campaign->status_color }}">
                                            {{ ucfirst($quote->campaign->status) }}
                                        </span>
                                    </dd>

                                    <dt class="col-sm-5">Source Email:</dt>
                                    <dd class="col-sm-7">
                                        @if($quote->sentEmail)
                                            <a href="javascript:void(0)" class="view-email" data-id="{{ $quote->sentEmail->id }}">
                                                View Email
                                            </a>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </dd>

                                    <dt class="col-sm-5">Extracted At:</dt>
                                    <dd class="col-sm-7">
                                        {{ $quote->created_at->format('M d, Y H:i') }}
                                    </dd>
                                </dl>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Intent & Confidence -->
        <div class="row mb-3">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-info">
                        <h3 class="card-title">Quote Intent</h3>
                    </div>
                    <div class="card-body">
                        <div class="text-center mb-3">
                            <span class="badge badge-{{ $quote->intent_color }} badge-lg" style="font-size: 16px; padding: 10px 20px;">
                                <i class="fas fa-{{ $quote->intent_icon }}"></i>
                                {{ ucfirst(str_replace('_', ' ', $quote->intent)) }}
                            </span>
                        </div>
                        <p class="text-muted text-center mb-0">
                            @switch($quote->intent)
                                @case('price_shared')
                                    Blogger has shared their pricing information
                                    @break
                                @case('asks_for_offer')
                                    Blogger is asking for a price offer
                                    @break
                                @case('negotiate')
                                    Blogger wants to negotiate the price
                                    @break
                                @case('accepted')
                                    Blogger has accepted the offer
                                    @break
                                @case('rejected')
                                    Blogger has rejected the offer
                                    @break
                                @default
                                    Unknown intent
                            @endswitch
                        </p>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-warning">
                        <h3 class="card-title">Confidence Level</h3>
                    </div>
                    <div class="card-body">
                        <div class="text-center mb-3">
                            <span class="badge badge-{{ $quote->confidence == 'high' ? 'success' : ($quote->confidence == 'medium' ? 'warning' : 'danger') }} badge-lg"
                                  style="font-size: 16px; padding: 10px 20px;">
                                <i class="fas fa-{{ $quote->confidence_icon }}"></i>
                                {{ ucfirst($quote->confidence) }}
                            </span>
                        </div>
                        <p class="text-muted text-center mb-0">
                            @switch($quote->confidence)
                                @case('high')
                                    We are very confident in this price information
                                    @break
                                @case('medium')
                                    We have moderate confidence in this information
                                    @break
                                @case('low')
                                    We have low confidence - verify before use
                                    @break
                                @default
                                    Confidence level unknown
                            @endswitch
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pricing Details -->
        <div class="row mb-3">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header bg-success">
                        <h3 class="card-title">Pricing Information</h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3 text-center mb-3">
                                <h5 class="text-muted">Guest Posting</h5>
                                @if($quote->guest_posting_price)
                                    <h2 class="text-info font-weight-bold">
                                        ${{ number_format($quote->guest_posting_price, 2) }}
                                    </h2>
                                    <small class="text-muted">{{ strtoupper($quote->currency) }}</small>
                                @else
                                    <p class="text-muted">Not provided</p>
                                @endif
                            </div>

                            <div class="col-md-3 text-center mb-3">
                                <h5 class="text-muted">Link Insertion</h5>
                                @if($quote->link_insertion_price)
                                    <h2 class="text-info font-weight-bold">
                                        ${{ number_format($quote->link_insertion_price, 2) }}
                                    </h2>
                                    <small class="text-muted">{{ strtoupper($quote->currency) }}</small>
                                @else
                                    <p class="text-muted">Not provided</p>
                                @endif
                            </div>

                            <div class="col-md-3 text-center mb-3">
                                <h5 class="text-muted">Press Release</h5>
                                @if($quote->press_release_price)
                                    <h2 class="text-info font-weight-bold">
                                        ${{ number_format($quote->press_release_price, 2) }}
                                    </h2>
                                    <small class="text-muted">{{ strtoupper($quote->currency) }}</small>
                                @else
                                    <p class="text-muted">Not provided</p>
                                @endif
                            </div>

                            <div class="col-md-3 text-center mb-3">
                                <h5 class="text-muted">Currency</h5>
                                <h3 class="font-weight-bold">{{ strtoupper($quote->currency) }}</h3>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Verification Status -->
        <div class="row mb-3">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header bg-secondary">
                        <h3 class="card-title">Verification Status</h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <dl class="row">
                                    <dt class="col-sm-5">Status:</dt>
                                    <dd class="col-sm-7">
                                        @if($quote->is_verified)
                                            <span class="badge badge-success">
                                                <i class="fas fa-check-circle"></i> Verified
                                            </span>
                                        @else
                                            <span class="badge badge-warning">
                                                <i class="fas fa-exclamation-circle"></i> Unverified
                                            </span>
                                        @endif
                                    </dd>

                                    @if($quote->is_verified)
                                        <dt class="col-sm-5">Verified By:</dt>
                                        <dd class="col-sm-7">
                                            {{ $quote->verifier->name ?? 'System' }}
                                        </dd>

                                        <dt class="col-sm-5">Verified At:</dt>
                                        <dd class="col-sm-7">
                                            {{ $quote->verified_at?->format('M d, Y H:i') }}
                                        </dd>
                                    @endif
                                </dl>
                            </div>

                            <div class="col-md-6">
                                @if(!$quote->is_verified)
                                    <form id="verifyForm">
                                        <div class="form-group">
                                            <label>Verify Prices</label>
                                            <div class="custom-control custom-checkbox">
                                                <input type="checkbox" class="custom-control-input" id="verify_guest"
                                                       name="verify_prices[]" value="guest_posting_price">
                                                <label class="custom-control-label" for="verify_guest">
                                                    Guest Posting: ${{ number_format($quote->guest_posting_price ?? 0, 2) }}
                                                </label>
                                            </div>
                                            @if($quote->link_insertion_price)
                                                <div class="custom-control custom-checkbox">
                                                    <input type="checkbox" class="custom-control-input" id="verify_link"
                                                           name="verify_prices[]" value="link_insertion_price">
                                                    <label class="custom-control-label" for="verify_link">
                                                        Link Insertion: ${{ number_format($quote->link_insertion_price, 2) }}
                                                    </label>
                                                </div>
                                            @endif
                                            @if($quote->press_release_price)
                                                <div class="custom-control custom-checkbox">
                                                    <input type="checkbox" class="custom-control-input" id="verify_press"
                                                           name="verify_prices[]" value="press_release_price">
                                                    <label class="custom-control-label" for="verify_press">
                                                        Press Release: ${{ number_format($quote->press_release_price, 2) }}
                                                    </label>
                                                </div>
                                            @endif
                                        </div>
                                        <button type="submit" class="btn btn-success btn-sm" id="verifyBtn">
                                            <i class="fas fa-check"></i> Verify Selected
                                        </button>
                                    </form>
                                @else
                                    <div class="alert alert-success">
                                        <i class="fas fa-check-circle"></i> This quote has been verified
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quote Status -->
        <div class="row mb-3">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Quote Status & Actions</h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h5 class="font-weight-bold mb-2">Current Status</h5>
                                <span class="badge badge-{{ $quote->status == 'accepted' ? 'success' : ($quote->status == 'negotiating' ? 'warning' : 'secondary') }} badge-lg"
                                      style="font-size: 14px; padding: 8px 16px;">
                                    {{ ucfirst(str_replace('_', ' ', $quote->status)) }}
                                </span>
                            </div>

                            <div class="col-md-6">
                                <h5 class="font-weight-bold mb-2">Quick Actions</h5>
                                @if($quote->status !== 'negotiating')
                                    <button class="btn btn-warning btn-sm mark-negotiated" data-id="{{ $quote->id }}">
                                        <i class="fas fa-handshake"></i> Mark as Negotiating
                                    </button>
                                @endif
                                <button class="btn btn-danger btn-sm delete-quote" data-id="{{ $quote->id }}">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
 
@if($quote->notes)
    <div class="row mb-3">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header bg-light">
                    <h3 class="card-title">Notes</h3>
                </div>
                <div class="card-body">
                    <p class="text-muted">{{ $quote->notes }}</p>
                </div>
            </div>
        </div>
    </div>
    @endif
    </div>

    <!-- View Email Modal -->
    <div class="modal fade" id="emailModal" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Email Content</h5>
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
    @endsection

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
                            $('#emailContent').html(`
                            <div class="email-preview">
                                <div class="email-header" style="background: #f8f9fa; padding: 15px; border-bottom: 1px solid #dee2e6; margin-bottom: 15px;">
                                    <strong>Subject:</strong> ${response.subject}<br>
                                    <strong>From:</strong> ${response.from}<br>
                                    <strong>To:</strong> ${response.to}<br>
                                    <strong>Sent:</strong> ${response.sent_at}
                                </div>
                                <div class="email-body" style="padding: 15px;">
                                    ${response.body}
                                </div>
                            </div>
                        `);
                            $('#emailModal').modal('show');
                        },
                        error: function() {
                            showError('Failed to load email content');
                        }
                    });
                });

                // Verify form
                $('#verifyForm').submit(function(e) {
                    e.preventDefault();
                    var formData = $(this).serialize();

                    $.ajax({
                        url: '{{ route("quotes.verify", $quote) }}',
                        type: 'POST',
                        data: formData,
                        beforeSend: function() {
                            $('#verifyBtn').prop('disabled', true);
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
                            $('#verifyBtn').prop('disabled', false);
                            showError(xhr.responseJSON.message || 'Failed to verify quote');
                        }
                    });
                });

                // Mark as negotiated
                $('.mark-negotiated').click(function() {
                    var quoteId = $(this).data('id');
                    confirmAction('Mark this quote as negotiating?', function() {
                        $.ajax({
                            url: '/api/quotes/' + quoteId + '/negotiated',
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
                                showError(xhr.responseJSON.message || 'Failed to update status');
                            }
                        });
                    });
                });

                // Delete quote
                $('.delete-quote').click(function() {
                    var quoteId = $(this).data('id');
                    confirmAction('Delete this price quote?', function() {
                        $.ajax({
                            url: '/api/quotes/' + quoteId,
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
                                    window.location.href = '{{ route("quotes.index") }}';
                                }, 1500);
                            },
                            error: function(xhr) {
                                hideLoading();
                                showError(xhr.responseJSON.message || 'Failed to delete quote');
                            }
                        });
                    });
                });
            });
        </script>
    @endpush

    @push('styles')
        <style>
            .email-preview {
                background: white;
                border: 1px solid #dee2e6;
                border-radius: 4px;
            }
            .email-header {
                line-height: 1.8;
            }
            .email-body {
                line-height: 1.6;
            }
            .badge-lg {
                display: inline-block;
            }
            .info-box {
                margin-bottom: 15px;
            }
        </style>
    @endpush
    <!-- quotes/show.blade.php -->