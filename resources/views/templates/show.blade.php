@extends('adminlte::page')

@section('title', $template->name)
@section('page_title', 'Email Template')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('templates.index') }}">Templates</a></li>
    <li class="breadcrumb-item active">{{ $template->name }}</li>
@endsection

@section('content')
    <div class="container-fluid">
        <!-- Header -->
        <div class="row mb-3">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header bg-primary">
                        <h3 class="card-title font-weight-bold">{{ $template->name }}</h3>
                        <div class="card-tools">
                            @if(!$template->is_default)
                                <a href="{{ route('templates.edit', $template) }}" class="btn btn-sm btn-warning">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                            @endif
                            <button class="btn btn-sm btn-secondary test-email-btn" data-id="{{ $template->id }}">
                                <i class="fas fa-envelope"></i> Test Email
                            </button>
                            <button class="btn btn-sm btn-success duplicate-btn" data-id="{{ $template->id }}">
                                <i class="fas fa-copy"></i> Duplicate
                            </button>
                            @if(!$template->is_default)
                                <button class="btn btn-sm btn-danger delete-btn" data-id="{{ $template->id }}">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            @endif
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <!-- Template Info -->
                            <div class="col-md-6">
                                <h5 class="font-weight-bold mb-3">Template Information</h5>
                                <dl class="row">
                                    <dt class="col-sm-5">Type:</dt>
                                    <dd class="col-sm-7">
                                        <span class="badge badge-light">{{ ucfirst(str_replace('_', ' ', $template->type)) }}</span>
                                    </dd>

                                    <dt class="col-sm-5">Language:</dt>
                                    <dd class="col-sm-7">
                                        <span class="badge badge-secondary">{{ strtoupper($template->language) }}</span>
                                    </dd>

                                    <dt class="col-sm-5">Status:</dt>
                                    <dd class="col-sm-7">
                                        @if($template->is_active)
                                            <span class="badge badge-success">
                                                <i class="fas fa-check-circle"></i> Active
                                            </span>
                                        @else
                                            <span class="badge badge-secondary">
                                                <i class="fas fa-times-circle"></i> Inactive
                                            </span>
                                        @endif
                                        @if($template->is_default)
                                            <span class="badge badge-warning">Default</span>
                                        @endif
                                    </dd>

                                    <dt class="col-sm-5">Created:</dt>
                                    <dd class="col-sm-7">{{ $template->created_at->format('M d, Y H:i') }}</dd>

                                    <dt class="col-sm-5">Updated:</dt>
                                    <dd class="col-sm-7">{{ $template->updated_at->format('M d, Y H:i') }}</dd>
                                </dl>
                            </div>

                            <!-- Performance Stats -->
                            <div class="col-md-6">
                                <h5 class="font-weight-bold mb-3">Performance</h5>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="text-center">
                                            <h3 class="text-info font-weight-bold">{{ $template->campaigns()->count() }}</h3>
                                            <p class="text-muted">Campaigns Used</p>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="text-center">
                                            <h3 class="text-success font-weight-bold">{{ $template->sentEmails()->count() }}</h3>
                                            <p class="text-muted">Emails Sent</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mt-3">
                                    <div class="col-md-6">
                                        <div class="text-center">
                                            <h3 class="font-weight-bold">
                                                <span class="badge badge-{{ $template->reply_rate >= 20 ? 'success' : ($template->reply_rate >= 10 ? 'warning' : 'danger') }}">
                                                    {{ $template->reply_rate ?? 0 }}%
                                                </span>
                                            </h3>
                                            <p class="text-muted">Reply Rate</p>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="progress">
                                            <div class="progress-bar bg-{{ $template->reply_rate >= 20 ? 'success' : ($template->reply_rate >= 10 ? 'warning' : 'danger') }}"
                                                 style="width: {{ $template->reply_rate ?? 0 }}%">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Email Content -->
        <div class="row mb-3">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header bg-info">
                        <h3 class="card-title">Email Template Content</h3>
                    </div>
                    <div class="card-body">
                        <!-- Subject -->
                        <div class="mb-4">
                            <h5 class="font-weight-bold mb-2">Subject Line</h5>
                            <div class="alert alert-light">
                                <code>{{ $template->subject }}</code>
                            </div>
                        </div>

                        <!-- Body -->
                        <div>
                            <h5 class="font-weight-bold mb-2">Email Body</h5>
                            <div class="card card-outline card-secondary">
                                <div class="card-body email-preview">
                                    {!! $template->body !!}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Custom Variables -->
        @if($template->variables && count($template->variables) > 0)
            <div class="row mb-3">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-header bg-success">
                            <h3 class="card-title">Custom Variables</h3>
                        </div>
                        <div class="card-body">
                            <table class="table table-hover table-bordered">
                                <thead>
                                <tr>
                                    <th>Variable Name</th>
                                    <th>Description</th>
                                    <th>Usage</th>
                                </tr>
                                </thead>
                                <tbody>
                                @foreach($template->variables as $variable)
                                    <tr>
                                        <td>
                                            <code>{{ $variable['name'] ?? '' }}</code>
                                        </td>
                                        <td>{{ $variable['description'] ?? '-' }}</td>
                                        <td>
                                            <code>{{ '{{' . ($variable['name'] ?? '') . '}}' }}</code>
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

        <!-- Standard Variables -->
        <div class="row mb-3">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header bg-secondary">
                        <h3 class="card-title">Available Standard Variables</h3>
                    </div>
                    <div class="card-body">
                        <table class="table table-hover table-bordered">
                            <thead>
                            <tr>
                                <th>Variable</th>
                                <th>Description</th>
                                <th>Example</th>
                            </tr>
                            </thead>
                            <tbody>
                            <tr>
                                <td><code>@{{blogger_name}}</code></td>
                                <td>Name of the blogger</td>
                                <td>John Smith</td>
                            </tr>
                            <tr>
                                <td><code>@{{website}}</code></td>
                                <td>Blogger's website URL</td>
                                <td>example.com</td>
                            </tr>
                            <tr>
                                <td><code>@{{niche}}</code></td>
                                <td>Blog niche/category</td>
                                <td>Technology</td>
                            </tr>
                            <tr>
                                <td><code>@{{company_name}}</code></td>
                                <td>Your company name</td>
                                <td>Acme Corp</td>
                            </tr>
                            <tr>
                                <td><code>@{{unsubscribe_link}}</code></td>
                                <td>Unsubscribe link</td>
                                <td>https://example.com/unsubscribe</td>
                            </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Campaigns -->
        @if($template->campaigns->count() > 0)
            <div class="row mb-3">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-header bg-primary">
                            <h3 class="card-title">Recent Campaigns Using This Template</h3>
                        </div>
                        <div class="card-body table-responsive p-0">
                            <table class="table table-hover">
                                <thead>
                                <tr>
                                    <th>Campaign Name</th>
                                    <th>Type</th>
                                    <th>Status</th>
                                    <th>Emails Sent</th>
                                    <th>Started</th>
                                    <th>Actions</th>
                                </tr>
                                </thead>
                                <tbody>
                                @foreach($template->campaigns->take(10) as $campaign)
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
                                            <span class="font-weight-bold">{{ $campaign->sentEmails()->count() }}</span>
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
    </div>

    <!-- Test Email Modal -->
    <div class="modal fade" id="testEmailModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Send Test Email</h5>
                    <button type="button" class="close" data-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>
                <form id="testEmailForm">
                    <input type="hidden" id="template_id" name="template_id" value="{{ $template->id }}">
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="test_email">Email Address</label>
                            <input type="email" class="form-control" id="test_email" name="test_email"
                                   placeholder="your@email.com" required>
                        </div>
                        <div class="alert alert-info">
                            <small>Test email will be sent with sample data</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Send Test Email</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            // Test email
            $('.test-email-btn').click(function() {
                $('#testEmailModal').modal('show');
            });

            $('#testEmailForm').submit(function(e) {
                e.preventDefault();
                var formData = $(this).serialize();
                var templateId = $('#template_id').val();

                $.ajax({
                    url: '/api/templates/' + templateId + '/test',
                    type: 'POST',
                    data: formData,
                    beforeSend: function() {
                        showLoading();
                    },
                    success: function(response) {
                        hideLoading();
                        showSuccess(response.message);
                        $('#testEmailModal').modal('hide');
                        $('#testEmailForm')[0].reset();
                    },
                    error: function(xhr) {
                        hideLoading();
                        showError(xhr.responseJSON.message || 'Failed to send test email');
                    }
                });
            });

            // Duplicate
            $('.duplicate-btn').click(function() {
                var templateId = $(this).data('id');
                confirmAction('Duplicate this template?', function() {
                    $.ajax({
                        url: '/api/templates/' + templateId + '/duplicate',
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
                                window.location.href = response.redirect_url;
                            }, 1500);
                        },
                        error: function(xhr) {
                            hideLoading();
                            showError(xhr.responseJSON.message || 'Failed to duplicate template');
                        }
                    });
                });
            });

            // Delete
            $('.delete-btn').click(function() {
                var templateId = $(this).data('id');
                confirmAction('Delete this template? This action cannot be undone.', function() {
                    $.ajax({
                        url: '/api/templates/' + templateId,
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
                                window.location.href = '{{ route("templates.index") }}';
                            }, 1500);
                        },
                        error: function(xhr) {
                            hideLoading();
                            showError(xhr.responseJSON.message || 'Failed to delete template');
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
            line-height: 1.6;
            border-radius: 4px;
        }
        .email-preview code {
            background: #f5f5f5;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 12px;
        }
        .card-outline {
            border-top: 3px solid;
        }
    </style>
@endpush

