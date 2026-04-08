@extends('adminlte::page')

@section('title', 'Bloggers')
@section('page_title', 'Bloggers')

@section('content_header')
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">Dashboard</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item active">Blog Articles</li>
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
                        <h3 class="card-title">Bloggers List</h3>
                        <div class="card-tools">
                            <div class="btn-group">
                                <button type="button" class="btn btn-tool dropdown-toggle" data-toggle="dropdown">
                                    <i class="fas fa-filter"></i> Filters
                                </button>
                                <div class="dropdown-menu dropdown-menu-right" style="width: 300px; padding: 15px;">
                                    <form id="filterForm">
                                        <div class="form-group">
                                            <label>Domain Rating</label>
                                            <div class="row">
                                                <div class="col-6">
                                                    <input type="number" name="min_dr" class="form-control" placeholder="Min DR" value="{{ request('min_dr') }}">
                                                </div>
                                                <div class="col-6">
                                                    <input type="number" name="max_dr" class="form-control" placeholder="Max DR" value="{{ request('max_dr') }}">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="form-group">
                                            <label>Traffic</label>
                                            <div class="row">
                                                <div class="col-6">
                                                    <input type="number" name="min_traffic" class="form-control" placeholder="Min Traffic" value="{{ request('min_traffic') }}">
                                                </div>
                                                <div class="col-6">
                                                    <input type="number" name="max_traffic" class="form-control" placeholder="Max Traffic" value="{{ request('max_traffic') }}">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="form-group">
                                            <label>Niche</label>
                                            <select name="niche" class="form-control select2">
                                                <option value="">All Niches</option>
                                                @foreach($niches as $niche)
                                                    <option value="{{ $niche }}" {{ request('niche') == $niche ? 'selected' : '' }}>{{ $niche }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="form-group">
                                            <label>Status</label>
                                            <select name="status" class="form-control">
                                                <option value="">All Status</option>
                                                <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Active</option>
                                                <option value="blacklisted" {{ request('status') == 'blacklisted' ? 'selected' : '' }}>Blacklisted</option>
                                                <option value="unresponsive" {{ request('status') == 'unresponsive' ? 'selected' : '' }}>Unresponsive</option>
                                            </select>
                                        </div>
                                        <div class="form-group">
                                            <label>Has Price</label>
                                            <select name="has_price" class="form-control">
                                                <option value="">All</option>
                                                <option value="yes" {{ request('has_price') == 'yes' ? 'selected' : '' }}>Has Price</option>
                                                <option value="no" {{ request('has_price') == 'no' ? 'selected' : '' }}>No Price</option>
                                            </select>
                                        </div>
                                        <div class="form-group mb-0">
                                            <button type="submit" class="btn btn-primary btn-block">Apply Filters</button>
                                            <a href="{{ route('bloggers.index') }}" class="btn btn-default btn-block">Clear Filters</a>
                                        </div>
                                    </form>
                                </div>
                            </div>
                            <a href="{{ route('bloggers.import') }}" class="btn btn-success btn-sm ml-2">
                                <i class="fas fa-file-import"></i> Import CSV
                            </a>
                            <a href="{{ route('bloggers.export') }}?{{ http_build_query(request()->all()) }}" class="btn btn-info btn-sm ml-2">
                                <i class="fas fa-file-export"></i> Export
                            </a>
                            <a href="{{ route('bloggers.create') }}" class="btn btn-primary btn-sm ml-2">
                                <i class="fas fa-plus"></i> Add Blogger
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-md-12">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <span class="badge badge-info">Total: {{ $bloggers->total() }}</span>
                                        <span class="badge badge-success">Active: {{ $stats['active'] }}</span>
                                        <span class="badge badge-danger">Blacklisted: {{ $stats['blacklisted'] }}</span>
                                        <span class="badge badge-warning">Has Price: {{ $stats['has_price'] }}</span>
                                    </div>
                                    <div class="btn-group" role="group">
                                        <a href="{{ route('bloggers.index', array_merge(request()->all(), ['sort_by' => 'created_at', 'sort_order' => 'desc'])) }}"
                                           class="btn btn-outline-secondary {{ request('sort_by') == 'created_at' && request('sort_order') == 'desc' ? 'active' : '' }}">
                                            Newest First
                                        </a>
                                        <a href="{{ route('bloggers.index', array_merge(request()->all(), ['sort_by' => 'domain_rating', 'sort_order' => 'desc'])) }}"
                                           class="btn btn-outline-secondary {{ request('sort_by') == 'domain_rating' ? 'active' : '' }}">
                                            High DR First
                                        </a>
                                        <a href="{{ route('bloggers.index', array_merge(request()->all(), ['sort_by' => 'guest_posting_price', 'sort_order' => 'asc'])) }}"
                                           class="btn btn-outline-secondary {{ request('sort_by') == 'guest_posting_price' ? 'active' : '' }}">
                                            Low Price First
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <table id="bloggersTable" class="table table-bordered table-hover">
                            <thead>
                            <tr>
                                <th>#</th>
                                <th>Name/Email</th>
                                <th>Website</th>
                                <th>DR/Traffic</th>
                                <th>Niche</th>
                                <th>Prices</th>
                                <th>Status</th>
                                <th>Last Contact</th>
                                <th>Reply Rate</th>
                                <th>Actions</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($bloggers as $blogger)
                                <tr>
                                    <td>{{ $loop->iteration + ($bloggers->currentPage() - 1) * $bloggers->perPage() }}</td>
                                    <td>
                                        <div class="font-weight-bold">{{ $blogger->name }}</div>
                                        <div class="text-muted small">{{ $blogger->email }}</div>
                                        @if($blogger->country)
                                            <span class="badge badge-secondary">{{ strtoupper($blogger->country) }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        <a href="{{ $blogger->website }}" target="_blank" class="text-truncate d-block" style="max-width: 200px;">
                                            {{ parse_url($blogger->website, PHP_URL_HOST) }}
                                        </a>
                                        <small class="text-muted">{{ $blogger->website }}</small>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="mr-2">
                                                <span class="badge badge-info">DR: {{ $blogger->domain_rating ?? 'N/A' }}</span>
                                            </div>
                                            <div>
                                                @if($blogger->monthly_traffic)
                                                    <small class="text-muted">{{ number_format($blogger->monthly_traffic) }}/mo</small>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge badge-light">{{ $blogger->niche ?? 'General' }}</span>
                                    </td>
                                    <td>
                                        @if($blogger->guest_posting_price > 0)
                                            <div class="small">
                                                <i class="fas fa-pen text-primary"></i> ${{ $blogger->guest_posting_price }}
                                            </div>
                                        @endif
                                        @if($blogger->link_insertion_price > 0)
                                            <div class="small">
                                                <i class="fas fa-link text-success"></i> ${{ $blogger->link_insertion_price }}
                                            </div>
                                        @endif
                                        @if($blogger->press_release_price > 0)
                                            <div class="small">
                                                <i class="fas fa-newspaper text-warning"></i> ${{ $blogger->press_release_price }}
                                            </div>
                                        @endif
                                        @if($blogger->guest_posting_price == 0 && $blogger->link_insertion_price == 0 && $blogger->press_release_price == 0)
                                            <span class="badge badge-secondary">No Price</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge badge-{{ $blogger->status_color }}">{{ ucfirst($blogger->status) }}</span>
                                        <div class="small">
                                            <i class="fas fa-envelope text-{{ $blogger->email_quality_color }}" title="Email Quality: {{ $blogger->email_quality_score }}%"></i>
                                            {{ $blogger->contact_count }} contacts
                                        </div>
                                    </td>
                                    <td>
                                        @if($blogger->last_contacted)
                                            <div class="small">{{ $blogger->last_contacted->diffForHumans() }}</div>
                                            <div class="text-muted smaller">{{ $blogger->last_contacted->format('M d, Y') }}</div>
                                        @else
                                            <span class="badge badge-secondary">Never</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="progress progress-xs">
                                            <div class="progress-bar bg-{{ $blogger->reply_rate_color }}" style="width: {{ $blogger->reply_rate }}%"></div>
                                        </div>
                                        <small>{{ $blogger->reply_count }}/{{ $blogger->contact_count }} ({{ $blogger->reply_rate }}%)</small>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="{{ route('bloggers.show', $blogger) }}" class="btn btn-info" title="View">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="{{ route('bloggers.edit', $blogger) }}" class="btn btn-warning" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            @if($blogger->status == 'active')
                                                <button class="btn btn-success quick-email" data-id="{{ $blogger->id }}" title="Send Email">
                                                    <i class="fas fa-envelope"></i>
                                                </button>
                                            @endif
                                            <button class="btn btn-danger delete-blogger" data-id="{{ $blogger->id }}" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>

                        <div class="d-flex justify-content-between">
                            <div>
                                Showing {{ $bloggers->firstItem() }} to {{ $bloggers->lastItem() }} of {{ $bloggers->total() }} entries
                            </div>
                            <div>
                                {{ $bloggers->links() }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Email Modal -->
    <div class="modal fade" id="quickEmailModal" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Send Quick Email</h5>
                    <button type="button" class="close" data-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>
                <form id="quickEmailForm">
                    <div class="modal-body">
                        <input type="hidden" id="blogger_id" name="blogger_id">

                        <div class="form-group">
                            <label>Template</label>
                            <select name="template_id" class="form-control select2" required>
                                <option value="">Select Template</option>
                                @foreach($templates as $template)
                                    <option value="{{ $template->id }}">{{ $template->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Subject</label>
                            <input type="text" name="subject" class="form-control" placeholder="Email subject" required>
                        </div>

                        <div class="form-group">
                            <label>Message</label>
                            <textarea name="content" class="form-control summernote" rows="10" placeholder="Email content" required></textarea>
                        </div>

                        <div class="form-group">
                            <label>Schedule Send</label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text"><i class="far fa-calendar-alt"></i></span>
                                </div>
                                <input type="text" name="scheduled_for" class="form-control datetimepicker-input" data-toggle="datetimepicker" data-target="#scheduled_for" placeholder="Immediate">
                            </div>
                            <small class="text-muted">Leave empty to send immediately</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Send Email</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('css')
    <style>
        .table td {
            vertical-align: middle;
        }
        .progress-xs {
            height: 5px;
        }
    </style>
@endpush

@push('js')
    <script>
        $(document).ready(function() {
            // Initialize DataTable
            $('#bloggersTable').DataTable({
                "paging": false,
                "searching": true,
                "ordering": true,
                "info": false,
                "autoWidth": false,
                "responsive": true,
                "order": [[0, 'desc']]
            });

            // Initialize datetime picker
            $('[data-toggle="datetimepicker"]').datetimepicker({
                format: 'YYYY-MM-DD HH:mm:ss',
                icons: {
                    time: 'far fa-clock',
                    date: 'far fa-calendar',
                    up: 'fas fa-arrow-up',
                    down: 'fas fa-arrow-down',
                    previous: 'fas fa-chevron-left',
                    next: 'fas fa-chevron-right',
                    today: 'far fa-calendar-check',
                    clear: 'far fa-trash-alt',
                    close: 'far fa-times-circle'
                }
            });

            // Quick email modal
            $('.quick-email').click(function() {
                var bloggerId = $(this).data('id');
                $('#blogger_id').val(bloggerId);
                $('#quickEmailModal').modal('show');
            });

            // Quick email form submission
            $('#quickEmailForm').submit(function(e) {
                e.preventDefault();

                var formData = $(this).serialize();

                $.ajax({
                    url: '{{ route('gmail.accounts.quick-send') }}',
                    type: 'POST',
                    data: formData,
                    beforeSend: function(xhr) {
                        showLoading();
                        xhr.setRequestHeader('X-CSRF-TOKEN', $('meta[name="csrf-token"]').attr('content'));
                    },
                    success: function(response) {
                        hideLoading();
                        showSuccess(response.message);
                        $('#quickEmailModal').modal('hide');
                        $('#quickEmailForm')[0].reset();
                    },
                    error: function(xhr) {
                        hideLoading();
                        showError(xhr.responseJSON.message || 'Failed to send email');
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
                                location.reload();
                            }, 1500);
                        },
                        error: function(xhr) {
                            showError(xhr.responseJSON.message || 'Failed to delete blogger');
                        }
                    });
                });
            });

            // Filter form submission
            $('#filterForm').submit(function(e) {
                e.preventDefault();
                var formData = $(this).serialize();
                window.location.href = '{{ route("bloggers.index") }}?' + formData;
            });
        });
    </script>
@endpush