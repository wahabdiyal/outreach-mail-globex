<!-- resources/views/campaigns/edit.blade.php -->
@extends('adminlte::page')

@section('title', 'Edit Campaign')
@section('page_title', 'Edit Campaign: ' . $campaign->name)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('campaigns.index') }}">Campaigns</a></li>
    <li class="breadcrumb-item"><a href="{{ route('campaigns.show', $campaign) }}">{{ $campaign->name }}</a></li>
    <li class="breadcrumb-item active">Edit</li>
@endsection

@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-12">
                <div class="card card-primary">
                    <div class="card-header">
                        <h3 class="card-title">Edit Campaign Details</h3>
                    </div>
                    <form action="{{ route('campaigns.update', $campaign) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="name">Campaign Name *</label>
                                        <input type="text" class="form-control" id="name" name="name"
                                               value="{{ old('name', $campaign->name) }}" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="type">Campaign Type</label>
                                        <input type="text" class="form-control" value="{{ ucfirst(str_replace('_', ' ', $campaign->type)) }}" readonly>
                                        <small class="text-muted">Type cannot be changed after creation</small>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="target_count">Target Count *</label>
                                        <input type="number" class="form-control" id="target_count" name="target_count"
                                               value="{{ old('target_count', $campaign->target_count) }}" min="1" max="10000" required>
                                        <small class="text-muted">Number of bloggers to contact</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="primary_template_id">Email Template *</label>
                                        <select class="form-control select2" id="primary_template_id" name="primary_template_id" required>
                                            <option value="">Select Template</option>
                                            @foreach($templates as $template)
                                                <option value="{{ $template->id }}"
                                                        {{ old('primary_template_id', $campaign->primary_template_id) == $template->id ? 'selected' : '' }}>
                                                    {{ $template->name }} ({{ $template->type }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="description">Description</label>
                                <textarea class="form-control" id="description" name="description" rows="2">{{ old('description', $campaign->description) }}</textarea>
                            </div>

                            <div class="card card-secondary">
                                <div class="card-header">
                                    <h3 class="card-title">Blogger Filters</h3>
                                </div>
                                <div class="card-body">
                                    @php $filters = $campaign->filters ?? []; @endphp
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Domain Rating Range</label>
                                                <div class="row">
                                                    <div class="col-6">
                                                        <input type="number" name="filters[min_dr]" class="form-control"
                                                               value="{{ $filters['min_dr'] ?? '' }}" placeholder="Min DR" min="0" max="100">
                                                    </div>
                                                    <div class="col-6">
                                                        <input type="number" name="filters[max_dr]" class="form-control"
                                                               value="{{ $filters['max_dr'] ?? '' }}" placeholder="Max DR" min="0" max="100">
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
                                                               value="{{ $filters['min_traffic'] ?? '' }}" placeholder="Min Traffic" min="0">
                                                    </div>
                                                    <div class="col-6">
                                                        <input type="number" name="filters[max_traffic]" class="form-control"
                                                               value="{{ $filters['max_traffic'] ?? '' }}" placeholder="Max Traffic" min="0">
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
                                                        <option value="{{ $niche }}"
                                                                {{ ($filters['niche'] ?? '') == $niche ? 'selected' : '' }}>
                                                            {{ $niche }}
                                                        </option>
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
                                                        <option value="{{ $code }}"
                                                                {{ ($filters['country'] ?? '') == $code ? 'selected' : '' }}>
                                                            {{ $country }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="card card-secondary">
                                <div class="card-header">
                                    <h3 class="card-title">Advanced Settings</h3>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Follow-up Template</label>
                                                <select name="followup_template_id" class="form-control select2">
                                                    <option value="">No Follow-up</option>
                                                    @foreach($followup_templates as $template)
                                                        <option value="{{ $template->id }}"
                                                                {{ old('followup_template_id', $campaign->followup_template_id) == $template->id ? 'selected' : '' }}>
                                                            {{ $template->name }}
                                                        </option>
                                                    @endforeach
                                                </select>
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
                                                           value="{{ old('scheduled_for', $campaign->scheduled_for ? $campaign->scheduled_for->format('Y-m-d H:i:s') : '') }}"
                                                           placeholder="Start immediately">
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Priority</label>
                                                <select name="priority" class="form-control">
                                                    <option value="1" {{ $campaign->priority == 1 ? 'selected' : '' }}>Low</option>
                                                    <option value="5" {{ $campaign->priority == 5 ? 'selected' : '' }}>Normal</option>
                                                    <option value="10" {{ $campaign->priority == 10 ? 'selected' : '' }}>High</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            @php $settings = $campaign->settings ?? []; @endphp
                                            <div class="form-group">
                                                <label>Daily Email Limit</label>
                                                <input type="number" name="settings[daily_limit]" class="form-control"
                                                       value="{{ $settings['daily_limit'] ?? auth()->user()->getRemainingDailyLimit() }}"
                                                       min="1" max="{{ auth()->user()->getRemainingDailyLimit() }}">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card-footer">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Update Campaign
                            </button>
                            <a href="{{ route('campaigns.show', $campaign) }}" class="btn btn-default">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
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
        });
    </script>
@endpush