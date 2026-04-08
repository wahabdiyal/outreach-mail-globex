<!-- resources/views/quotes/index.blade.php -->
@extends('adminlte::page')
@section('title', 'Price Quotes')
@section('page_title', 'Price Quotes')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Price Quotes</li>
@endsection

@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-3 col-sm-6 col-12">
                <div class="info-box">
                    <span class="info-box-icon bg-info"><i class="fas fa-dollar-sign"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Total Quotes</span>
                        <span class="info-box-number">{{ $stats['total'] }}</span>
                    </div>
                </div>
            </div>

            <div class="col-md-3 col-sm-6 col-12">
                <div class="info-box">
                    <span class="info-box-icon bg-success"><i class="fas fa-check-circle"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Verified</span>
                        <span class="info-box-number">{{ $stats['verified'] }}</span>
                    </div>
                </div>
            </div>

            <div class="col-md-3 col-sm-6 col-12">
                <div class="info-box">
                    <span class="info-box-icon bg-warning"><i class="fas fa-exclamation-circle"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Unverified</span>
                        <span class="info-box-number">{{ $stats['unverified'] }}</span>
                    </div>
                </div>
            </div>

            <div class="col-md-3 col-sm-6 col-12">
                <div class="info-box">
                    <span class="info-box-icon bg-primary"><i class="fas fa-chart-line"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Avg. Price</span>
                        <span class="info-box-number">${{ number_format($stats['average_price'], 2) }}</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Price Quotes</h3>
                        <div class="card-tools">
                            <div class="btn-group">
                                <a href="{{ route('quotes.index') }}" class="btn btn-sm btn-outline-secondary {{ !request('intent') ? 'active' : '' }}">All</a>
                                <a href="{{ route('quotes.index', ['intent' => 'price_shared']) }}" class="btn btn-sm btn-outline-success {{ request('intent') == 'price_shared' ? 'active' : '' }}">Price Shared</a>
                                <a href="{{ route('quotes.index', ['intent' => 'asks_for_offer']) }}" class="btn btn-sm btn-outline-warning {{ request('intent') == 'asks_for_offer' ? 'active' : '' }}">Asks for Offer</a>
                                <a href="{{ route('quotes.index', ['intent' => 'negotiate']) }}" class="btn btn-sm btn-outline-info {{ request('intent') == 'negotiate' ? 'active' : '' }}">Negotiate</a>
                                <a href="{{ route('quotes.index', ['intent' => 'accepted']) }}" class="btn btn-sm btn-outline-primary {{ request('intent') == 'accepted' ? 'active' : '' }}">Accepted</a>
                                <a href="{{ route('quotes.index', ['intent' => 'rejected']) }}" class="btn btn-sm btn-outline-danger {{ request('intent') == 'rejected' ? 'active' : '' }}">Rejected</a>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <table id="quotesTable" class="table table-bordered table-hover">
                            <thead>
                            <tr>
                                <th>ID</th>
                                <th>Blogger</th>
                                <th>Intent</th>
                                <th>Prices</th>
                                <th>Confidence</th>
                                <th>Verified</th>
                                <th>Campaign</th>
                                <th>Received</th>
                                <th>Actions</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($quotes as $quote)
                                <tr>
                                    <td>{{ $quote->id }}</td>
                                    <td>
                                        <a href="{{ route('bloggers.show', $quote->blogger_id) }}" class="font-weight-bold">
                                            {{ $quote->blogger->name }}
                                        </a>
                                        <br>
                                        <small class="text-muted">{{ $quote->blogger->email }}</small>
                                    </td>
                                    <td>
                                    <span class="badge badge-{{ $quote->intent_color }}">
                                        <i class="fas fa-{{ $quote->intent_icon }}"></i>
                                        {{ ucfirst($quote->intent) }}
                                    </span>
                                        @if($quote->is_negotiated)
                                            <br>
                                            <small class="text-warning"><i class="fas fa-handshake"></i> Negotiated</small>
                                        @endif
                                    </td>
                                    <td>
                                        @if($quote->guest_posting_price > 0)
                                            <div class="small">
                                                <i class="fas fa-pen text-primary"></i> Guest Post: ${{ $quote->guest_posting_price }}
                                            </div>
                                        @endif
                                        @if($quote->link_insertion_price > 0)
                                            <div class="small">
                                                <i class="fas fa-link text-success"></i> Link Insertion: ${{ $quote->link_insertion_price }}
                                            </div>
                                        @endif
                                        @if($quote->press_release_price > 0)
                                            <div class="small">
                                                <i class="fas fa-newspaper text-warning"></i> Press Release: ${{ $quote->press_release_price }}
                                            </div>
                                        @endif
                                        @if($quote->currency != 'USD')
                                            <small class="text-muted">({{ $quote->currency }})</small>
                                        @endif
                                    </td>
                                    <td>
                                    <span class="badge badge-{{ $quote->confidence == 'high' ? 'success' : ($quote->confidence == 'medium' ? 'warning' : 'secondary') }}">
                                        <i class="fas fa-{{ $quote->confidence_icon }}"></i>
                                        {{ ucfirst($quote->confidence) }}
                                    </span>
                                    </td>
                                    <td>
                                        @if($quote->is_verified)
                                            <span class="badge badge-success">
                                        <i class="fas fa-check"></i> Verified
                                    </span>
                                            <br>
                                            <small class="text-muted">{{ $quote->verified_at->format('M d, Y') }}</small>
                                        @else
                                            <span class="badge badge-warning">
                                        <i class="fas fa-clock"></i> Unverified
                                    </span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($quote->campaign)
                                            <a href="{{ route('campaigns.show', $quote->campaign_id) }}" class="small">
                                                {{ Str::limit($quote->campaign->name, 20) }}
                                            </a>
                                        @else
                                            <span class="text-muted">N/A</span>
                                        @endif
                                    </td>
                                    <td>
                                        {{ $quote->created_at->diffForHumans() }}
                                        <br>
                                        <small class="text-muted">{{ $quote->created_at->format('M d, Y H:i') }}</small>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <button class="btn btn-info view-quote" data-id="{{ $quote->id }}" title="View Details">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            @if(!$quote->is_verified)
                                                <button class="btn btn-success verify-quote" data-id="{{ $quote->id }}" title="Verify">
                                                    <i class="fas fa-check"></i>
                                                </button>
                                            @endif
                                            @if($quote->intent == 'negotiate' && !$quote->is_negotiated)
                                                <button class="btn btn-warning mark-negotiated" data-id="{{ $quote->id }}" title="Mark as Negotiated">
                                                    <i class="fas fa-handshake"></i>
                                                </button>
                                            @endif
                                            <button class="btn btn-danger delete-quote" data-id="{{ $quote->id }}" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>

                        <div class="d-flex justify-content-center">
                            {{ $quotes->links() }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- View Quote Modal -->
    <div class="modal fade" id="viewQuoteModal" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Quote Details</h5>
                    <button type="button" class="close" data-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div id="quoteDetails">
                        <!-- Details will be loaded here -->
                    </div>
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
            // Initialize DataTable
            $('#quotesTable').DataTable({
                "paging": false,
                "searching": true,
                "ordering": true,
                "info": false,
                "autoWidth": false,
                "responsive": true,
                "order": [[0, 'desc']]
            });

            // View quote details
            $('.view-quote').click(function() {
                var quoteId = $(this).data('id');

                $.ajax({
                    url: '/api/price-quotes/' + quoteId,
                    type: 'GET',
                    beforeSend: function() {
                        showLoading();
                    },
                    success: function(response) {
                        hideLoading();
                        $('#quoteDetails').html(response.html);
                        $('#viewQuoteModal').modal('show');
                    },
                    error: function(xhr) {
                        hideLoading();
                        showError('Failed to load quote details');
                    }
                });
            });

            // Verify quote
            $('.verify-quote').click(function() {
                var quoteId = $(this).data('id');

                confirmAction('Are you sure you want to verify this price quote? This will update the blogger\'s prices.', function() {
                    $.ajax({
                        url: '/api/price-quotes/' + quoteId + '/verify',
                        type: 'POST',
                        data: {
                            _token: '{{ csrf_token() }}'
                        },
                        success: function(response) {
                            showSuccess(response.message);
                            setTimeout(function() {
                                location.reload();
                            }, 1500);
                        },
                        error: function(xhr) {
                            showError(xhr.responseJSON.message || 'Failed to verify quote');
                        }
                    });
                });
            });

            // Mark as negotiated
            $('.mark-negotiated').click(function() {
                var quoteId = $(this).data('id');

                $.ajax({
                    url: '/api/price-quotes/' + quoteId + '/negotiate',
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        showSuccess(response.message);
                        setTimeout(function() {
                            location.reload();
                        }, 1500);
                    },
                    error: function(xhr) {
                        showError(xhr.responseJSON.message || 'Failed to mark as negotiated');
                    }
                });
            });

            // Delete quote
            $('.delete-quote').click(function() {
                var quoteId = $(this).data('id');

                confirmAction('Are you sure you want to delete this price quote? This action cannot be undone.', function() {
                    $.ajax({
                        url: '/api/price-quotes/' + quoteId,
                        type: 'DELETE',
                        data: {
                            _token: '{{ csrf_token() }}'
                        },
                        success: function(response) {
                            showSuccess(response.message);
                            setTimeout(function() {
                                location.reload();
                            }, 1500);
                        },
                        error: function(xhr) {
                            showError(xhr.responseJSON.message || 'Failed to delete quote');
                        }
                    });
                });
            });
        });
    </script>
@endpush
