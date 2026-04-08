@extends('adminlte::page')

@section('title', 'Create Campaign')
@section('page_title', 'Create New Campaign')

@section('content_header')
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">Create Campaign</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('campaigns.index') }}">Campaigns</a></li>
                        <li class="breadcrumb-item active">Create Campaign</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
@endsection
@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-12">
                <div class="card card-primary">
                    <div class="card-header">
                        <h3 class="card-title">Campaign Details</h3>
                    </div>
                    <form id="campaignForm" action="{{ route('campaigns.store') }}" method="POST">
                        @csrf
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="name">Campaign Name *</label>
                                        <input type="text" class="form-control" id="name" name="name"
                                               placeholder="Enter campaign name" required>
                                        <small class="text-muted">A descriptive name for your campaign</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="type">Campaign Type *</label>
                                        <select class="form-control select2" id="type" name="type" required>
                                            <option value="">Select Type</option>
                                            <option value="guest_posting">Guest Posting</option>
                                            <option value="link_insertion">Link Insertion</option>
                                            <option value="press_release">Press Release</option>
                                            <option value="price_check">Price Check</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="target_count">Target Count *</label>
                                        <input type="number" class="form-control" id="target_count" name="target_count"
                                               min="1" max="10000" value="100" required>
                                        <small class="text-muted">Number of bloggers to contact</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="primary_template_id">Email Template *</label>
                                        <select class="form-control select2" id="primary_template_id" name="primary_template_id" required>
                                            <option value="">Select Template</option>
                                            @foreach($templates as $template)
                                                <option value="{{ $template->id }}">{{ $template->name }} ({{ $template->type }})</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="description">Description</label>
                                <textarea class="form-control" id="description" name="description" rows="2"
                                          placeholder="Optional campaign description"></textarea>
                            </div>

                            <div class="card card-secondary">
                                <div class="card-header">
                                    <h3 class="card-title">Blogger Filters</h3>
                                    <div class="card-tools">
                                        <button type="button" class="btn btn-tool" data-card-widget="collapse">
                                            <i class="fas fa-minus"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Domain Rating Range</label>
                                                <div class="row">
                                                    <div class="col-6">
                                                        <input type="number" name="filters[min_dr]" class="form-control"
                                                               placeholder="Min DR" min="0" max="100">
                                                    </div>
                                                    <div class="col-6">
                                                        <input type="number" name="filters[max_dr]" class="form-control"
                                                               placeholder="Max DR" min="0" max="100">
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Monthly Traffic Range</label>
                                                <div class="row">
                                                    <div class="col-6">
                                                        <input type="number" name="filters[min_traffic]" class="form-control"
                                                               placeholder="Min Traffic" min="0">
                                                    </div>
                                                    <div class="col-6">
                                                        <input type="number" name="filters[max_traffic]" class="form-control"
                                                               placeholder="Max Traffic" min="0">
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Niche</label>
                                                <select name="filters[niche]" class="form-control select2">
                                                    <option value="">All Niches</option>
                                                    @foreach($niches as $niche)
                                                        <option value="{{ $niche }}">{{ $niche }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Country</label>
                                                <select name="filters[country]" class="form-control select2">
                                                    <option value="">All Countries</option>
                                                    @foreach($countries as $code => $country)
                                                        <option value="{{ $code }}">{{ $country }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-12">
                                            <div class="form-group">
                                                <label>Language</label>
                                                <select name="filters[language]" class="form-control select2">
                                                    <option value="">All Languages</option>
                                                    <option value="en">English</option>
                                                    <option value="es">Spanish</option>
                                                    <option value="fr">French</option>
                                                    <option value="de">German</option>
                                                    <option value="it">Italian</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="card card-secondary">
                                <div class="card-header">
                                    <h3 class="card-title">Advanced Settings</h3>
                                    <div class="card-tools">
                                        <button type="button" class="btn btn-tool" data-card-widget="collapse">
                                            <i class="fas fa-minus"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Follow-up Template</label>
                                                <select name="followup_template_id" class="form-control select2">
                                                    <option value="">No Follow-up</option>
                                                    @foreach($followup_templates as $template)
                                                        <option value="{{ $template->id }}">{{ $template->name }}</option>
                                                    @endforeach
                                                </select>
                                                <small class="text-muted">Template for follow-up emails</small>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Schedule Campaign</label>
                                                <div class="input-group">
                                                    <div class="input-group-prepend">
                                                        <span class="input-group-text"><i class="far fa-calendar-alt"></i></span>
                                                    </div>
                                                    <input type="text" name="scheduled_for" class="form-control datetimepicker-input"
                                                           data-toggle="datetimepicker" data-target="#scheduled_for"
                                                           placeholder="Start immediately">
                                                </div>
                                                <small class="text-muted">Leave empty to start immediately</small>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Priority</label>
                                                <select name="priority" class="form-control">
                                                    <option value="1">Low</option>
                                                    <option value="5" selected>Normal</option>
                                                    <option value="10">High</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Daily Email Limit</label>
                                                <input type="number" name="settings[daily_limit]" class="form-control"
                                                       value="{{ auth()->user()->getRemainingDailyLimit() }}"
                                                       min="1" max="{{ auth()->user()->getRemainingDailyLimit() }}">
                                                <small class="text-muted">Maximum emails per day for this campaign</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="alert alert-info">
                                <h5><i class="icon fas fa-info"></i> Estimated Results</h5>
                                <div id="estimateResults">
                                    <p>Apply filters and click "Estimate" to see how many bloggers match your criteria.</p>
                                    <button type="button" id="estimateBtn" class="btn btn-info">
                                        <i class="fas fa-calculator"></i> Estimate Available Bloggers
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="card-footer">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save Campaign
                            </button>
                            <a href="{{ route('campaigns.index') }}" class="btn btn-default">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('js')
    <script>
        $(document).ready(function() {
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

            // Estimate available bloggers
            $('#estimateBtn').click(function() {
                var formData = $('#campaignForm').serialize();

                $.ajax({
                    url: '/api/campaigns/estimate',
                    type: 'POST',
                    data: formData,
                    beforeSend: function() {
                        showLoading();
                        $('#estimateBtn').prop('disabled', true);
                    },
                    success: function(response) {
                        hideLoading();
                        $('#estimateBtn').prop('disabled', false);

                        var html = '<div class="alert alert-success">';
                        html += '<h5><i class="icon fas fa-check"></i> Estimation Results</h5>';
                        html += '<p><strong>' + response.estimated_count + '</strong> bloggers match your filters.</p>';

                        if (response.estimated_count < $('#target_count').val()) {
                            html += '<div class="alert alert-warning">';
                            html += '<i class="icon fas fa-exclamation-triangle"></i> ';
                            html += 'Target count (' + $('#target_count').val() + ') exceeds available bloggers. ';
                            html += 'Consider adjusting your filters or reducing the target count.';
                            html += '</div>';
                        } else {
                            html += '<p>You can proceed with creating the campaign.</p>';
                        }

                        html += '<button type="button" id="estimateBtn" class="btn btn-info mt-2" onclick="location.reload()">';
                        html += '<i class="fas fa-sync"></i> Re-estimate';
                        html += '</button>';
                        html += '</div>';

                        $('#estimateResults').html(html);
                    },
                    error: function(xhr) {
                        hideLoading();
                        $('#estimateBtn').prop('disabled', false);
                        showError(xhr.responseJSON.message || 'Failed to estimate bloggers');
                    }
                });
            });

            // Form submission
            $('#campaignForm').submit(function(e) {
                var targetCount = $('#target_count').val();
                var estimatedCount = $('#estimateResults .alert-success strong').text();

                if (estimatedCount && parseInt(targetCount) > parseInt(estimatedCount)) {
                    e.preventDefault();
                    confirmAction('Target count exceeds available bloggers. Do you want to proceed anyway?', function() {
                        $('#campaignForm').off('submit').submit();
                    });
                }
            });
        });
    </script>
@endpush