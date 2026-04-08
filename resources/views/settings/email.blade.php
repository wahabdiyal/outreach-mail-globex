@extends('adminlte::page')

@section('title', 'Email Settings')
@section('page_title', 'Email Settings')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Email Settings</li>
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
                                <a class="nav-link active" href="{{ route('settings.email') }}">
                                    <i class="fas fa-envelope"></i> Email
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('settings.limits') }}">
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

                <!-- Email Settings Form -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-envelope"></i> Email Configuration
                        </h3>
                        <div class="card-tools">
                            <span class="text-muted small">Configure email sending parameters</span>
                        </div>
                    </div>
                    <form action="{{ route('settings.email.update') }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="card-body">
                            @php
                                $emailSettings = Auth::user()->settings['email'] ?? [];
                            @endphp

                                    <!-- Sender Information -->
                            <div class="card card-outline card-primary mb-3">
                                <div class="card-header">
                                    <h3 class="card-title">
                                        <i class="fas fa-user-tie"></i> Sender Information
                                    </h3>
                                </div>
                                <div class="card-body">
                                    <!-- From Name -->
                                    <div class="form-group">
                                        <label for="mail_from_name" class="font-weight-bold">
                                            Sender Name
                                        </label>
                                        <input type="text" name="mail_from_name" id="mail_from_name"
                                               class="form-control form-control-lg @error('mail_from_name') is-invalid @enderror"
                                               value="{{ old('mail_from_name', $emailSettings['mail_from_name'] ?? '') }}" required>
                                        @error('mail_from_name')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                        @enderror
                                        <small class="text-muted d-block mt-2">How your name appears in recipient emails</small>
                                    </div>

                                    <!-- From Email -->
                                    <div class="form-group">
                                        <label for="mail_from_address" class="font-weight-bold">
                                            Sender Email Address
                                        </label>
                                        <input type="email" name="mail_from_address" id="mail_from_address"
                                               class="form-control form-control-lg @error('mail_from_address') is-invalid @enderror"
                                               value="{{ old('mail_from_address', $emailSettings['mail_from_address'] ?? '') }}" required>
                                        @error('mail_from_address')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                        @enderror
                                        <small class="text-muted d-block mt-2">Email address that sends the messages</small>
                                    </div>
                                </div>
                            </div>

                            <!-- Rate Limiting -->
                            <div class="card card-outline card-info mb-3">
                                <div class="card-header">
                                    <h3 class="card-title">
                                        <i class="fas fa-tachometer-alt"></i> Rate Limiting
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
                                                   value="{{ old('daily_email_limit', $emailSettings['daily_email_limit'] ?? 1000) }}"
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

                                    <!-- Emails Per Minute -->
                                    <div class="form-group">
                                        <label for="emails_per_minute" class="font-weight-bold">
                                            Emails Per Minute
                                        </label>
                                        <div class="input-group input-group-lg">
                                            <input type="number" name="emails_per_minute" id="emails_per_minute"
                                                   class="form-control @error('emails_per_minute') is-invalid @enderror"
                                                   value="{{ old('emails_per_minute', $emailSettings['emails_per_minute'] ?? 10) }}"
                                                   min="1" max="100" required>
                                            <div class="input-group-append">
                                                <span class="input-group-text">emails/minute</span>
                                            </div>
                                        </div>
                                        @error('emails_per_minute')
                                        <span class="invalid-feedback d-block">{{ $message }}</span>
                                        @enderror
                                        <small class="text-muted d-block mt-2">Emails sent per minute to avoid rate limiting</small>
                                    </div>
                                </div>
                            </div>

                            <!-- Follow-up Configuration -->
                            <div class="card card-outline card-success mb-3">
                                <div class="card-header">
                                    <h3 class="card-title">
                                        <i class="fas fa-envelope-open-text"></i> Follow-up Schedule
                                    </h3>
                                </div>
                                <div class="card-body">
                                    <label class="font-weight-bold d-block mb-3">
                                        Days Between Follow-ups
                                    </label>
                                    <div id="followupContainer">
                                        @php
                                            $followupDays = old('followup_days', $emailSettings['followup_days'] ?? [3, 7, 14]);
                                        @endphp
                                        @foreach($followupDays as $index => $day)
                                            <div class="input-group input-group-lg mb-2">
                                            <span class="input-group-prepend">
                                                <span class="input-group-text">
                                                    <i class="fas fa-mail-bulk"></i> Follow-up {{ $index + 1 }}
                                                </span>
                                            </span>
                                                <input type="number" name="followup_days[]" class="form-control"
                                                       value="{{ $day }}" min="1" max="30" required>
                                                <span class="input-group-append">
                                                <span class="input-group-text">days</span>
                                                @if($index > 0)
                                                        <button type="button" class="btn btn-danger remove-followup" data-index="{{ $index }}">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                                    @endif
                                            </span>
                                            </div>
                                        @endforeach
                                    </div>
                                    <button type="button" id="addFollowup" class="btn btn-sm btn-secondary mt-2">
                                        <i class="fas fa-plus"></i> Add Follow-up
                                    </button>
                                    <small class="text-muted d-block mt-2">Set when automatic follow-ups should be sent</small>
                                </div>
                            </div>

                            <!-- Auto-Verify Option -->
                            <div class="card card-outline card-warning">
                                <div class="card-header">
                                    <h3 class="card-title">
                                        <i class="fas fa-check-circle"></i> Auto-Verification
                                    </h3>
                                </div>
                                <div class="card-body">
                                    <div class="custom-control custom-checkbox">
                                        <input type="hidden" name="auto_verify_high_confidence" value="0">
                                        <input type="checkbox" class="custom-control-input" id="auto_verify"
                                               name="auto_verify_high_confidence" value="1"
                                                {{ old('auto_verify_high_confidence', $emailSettings['auto_verify_high_confidence'] ?? false) ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="auto_verify">
                                            <strong>Auto-verify emails with high confidence</strong>
                                        </label>
                                    </div>
                                    <small class="text-muted d-block mt-2">
                                        Automatically mark emails as verified if confidence score is above 95%
                                    </small>
                                </div>
                            </div>

                            <!-- Info Alert -->
                            <div class="alert alert-info mt-3">
                                <i class="fas fa-info-circle"></i>
                                <strong>Rate Limiting Tips:</strong> Set daily and per-minute limits based on your sending reputation. Lower limits help maintain deliverability.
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

@push('scripts')
    <script>
        $(document).ready(function() {
            let followupCount = {{ count($followupDays) }};

            $('#addFollowup').on('click', function() {
                followupCount++;
                const newInput = `
                    <div class="input-group input-group-lg mb-2">
                        <span class="input-group-prepend">
                            <span class="input-group-text">
                                <i class="fas fa-mail-bulk"></i> Follow-up ${followupCount}
                            </span>
                        </span>
                        <input type="number" name="followup_days[]" class="form-control" value="0" min="1" max="30" required>
                        <span class="input-group-append">
                            <span class="input-group-text">days</span>
                            <button type="button" class="btn btn-danger remove-followup" data-index="${followupCount}">
                                <i class="fas fa-trash"></i>
                            </button>
                        </span>
                    </div>
                `;
                $('#followupContainer').append(newInput);
            });

            $(document).on('click', '.remove-followup', function() {
                $(this).closest('.input-group').remove();
            });
        });
    </script>
@endpush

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
    </style>
@endpush
