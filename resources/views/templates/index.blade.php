@extends('adminlte::page')

@section('title', 'Email Templates')
@section('page_title', 'Email Templates')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Templates</li>
@endsection

@section('content')
    <div class="container-fluid">
        <div class="row mb-3">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Email Templates</h3>
                        <div class="card-tools">
                            <div class="btn-group">
                                <button type="button" class="btn btn-tool dropdown-toggle" data-toggle="dropdown">
                                    <i class="fas fa-filter"></i> Filters
                                </button>
                                <div class="dropdown-menu dropdown-menu-right" style="width: 250px; padding: 15px;">
                                    <form id="filterForm">
                                        <div class="form-group">
                                            <label>Type</label>
                                            <select name="type" class="form-control">
                                                <option value="">All Types</option>
                                                <option value="initial" {{ request('type') == 'initial' ? 'selected' : '' }}>Initial</option>
                                                <option value="followup" {{ request('type') == 'followup' ? 'selected' : '' }}>Follow-up</option>
                                                <option value="response" {{ request('type') == 'response' ? 'selected' : '' }}>Response</option>
                                                <option value="negotiation" {{ request('type') == 'negotiation' ? 'selected' : '' }}>Negotiation</option>
                                                <option value="confirmation" {{ request('type') == 'confirmation' ? 'selected' : '' }}>Confirmation</option>
                                            </select>
                                        </div>
                                        <div class="form-group">
                                            <label>Language</label>
                                            <select name="language" class="form-control">
                                                <option value="">All Languages</option>
                                                <option value="en" {{ request('language') == 'en' ? 'selected' : '' }}>English</option>
                                                <option value="es" {{ request('language') == 'es' ? 'selected' : '' }}>Spanish</option>
                                                <option value="fr" {{ request('language') == 'fr' ? 'selected' : '' }}>French</option>
                                                <option value="de" {{ request('language') == 'de' ? 'selected' : '' }}>German</option>
                                                <option value="it" {{ request('language') == 'it' ? 'selected' : '' }}>Italian</option>
                                                <option value="pt" {{ request('language') == 'pt' ? 'selected' : '' }}>Portuguese</option>
                                            </select>
                                        </div>
                                        <div class="form-group mb-0">
                                            <button type="submit" class="btn btn-primary btn-block">Apply Filters</button>
                                            <a href="{{ route('templates.index') }}" class="btn btn-default btn-block">Clear Filters</a>
                                        </div>
                                    </form>
                                </div>
                            </div>
                            <a href="{{ route('templates.categories') }}" class="btn btn-info btn-sm ml-2">
                                <i class="fas fa-th"></i> Categories
                            </a>
                            <a href="{{ route('templates.create') }}" class="btn btn-primary btn-sm ml-2">
                                <i class="fas fa-plus"></i> Create Template
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-md-12">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <span class="badge badge-info">Total: {{ $templates->total() }}</span>
                                        <span class="badge badge-success">Active: {{ $templates->where('is_active', true)->count() }}</span>
                                        <span class="badge badge-primary">Default: {{ $templates->where('is_default', true)->count() }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        @if($templates->count() > 0)
                            <div class="table-responsive">
                                <table class="table table-hover table-bordered">
                                    <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Name</th>
                                        <th>Type</th>
                                        <th>Language</th>
                                        <th>Status</th>
                                        <th>Usage</th>
                                        <th>Performance</th>
                                        <th>Created</th>
                                        <th>Actions</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @foreach($templates as $template)
                                        <tr>
                                            <td>{{ $loop->iteration + ($templates->currentPage() - 1) * $templates->perPage() }}</td>
                                            <td>
                                                <a href="{{ route('templates.show', $template) }}" class="font-weight-bold">
                                                    {{ $template->name }}
                                                </a>
                                                @if($template->is_default)
                                                    <span class="badge badge-warning badge-sm ml-2">Default</span>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="badge badge-light">{{ ucfirst(str_replace('_', ' ', $template->type)) }}</span>
                                            </td>
                                            <td>
                                                <span class="badge badge-secondary">{{ strtoupper($template->language) }}</span>
                                            </td>
                                            <td>
                                                @if($template->is_active)
                                                    <span class="badge badge-success">
                                                <i class="fas fa-check-circle"></i> Active
                                            </span>
                                                @else
                                                    <span class="badge badge-secondary">
                                                <i class="fas fa-times-circle"></i> Inactive
                                            </span>
                                                @endif
                                            </td>
                                            <td>
                                                <small>
                                                    <div class="text-muted">
                                                        @php
                                                            $campaignCount = $template->campaigns()->count();
                                                            $emailCount = $template->sentEmails()->count();
                                                        @endphp
                                                        {{ $campaignCount }} campaigns<br>
                                                        {{ $emailCount }} emails
                                                    </div>
                                                </small>
                                            </td>
                                            <td>
                                                <div class="progress progress-xs">
                                                    <div class="progress-bar bg-{{ $template->performance_color }}"
                                                         style="width: {{ $template->reply_rate ?? 0 }}%">
                                                    </div>
                                                </div>
                                                <small>{{ $template->reply_rate ?? 0 }}% replies</small>
                                            </td>
                                            <td>
                                                <small>{{ $template->created_at->format('M d, Y') }}</small>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="{{ route('templates.show', $template) }}" class="btn btn-info" title="View">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    @if(!$template->is_default)
                                                        <a href="{{ route('templates.edit', $template) }}" class="btn btn-warning" title="Edit">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                    @endif
                                                    <button class="btn btn-secondary test-email" data-id="{{ $template->id }}" title="Test Email">
                                                        <i class="fas fa-envelope"></i>
                                                    </button>
                                                    <button class="btn btn-success duplicate-template" data-id="{{ $template->id }}" title="Duplicate">
                                                        <i class="fas fa-copy"></i>
                                                    </button>
                                                    @if(!$template->is_default)
                                                        <button class="btn btn-danger delete-template" data-id="{{ $template->id }}" title="Delete">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>

                            <div class="d-flex justify-content-between mt-3">
                                <div>
                                    Showing {{ $templates->firstItem() }} to {{ $templates->lastItem() }} of {{ $templates->total() }} templates
                                </div>
                                <div>
                                    {{ $templates->links() }}
                                </div>
                            </div>
                        @else
                            <div class="alert alert-info text-center">
                                <i class="fas fa-inbox"></i> No templates found. <a href="{{ route('templates.create') }}">Create one now</a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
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
                    <input type="hidden" id="template_id" name="template_id">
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
            // Filter form submission
            $('#filterForm').submit(function(e) {
                e.preventDefault();
                var formData = $(this).serialize();
                window.location.href = '{{ route("templates.index") }}?' + formData;
            });

            // Test email
            $('.test-email').click(function() {
                var templateId = $(this).data('id');
                $('#template_id').val(templateId);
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

            // Duplicate template
            $('.duplicate-template').click(function() {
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
                                location.reload();
                            }, 1500);
                        },
                        error: function(xhr) {
                            hideLoading();
                            showError(xhr.responseJSON.message || 'Failed to duplicate template');
                        }
                    });
                });
            });

            // Delete template
            $('.delete-template').click(function() {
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
                                location.reload();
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
        .table td {
            vertical-align: middle;
        }
        .progress-xs {
            height: 5px;
        }
        .badge-sm {
            font-size: 10px;
        }
    </style>
@endpush
