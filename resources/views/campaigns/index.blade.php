@extends('adminlte::page')

@section('title', 'Campaigns')
@section('page_title', 'Campaigns')

@section('content_header')
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">Campaigns</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item active">Campaigns</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
@endsection 

@section('content')
    <div class="container-fluid">
        <div class="row mb-3">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <div class="card-tools">
                            <div class="input-group input-group-sm" style="width: 250px;">
                                <input type="text" name="table_search" class="form-control float-right" placeholder="Search">
                                <div class="input-group-append">
                                    <button type="submit" class="btn btn-default">
                                        <i class="fas fa-search"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <a href="{{ route('campaigns.create') }}" class="btn btn-primary btn-sm float-right">
                            <i class="fas fa-plus"></i> New Campaign
                        </a>
                    </div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-md-12">
                                <div class="btn-group" role="group">
                                    <a href="{{ route('campaigns.index') }}" class="btn btn-outline-secondary {{ !request('status') ? 'active' : '' }}">All</a>
                                    <a href="{{ route('campaigns.index', ['status' => 'running']) }}" class="btn btn-outline-success {{ request('status') == 'running' ? 'active' : '' }}">Running</a>
                                    <a href="{{ route('campaigns.index', ['status' => 'scheduled']) }}" class="btn btn-outline-warning {{ request('status') == 'scheduled' ? 'active' : '' }}">Scheduled</a>
                                    <a href="{{ route('campaigns.index', ['status' => 'completed']) }}" class="btn btn-outline-info {{ request('status') == 'completed' ? 'active' : '' }}">Completed</a>
                                    <a href="{{ route('campaigns.index', ['status' => 'draft']) }}" class="btn btn-outline-secondary {{ request('status') == 'draft' ? 'active' : '' }}">Draft</a>
                                </div>
                            </div>
                        </div>

                        <table id="campaignsTable" class="table table-bordered table-hover">
                            <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Type</th>
                                <th>Status</th>
                                <th>Progress</th>
                                <th>Sent/Replied</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($campaigns as $campaign)
                                <tr>
                                    <td>{{ $campaign->id }}</td>
                                    <td>
                                        <a href="{{ route('campaigns.show', $campaign) }}">{{ $campaign->name }}</a>
                                        @if($campaign->description)
                                            <br><small class="text-muted">{{ Str::limit($campaign->description, 50) }}</small>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge badge-info">{{ ucfirst(str_replace('_', ' ', $campaign->type)) }}</span>
                                    </td>
                                    <td>
                                        <span class="badge badge-{{ $campaign->status_color }}">{{ ucfirst($campaign->status) }}</span>
                                    </td>
                                    <td>
                                        <div class="progress progress-xs">
                                            <div class="progress-bar bg-{{ $campaign->progress_color }}" style="width: {{ $campaign->progress_percentage }}%"></div>
                                        </div>
                                        <small>{{ $campaign->sent_count }}/{{ $campaign->target_count }} ({{ $campaign->progress_percentage }}%)</small>
                                    </td>
                                    <td>
                                        <small>Sent: {{ $campaign->sent_count }}</small><br>
                                        <small>Replied: {{ $campaign->replied_count }} ({{ $campaign->reply_rate }}%)</small>
                                    </td>
                                    <td>{{ $campaign->created_at->format('M d, Y') }}</td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="{{ route('campaigns.show', $campaign) }}" class="btn btn-info" title="View">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            @if($campaign->status == 'draft')
                                                <a href="{{ route('campaigns.edit', $campaign) }}" class="btn btn-warning" title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <button class="btn btn-success launch-campaign" data-id="{{ $campaign->id }}" title="Launch">
                                                    <i class="fas fa-rocket"></i>
                                                </button>
                                            @endif
                                            @if($campaign->status == 'running')
                                                <button class="btn btn-warning pause-campaign" data-id="{{ $campaign->id }}" title="Pause">
                                                    <i class="fas fa-pause"></i>
                                                </button>
                                            @endif
                                            @if($campaign->status == 'paused')
                                                <button class="btn btn-success resume-campaign" data-id="{{ $campaign->id }}" title="Resume">
                                                    <i class="fas fa-play"></i>
                                                </button>
                                            @endif
                                            @if(in_array($campaign->status, ['draft', 'completed', 'failed']))
                                                <button class="btn btn-danger delete-campaign" data-id="{{ $campaign->id }}" title="Delete">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>

                        <div class="d-flex justify-content-center">
                            {{ $campaigns->links() }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            // Initialize DataTable
            $('#campaignsTable').DataTable({
                "paging": false,
                "searching": true,
                "ordering": true,
                "info": false,
                "autoWidth": false,
                "responsive": true,
                "order": [[0, 'desc']]
            });

            // Launch campaign
            $('.launch-campaign').click(function() {
                var campaignId = $(this).data('id');
                confirmAction('Are you sure you want to launch this campaign?', function() {
                    $.ajax({
                        url: '/api/campaigns/' + campaignId + '/launch',
                        type: 'POST',
                        data: {
                            _token: '{{ csrf_token() }}',
                            _method: 'POST'
                        },
                        success: function(response) {
                            showSuccess(response.message);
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
                        url: '/api/campaigns/' + campaignId + '/pause',
                        type: 'POST',
                        data: {
                            _token: '{{ csrf_token() }}',
                            _method: 'POST'
                        },
                        success: function(response) {
                            showSuccess(response.message);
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
                        url: '/api/campaigns/' + campaignId + '/resume',
                        type: 'POST',
                        data: {
                            _token: '{{ csrf_token() }}',
                            _method: 'POST'
                        },
                        success: function(response) {
                            showSuccess(response.message);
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
                        url: '/api/campaigns/' + campaignId,
                        type: 'DELETE',
                        data: {
                            _token: '{{ csrf_token() }}',
                            _method: 'DELETE'
                        },
                        success: function(response) {
                            showSuccess(response.message);
                            setTimeout(function() {
                                location.reload();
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