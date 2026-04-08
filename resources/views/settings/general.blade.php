@extends('adminlte::page')

@section('title', 'General Settings')
@section('page_title', 'General Settings')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">General Settings</li>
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
                                <a class="nav-link active" href="{{ route('settings.general') }}">
                                    <i class="fas fa-cogs"></i> General
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('settings.email') }}">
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

                <!-- General Settings Form -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-sliders-h"></i> Application Settings
                        </h3>
                        <div class="card-tools">
                            <span class="text-muted small">Configure your application preferences</span>
                        </div>
                    </div>
                    <form action="{{ route('settings.general.update') }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="card-body">
                            <!-- Full Name -->
                            <div class="form-group">
                                <label for="name" class="font-weight-bold">
                                    <i class="fas fa-user"></i> Full Name
                                </label>
                                <input type="text" name="name" id="name" class="form-control form-control-lg @error('name') is-invalid @enderror"
                                       value="{{ old('name', Auth::user()->name) }}" required>
                                @error('name')
                                <span class="invalid-feedback">{{ $message }}</span>
                                @enderror
                                <small class="text-muted d-block mt-2">Your complete name as it should appear in the system</small>
                            </div>

                            <!-- Email Address -->
                            <div class="form-group">
                                <label for="email" class="font-weight-bold">
                                    <i class="fas fa-envelope"></i> Email Address
                                </label>
                                <input type="email" name="email" id="email" class="form-control form-control-lg @error('email') is-invalid @enderror"
                                       value="{{ old('email', Auth::user()->email) }}" required>
                                @error('email')
                                <span class="invalid-feedback">{{ $message }}</span>
                                @enderror
                                <small class="text-muted d-block mt-2">Used for account recovery and notifications</small>
                            </div>

                            <!-- Timezone Selection -->
                            <div class="form-group">
                                <label for="timezone" class="font-weight-bold">
                                    <i class="fas fa-globe"></i> Timezone
                                </label>
                                <select name="timezone" id="timezone" class="form-control form-control-lg @error('timezone') is-invalid @enderror" required>
                                    <option value="">-- Select Timezone --</option>
                                    @foreach(timezone_identifiers_list() as $timezone)
                                        <option value="{{ $timezone }}"
                                                {{ old('timezone', Auth::user()->timezone ?? config('app.timezone')) === $timezone ? 'selected' : '' }}>
                                            {{ $timezone }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('timezone')
                                <span class="invalid-feedback d-block">{{ $message }}</span>
                                @enderror
                                <small class="text-muted d-block mt-2">Used for scheduling and displaying times</small>
                            </div>

                            <!-- Language Selection -->
                            <div class="form-group">
                                <label for="language" class="font-weight-bold">
                                    <i class="fas fa-language"></i> Language
                                </label>
                                <select name="language" id="language" class="form-control form-control-lg @error('language') is-invalid @enderror" required>
                                    <option value="">-- Select Language --</option>
                                    <option value="en" {{ old('language', Auth::user()->language ?? 'en') === 'en' ? 'selected' : '' }}>
                                        🇺🇸 English
                                    </option>
                                    <option value="es" {{ old('language', Auth::user()->language ?? 'en') === 'es' ? 'selected' : '' }}>
                                        🇪🇸 Español
                                    </option>
                                    <option value="fr" {{ old('language', Auth::user()->language ?? 'en') === 'fr' ? 'selected' : '' }}>
                                        🇫🇷 Français
                                    </option>
                                    <option value="de" {{ old('language', Auth::user()->language ?? 'en') === 'de' ? 'selected' : '' }}>
                                        🇩🇪 Deutsch
                                    </option>
                                    <option value="it" {{ old('language', Auth::user()->language ?? 'en') === 'it' ? 'selected' : '' }}>
                                        🇮🇹 Italiano
                                    </option>
                                    <option value="pt" {{ old('language', Auth::user()->language ?? 'en') === 'pt' ? 'selected' : '' }}>
                                        🇵🇹 Português
                                    </option>
                                </select>
                                @error('language')
                                <span class="invalid-feedback d-block">{{ $message }}</span>
                                @enderror
                                <small class="text-muted d-block mt-2">Interface language preference</small>
                            </div>

                            <!-- Info Box -->
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle"></i>
                                <strong>Note:</strong> Changes to these settings will apply immediately to your account.
                            </div>
                        </div>

                        <div class="card-footer">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-save"></i> Save Changes
                            </button>
                            <a href="{{ route('dashboard') }}" class="btn btn-secondary btn-lg">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                        </div>
                    </form>
                </div>

                <!-- Settings Info -->
                <div class="row mt-4">
                    <div class="col-md-6">
                        <div class="card card-info">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-lightbulb"></i> Timezone Benefits
                                </h3>
                            </div>
                            <div class="card-body text-muted">
                                <ul class="list-unstyled">
                                    <li class="mb-2">
                                        <i class="fas fa-check text-success"></i> Schedule emails at the right time
                                    </li>
                                    <li class="mb-2">
                                        <i class="fas fa-check text-success"></i> View analytics in your local time
                                    </li>
                                    <li class="mb-2">
                                        <i class="fas fa-check text-success"></i> Better campaign scheduling
                                    </li>
                                    <li>
                                        <i class="fas fa-check text-success"></i> Accurate reporting timestamps
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="card card-success">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-globe"></i> Supported Languages
                                </h3>
                            </div>
                            <div class="card-body text-muted">
                                <ul class="list-unstyled">
                                    <li class="mb-2">
                                        🇺🇸 <strong>English</strong> - Full support
                                    </li>
                                    <li class="mb-2">
                                        🇪🇸 <strong>Español</strong> - Full support
                                    </li>
                                    <li class="mb-2">
                                        🇫🇷 <strong>Français</strong> - Full support
                                    </li>
                                    <li class="mb-2">
                                        🇩🇪 <strong>Deutsch</strong> - Full support
                                    </li>
                                    <li class="mb-2">
                                        🇮🇹 <strong>Italiano</strong> - Full support
                                    </li>
                                    <li>
                                        🇵🇹 <strong>Português</strong> - Full support
                                    </li>
                                </ul>
                            </div>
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
            // Timezone search
            $('#timezone').select2({
                placeholder: 'Search timezones...',
                allowClear: true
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
        .nav-tabs .nav-link:hover {
            border-bottom-color: #007bff;
            color: #007bff;
        }
        .nav-tabs .nav-link.active {
            border-bottom-color: #007bff;
            color: #007bff;
            background-color: transparent;
        }
        .form-control-lg {
            padding: 0.75rem 1rem;
            font-size: 1rem;
        }
    </style>
@endpush
