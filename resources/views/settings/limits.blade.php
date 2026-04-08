@extends('adminlte::page')

@section('title', 'Limits Settings')
@section('page_title', 'Rate Limits & Restrictions')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Limits Settings</li>
@endsection

@section('content')
    <div class="container-fluid">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <!-- Settings Navigation Tabs -->
                <div class="card mb-4">
                    <div class="card-header bg-primary">
                        <h3 class="card-title">Settings</h3>
                    </div>
                    <div class="card-body p-0">
                        <ul class="nav nav-tabs" role="tablist">
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('settings.general') }}">
                                    <i class="fas fa-cogs"></i> General
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('settings.email') }}">
                                    <i class="fas fa-envelope"></i> Email
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link active" href="{{ route('settings.limits') }}">
                                    <i class="fas fa-gauge"></i> Limits
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('settings.api') }}">
                                    <i class="fas fa-key"></i> API Keys
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('settings.profile') }}">
                                    <i class="fas fa-user"></i> Profile
                                </a>
                            </li>
                            @can('manage_users')
                                <li class="nav-item">
                                    <a class="nav-link" href="{{ route('settings.users') }}">
                                        <i class="fas fa-users"></i> Users
                                    </a>
                                </li>
                            @endcan
                        </ul>
                    </div>
                </div>

                <!-- Limits Form -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-tachometer-alt"></i> Rate Limits Configuration
                        </h3>
                        <div class="card-tools">
                            <span class="text-muted small">Control sending and usage restrictions</span>
                        </div>
                    </div>
                    <form action="{{ route('settings.limits.update') }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="card-body">
                            @php
                                $limitsSettings = Auth::user()->settings['limits'] ?? [];
                            @endphp

                                    <!-- Campaign Limits -->
                            <div class="card card-outline card-primary mb-3">
                                <div class="card-header">
                                    <h3 class="card-title">
                                        <i class="fas fa-envelope-open"></i> Campaign Limits
                                    </h3>
                                </div>
                                <div class="card-body">
                                    <!-- Daily Campaign Limit -->
                                    <div class="form-group">
                                        <label for="daily_campaign_limit" class="font-weight-bold">
                                            Daily Campaign Limit
                                        </label>
                                        <div class="input-group input-group-lg">
                                            <input type="number" name="daily_campaign_limit" id="daily_campaign_limit"
                                                   class="form-control @error('daily_campaign_limit') is-invalid @enderror"
                                                   value="{{ old('daily_campaign_limit', $limitsSettings['daily_campaign_limit'] ?? 10) }}"
                                                   min="1" max="100" required>
                                            <div class="input-group-append">
                                                <span class="input-group-text">campaigns/day</span>
                                            </div>
                                        </div>
                                    </div>
                                    @error('daily_campaign_limit')
                                    <span class="invalid-feedback d-block">{{ $message }}</span>
                                    @enderror
                                    <small class="text-muted d-block mt-2">Maximum campaigns to create per day</small>
                                </div>

                                <!-- Max Bloggers Per Campaign -->
                                <div class="form-group">
                                    <label for="max_bloggers_per_campaign" class="font-weight-bold">
                                        Max Bloggers Per Campaign
                                    </label>
                                    <div class="input-group input-group-lg">
                                        <input type="number" name="max_bloggers_per_campaign" id="max_bloggers_per_campaign"
                                               class="form-control @error('max_bloggers_per_campaign') is-invalid @enderror"
                                               value="{{ old('max_bloggers_per_campaign', $limitsSettings['max_bloggers_per_campaign'] ?? 500) }}"
                                               min="1" max="10000" required>
                                        <div class="input-group-append">
                                            <span class="input-group-text">bloggers</span>
                                        </div>
                                    </div>
                                    @error('max_bloggers_per_campaign')
                                    <span class="invalid-feedback d-block">{{ $message }}</span>
                                    @enderror
                                    <small class="text-muted d-block mt-2">Maximum bloggers per campaign</small>
                                </div>
                            </div>
                        </div>

                        <!-- Email Limits -->
                        <div class="card card-outline card-info mb-3">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-envelope"></i> Email Limits
                                </h3>
                            </div>
                            <div class="card-body">
                                <!-- Daily Email Limit -->
                                <div class="form-group">
                                    <label for="daily_email_limit" class="font-weight-bold">
                                        Daily Email Limit
                                    </label>
                                    <div class="input-group input-group-lg">
                                        <input type="number" name="daily_email_limit" id="daily_email_limit"
                                               class="form-control @error('daily_email_limit') is-invalid @enderror"
                                               value="{{ old('daily_email_limit', $limitsSettings['daily_email_limit'] ?? 1000) }}"
                                               min="1" max="10000" required>
                                        <div class="input-group-append">
                                            <span class="input-group-text">emails/day</span>
                                        </div>
                                    </div>
                                    @error('daily_email_limit')
                                    <span class="invalid-feedback d-block">{{ $message }}</span>
                                    @enderror
                                    <small class="text-muted d-block mt-2">Maximum emails to send per day</small>
                                </div>

                                <!-- Max Follow-ups Per Email -->
                                <div class="form-group">
                                    <label for="max_followups_per_email" class="font-weight-bold">
                                        Max Follow-ups Per Email
                                    </label>
                                    <div class="input-group input-group-lg">
                                        <input type="number" name="max_followups_per_email" id="max_followups_per_email"
                                               class="form-control @error('max_followups_per_email') is-invalid @enderror"
                                               value="{{ old('max_followups_per_email', $limitsSettings['max_followups_per_email'] ?? 3) }}"
                                               min="0" max="10" required>
                                        <div class="input-group-append">
                                            <span class="input-group-text">follow-ups</span>
                                        </div>
                                    </div>
                                    @error('max_followups_per_email')
                                    <span class="invalid-feedback d-block">{{ $message }}</span>
                                    @enderror
                                    <small class="text-muted d-block mt-2">Maximum follow-up emails per initial email</small>
                                </div>
                            </div>
                        </div>

                        <!-- Cooldown Periods -->
                        <div class="card card-outline card-warning mb-3">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-hourglass-end"></i> Cooldown Periods
                                </h3>
                            </div>
                            <div class="card-body">
                                <!-- Email Cooldown -->
                                <div class="form-group">
                                    <label for="email_cooldown_minutes" class="font-weight-bold">
                                        Email Cooldown Period
                                    </label>
                                    <div class="input-group input-group-lg">
                                        <input type="number" name="email_cooldown_minutes" id="email_cooldown_minutes"
                                               class="form-control @error('email_cooldown_minutes') is-invalid @enderror"
                                               value="{{ old('email_cooldown_minutes', $limitsSettings['email_cooldown_minutes'] ?? 0) }}"
                                               min="0" max="1440" required>
                                        <div class="input-group-append">
                                            <span class="input-group-text">minutes</span>
                                        </div>
                                    </div>
                                    @error('email_cooldown_minutes')
                                    <span class="invalid-feedback d-block">{{ $message }}</span>
                                    @enderror
                                    <small class="text-muted d-block mt-2">Minimum time between sending to same blogger (0 = no cooldown)</small>
                                </div>

                                <!-- Blogger Cooldown -->
                                <div class="form-group">
                                    <label for="blogger_cooldown_days" class="font-weight-bold">
                                        Blogger Cooldown Period
                                    </label>
                                    <div class="input-group input-group-lg">
                                        <input type="number" name="blogger_cooldown_days" id="blogger_cooldown_days"
                                               class="form-control @error('blogger_cooldown_days') is-invalid @enderror"
                                               value="{{ old('blogger_cooldown_days', $limitsSettings['blogger_cooldown_days'] ?? 30) }}"
                                               min="1" max="365" required>
                                        <div class="input-group-append">
                                            <span class="input-group-text">days</span>
                                        </div>
                                    </div>
                                    @error('blogger_cooldown_days')
                                    <span class="invalid-feedback d-block">{{ $message }}</span>
                                    @enderror
                                    <small class="text-muted d-block mt-2">Minimum time between contacts to same blogger</small>
                                </div>
                            </div>
                        </div>

                        <!-- Recommended Values -->
                        <div class="row">
                            <div class="col-md-6">
                                <div class="alert alert-info">
                                    <h6 class="font-weight-bold mb-2">
                                        <i class="fas fa-lightbulb"></i> Conservative Settings
                                    </h6>
                                    <ul class="list-unstyled text-sm mb-0">
                                        <li>Daily Campaign: 5</li>
                                        <li>Daily Emails: 500</li>
                                        <li>Emails Per Minute: 5</li>
                                        <li>Blogger Cooldown: 60 days</li>
                                    </ul>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="alert alert-success">
                                    <h6 class="font-weight-bold mb-2">
                                        <i class="fas fa-chart-line"></i> Aggressive Settings
                                    </h6>
                                    <ul class="list-unstyled text-sm mb-0">
                                        <li>Daily Campaign: 20</li>
                                        <li>Daily Emails: 2000</li>
                                        <li>Emails Per Minute: 20</li>
                                        <li>Blogger Cooldown: 14 days</li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <!-- Info Alert -->
                        <div class="alert alert-warning mt-3">
                            <i class="fas fa-exclamation-triangle"></i>
                            <strong>Important:</strong> Higher limits may impact email deliverability. Start conservative and increase gradually based on results.
                        </div>
                </div>

                <div class="card-footer">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="fas fa-save"></i> Save Changes
                    </button>
                    <a href="{{ route('settings.general') }}" class="btn btn-secondary btn-lg">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                </div>
                </form>
            </div>
        </div>
    </div>
    </div>
@endsection

@push('styles')
    <style>
        .nav-tabs .nav-link {
            color: #6c757d;
            border-bottom: 3px solid transparent;
            font-weight: 500;
        }
        .nav-tabs .nav-link.active {
            border-bottom-color: #007bff;
            color: #007bff;
        }
        .form-control-lg {
            padding: 0.75rem 1rem;
        }
        .card.card-outline {
            border-top: 3px solid;
        }
        .alert {
            margin-bottom: 20px;
        }
    </style>
@endpush
