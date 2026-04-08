@extends('adminlte::page')

@section('title', 'System Logs')
@section('page_title', 'System Logs')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">System Logs</li>
@endsection

@section('content')
    <div class="container-fluid">
        <!-- Log Statistics -->
        <div class="row mb-4">
            <!-- Total Logs -->
            <div class="col-md-3">
                <div class="info-box">
                    <span class="info-box-icon bg-primary">
                        <i class="fas fa-file-alt"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Total Logs</span>
                        <span class="info-box-number">{{ count($logs) }}</span>
                    </div>
                </div>
            </div>

            <!-- Error Logs -->
            <div class="col-md-3">
                <div class="info-box">
                    <span class="info-box-icon bg-danger">
                        <i class="fas fa-exclamation-circle"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Error Logs</span>
                        <span class="info-box-number">{{ count($errorLogs) }}</span>
                    </div>
                </div>
            </div>

            <!-- Critical Issues -->
            <div class="col-md-3">
                <div class="info-box">
                    <span class="info-box-icon bg-warning">
                        <i class="fas fa-exclamation-triangle"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Critical</span>
                        <span class="info-box-number">
                            {{ count(array_filter($errorLogs, fn($log) => str_contains($log, '.CRITICAL') || str_contains($log, '.ALERT') || str_contains($log, '.EMERGENCY'))) }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Last Updated -->
            <div class="col-md-3">
                <div class="info-box">
                    <span class="info-box-icon bg-info">
                        <i class="fas fa-clock"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Last Updated</span>
                        <span class="info-box-number text-sm">Just now</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Logs Tabs -->
        <div class="card">
            <div class="card-header p-0 border-bottom-0">
                <ul class="nav nav-tabs" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" href="#all-logs" data-toggle="tab" role="tab">
                            <i class="fas fa-list"></i> All Logs
                            <span class="badge badge-primary ml-2">{{ count($logs) }}</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#error-logs" data-toggle="tab" role="tab">
                            <i class="fas fa-exclamation-circle"></i> Errors Only
                            <span class="badge badge-danger ml-2">{{ count($errorLogs) }}</span>
                        </a>
                    </li>
                </ul>
            </div>

            <div class="card-body p-0">
                <div class="tab-content">
                    <!-- All Logs Tab -->
                    <div class="tab-pane fade show active" id="all-logs" role="tabpanel">
                        @if(count($logs) > 0)
                            <div class="log-viewer">
                                <div class="log-controls p-3 border-bottom bg-light">
                                    <div class="row align-items-center">
                                        <div class="col-md-6">
                                            <input type="text" id="logSearch" class="form-control"
                                                   placeholder="Search logs...">
                                        </div>
                                        <div class="col-md-6 text-right">
                                            <button class="btn btn-sm btn-info" id="expandAll">
                                                <i class="fas fa-expand"></i> Expand All
                                            </button>
                                            <button class="btn btn-sm btn-secondary" id="collapseAll">
                                                <i class="fas fa-compress"></i> Collapse All
                                            </button>
                                            <a href="{{ route('system.logs') }}" class="btn btn-sm btn-warning">
                                                <i class="fas fa-sync"></i> Refresh
                                            </a>
                                        </div>
                                    </div>
                                </div>

                                <div class="log-content">
                                    <pre id="logOutput" class="mb-0"><code>@foreach($logs as $log)
                                                {{ $log }}
                                            @endforeach</code></pre>
                                </div>
                            </div>
                        @else
                            <div class="alert alert-success text-center py-5 m-0">
                                <i class="fas fa-check-circle fa-3x mb-3 d-block"></i>
                                <h5>No Log Files Found</h5>
                                <p class="text-muted mb-0">Check back when your application generates logs</p>
                            </div>
                        @endif
                    </div>

                    <!-- Error Logs Tab -->
                    <div class="tab-pane fade" id="error-logs" role="tabpanel">
                        @if(count($errorLogs) > 0)
                            <div class="log-viewer">
                                <div class="log-controls p-3 border-bottom bg-light">
                                    <div class="row align-items-center">
                                        <div class="col-md-6">
                                            <input type="text" id="errorSearch" class="form-control"
                                                   placeholder="Search error logs...">
                                        </div>
                                        <div class="col-md-6 text-right">
                                            <a href="{{ route('system.logs') }}" class="btn btn-sm btn-warning">
                                                <i class="fas fa-sync"></i> Refresh
                                            </a>
                                        </div>
                                    </div>
                                </div>

                                <div class="log-content error-logs">
                                    @foreach($errorLogs as $error)
                                        @php
                                            $logLevel = 'ERROR';
                                            if (str_contains($error, '.CRITICAL')) {
                                                $logLevel = 'CRITICAL';
                                                $badgeClass = 'badge-danger';
                                            } elseif (str_contains($error, '.ALERT')) {
                                                $logLevel = 'ALERT';
                                                $badgeClass = 'badge-danger';
                                            } elseif (str_contains($error, '.EMERGENCY')) {
                                                $logLevel = 'EMERGENCY';
                                                $badgeClass = 'badge-dark';
                                            } else {
                                                $badgeClass = 'badge-danger';
                                            }
                                        @endphp
                                        <div class="log-entry error-entry p-3 border-bottom">
                                            <div class="mb-2">
                                                <span class="badge {{ $badgeClass }}">{{ $logLevel }}</span>
                                                <button class="btn btn-xs btn-outline-secondary float-right toggle-log">
                                                    <i class="fas fa-chevron-down"></i>
                                                </button>
                                            </div>
                                            <div class="log-text collapsed" style="display: none;">
                                                <pre class="mb-0 text-danger"><code>{{ $error }}</code></pre>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @else
                            <div class="alert alert-success text-center py-5 m-0">
                                <i class="fas fa-check-circle fa-3x mb-3 d-block"></i>
                                <h5>No Errors Found</h5>
                                <p class="text-muted mb-0">Your application is running without errors</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Log Information -->
        <div class="row mt-4">
            <div class="col-md-6">
                <div class="card card-info">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-lightbulb"></i> Log Levels
                        </h3>
                    </div>
                    <div class="card-body text-sm">
                        <div class="mb-2">
                            <span class="badge badge-success">DEBUG</span> Detailed debugging information
                        </div>
                        <div class="mb-2">
                            <span class="badge badge-info">INFO</span> Informational messages
                        </div>
                        <div class="mb-2">
                            <span class="badge badge-warning">WARNING</span> Warning conditions
                        </div>
                        <div class="mb-2">
                            <span class="badge badge-danger">ERROR</span> Error conditions
                        </div>
                        <div class="mb-2">
                            <span class="badge badge-danger">CRITICAL</span> Critical conditions
                        </div>
                        <div>
                            <span class="badge badge-dark">EMERGENCY</span> System is unusable
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card card-warning">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-exclamation-triangle"></i> Log Management
                        </h3>
                    </div>
                    <div class="card-body text-sm">
                        <p class="mb-3">
                            <strong>Log File Location:</strong>
                            <code>storage/logs/laravel.log</code>
                        </p>
                        <p class="mb-3">
                            <strong>Configure Logging:</strong>
                            <code>config/logging.php</code>
                        </p>
                        <p>
                            <strong>Clear Old Logs:</strong>
                            <code>php artisan logs:clear</code>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            // Log search functionality
            $('#logSearch').on('keyup', function() {
                const searchTerm = $(this).val().toLowerCase();
                const logs = $('#logOutput code').text().split('\n');
                const filtered = logs.filter(log => log.toLowerCase().includes(searchTerm) || searchTerm === '');
                $('#logOutput code').text(filtered.join('\n'));
            });

            // Error log search
            $('#errorSearch').on('keyup', function() {
                const searchTerm = $(this).val().toLowerCase();
                $('.error-entry').each(function() {
                    const text = $(this).text().toLowerCase();
                    $(this).toggle(text.includes(searchTerm) || searchTerm === '');
                });
            });

            // Toggle error details
            $('.toggle-log').on('click', function() {
                const logText = $(this).closest('.log-entry').find('.log-text');
                logText.slideToggle(200);
                $(this).find('i').toggleClass('fa-chevron-down fa-chevron-up');
            });

            // Expand all error logs
            $('#expandAll').on('click', function() {
                $('.log-text').slideDown(200);
                $('.toggle-log i').removeClass('fa-chevron-down').addClass('fa-chevron-up');
            });

            // Collapse all error logs
            $('#collapseAll').on('click', function() {
                $('.log-text').slideUp(200);
                $('.toggle-log i').removeClass('fa-chevron-up').addClass('fa-chevron-down');
            });
        });
    </script>
@endpush

@push('styles')
    <style>
        .info-box-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }
        .nav-tabs .nav-link {
            color: #6c757d;
            border-bottom: 3px solid transparent;
            font-weight: 500;
        }
        .nav-tabs .nav-link.active {
            border-bottom-color: #007bff;
            color: #007bff;
        }
        .log-viewer {
            max-height: 600px;
            overflow-y: auto;
        }
        .log-content {
            background-color: #1e1e1e;
            color: #d4d4d4;
            font-family: 'Courier New', monospace;
            padding: 15px;
        }
        .log-content pre {
            background: transparent;
            color: #d4d4d4;
            border: none;
            max-height: 550px;
            overflow-y: auto;
            margin: 0;
        }
        .log-content code {
            color: #d4d4d4;
            font-size: 12px;
            line-height: 1.5;
        }
        .log-entry {
            background-color: #f8f9fa;
            border-bottom: 1px solid #dee2e6;
        }
        .log-entry.error-entry {
            background-color: #fff5f5;
        }
        .error-logs .log-text {
            background-color: #1e1e1e;
            border-radius: 4px;
        }
        .error-logs pre {
            color: #ff6b6b;
            background-color: #1e1e1e;
        }
        .badge {
            padding: 0.35rem 0.65rem;
            font-weight: 500;
        }
        .toggle-log {
            cursor: pointer;
            transition: all 0.3s ease;
        }
    </style>
@endpush
