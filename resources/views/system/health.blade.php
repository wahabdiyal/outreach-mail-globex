@extends('adminlte::page')

@section('title', 'System Health')
@section('page_title', 'System Health Status')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">System Health</li>
@endsection

@section('content')
    <div class="container-fluid">
        <!-- Overall Status Header -->
        <div class="row mb-4">
            <div class="col-md-12">
                <div class="card @if($overall) card-success @else card-danger @endif">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-heartbeat"></i> Overall System Status
                        </h3>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-md-12">
                                @if($overall)
                                    <h2 class="text-success mb-0">
                                        <i class="fas fa-check-circle fa-2x"></i>
                                    </h2>
                                    <h4 class="text-success">All Systems Operational</h4>
                                    <p class="text-muted">Your system is running smoothly. All services are healthy.</p>
                                @else
                                    <h2 class="text-danger mb-0">
                                        <i class="fas fa-exclamation-circle fa-2x"></i>
                                    </h2>
                                    <h4 class="text-danger">System Issues Detected</h4>
                                    <p class="text-muted">One or more services require attention. See details below.</p>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Health Checks Grid -->
        <div class="row">
            <!-- Database Health -->
            <div class="col-md-6 mb-4">
                <div class="card @if($health['database']['status']) card-outline card-success @else card-outline card-danger @endif">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-database"></i> Database
                        </h3>
                        <div class="card-tools">
                            @if($health['database']['status'])
                                <span class="badge badge-success">
                                    <i class="fas fa-check"></i> Healthy
                                </span>
                            @else
                                <span class="badge badge-danger">
                                    <i class="fas fa-times"></i> Failed
                                </span>
                            @endif
                        </div>
                    </div>
                    <div class="card-body">
                        <p class="mb-3">
                            <strong>Status:</strong> {{ $health['database']['message'] }}
                        </p>
                        @if(!empty($health['database']['details']))
                            <div class="bg-light p-3 rounded">
                                @foreach($health['database']['details'] as $key => $value)
                                    <div class="mb-2">
                                        <strong>{{ $key }}:</strong>
                                        <span class="text-muted">{{ $value }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Cache Health -->
            <div class="col-md-6 mb-4">
                <div class="card @if($health['cache']['status']) card-outline card-success @else card-outline card-danger @endif">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-memory"></i> Cache
                        </h3>
                        <div class="card-tools">
                            @if($health['cache']['status'])
                                <span class="badge badge-success">
                                    <i class="fas fa-check"></i> Healthy
                                </span>
                            @else
                                <span class="badge badge-danger">
                                    <i class="fas fa-times"></i> Failed
                                </span>
                            @endif
                        </div>
                    </div>
                    <div class="card-body">
                        <p class="mb-3">
                            <strong>Status:</strong> {{ $health['cache']['message'] }}
                        </p>
                        @if(!empty($health['cache']['details']))
                            <div class="bg-light p-3 rounded">
                                @foreach($health['cache']['details'] as $key => $value)
                                    <div class="mb-2">
                                        <strong>{{ $key }}:</strong>
                                        <span class="text-muted">{{ $value }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Queue Health -->
            <div class="col-md-6 mb-4">
                <div class="card @if($health['queue']['status']) card-outline card-success @else card-outline card-danger @endif">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-tasks"></i> Queue
                        </h3>
                        <div class="card-tools">
                            @if($health['queue']['status'])
                                <span class="badge badge-success">
                                    <i class="fas fa-check"></i> Healthy
                                </span>
                            @else
                                <span class="badge badge-danger">
                                    <i class="fas fa-times"></i> Failed
                                </span>
                            @endif
                        </div>
                    </div>
                    <div class="card-body">
                        <p class="mb-3">
                            <strong>Status:</strong> {{ $health['queue']['message'] }}
                        </p>
                        @if(!empty($health['queue']['details']))
                            <div class="bg-light p-3 rounded">
                                @foreach($health['queue']['details'] as $key => $value)
                                    <div class="mb-2">
                                        <strong>{{ $key }}:</strong>
                                        <span class="text-muted">{{ $value }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Storage Health -->
            <div class="col-md-6 mb-4">
                <div class="card @if($health['storage']['status']) card-outline card-success @else card-outline card-danger @endif">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-hdd"></i> Storage
                        </h3>
                        <div class="card-tools">
                            @if($health['storage']['status'])
                                <span class="badge badge-success">
                                    <i class="fas fa-check"></i> Healthy
                                </span>
                            @else
                                <span class="badge badge-danger">
                                    <i class="fas fa-times"></i> Low Space
                                </span>
                            @endif
                        </div>
                    </div>
                    <div class="card-body">
                        <p class="mb-3">
                            <strong>Status:</strong> {{ $health['storage']['message'] }}
                        </p>
                        @if(!empty($health['storage']['details']))
                            <div class="bg-light p-3 rounded">
                                @foreach($health['storage']['details'] as $key => $value)
                                    <div class="mb-2">
                                        <strong>{{ $key }}:</strong>
                                        <span class="text-muted">{{ $value }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Environment Health -->
            <div class="col-md-12 mb-4">
                <div class="card @if($health['environment']['status']) card-outline card-success @else card-outline card-danger @endif">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-cog"></i> Environment
                        </h3>
                        <div class="card-tools">
                            @if($health['environment']['status'])
                                <span class="badge badge-success">
                                    <i class="fas fa-check"></i> Healthy
                                </span>
                            @else
                                <span class="badge badge-danger">
                                    <i class="fas fa-times"></i> Issues
                                </span>
                            @endif
                        </div>
                    </div>
                    <div class="card-body">
                        <p class="mb-3">
                            <strong>Status:</strong> {{ $health['environment']['message'] }}
                        </p>
                        @if(!empty($health['environment']['details']))
                            <div class="table-responsive">
                                <table class="table table-sm table-hover">
                                    <thead>
                                    <tr>
                                        <th>Configuration</th>
                                        <th>Status</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @foreach($health['environment']['details'] as $key => $value)
                                        <tr>
                                            <td><strong>{{ $key }}</strong></td>
                                            <td>
                                                @if($value)
                                                    <span class="badge badge-success">
                                                        <i class="fas fa-check"></i> Correct
                                                    </span>
                                                @else
                                                    <span class="badge badge-warning">
                                                        <i class="fas fa-exclamation-triangle"></i> Warning
                                                    </span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- System Actions -->
        <div class="row mt-4">
            <div class="col-md-12">
                <div class="card card-info">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-tools"></i> System Actions
                        </h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <p class="text-muted mb-2">
                                    <i class="fas fa-info-circle"></i> Clear application cache to free memory
                                </p>
                                <form action="{{ route('system.cache.clear') }}" method="POST" style="display:inline;">
                                    @csrf
                                    <button type="submit" class="btn btn-warning btn-sm">
                                        <i class="fas fa-broom"></i> Clear Cache
                                    </button>
                                </form>
                            </div>
                            <div class="col-md-4 mb-3">
                                <p class="text-muted mb-2">
                                    <i class="fas fa-info-circle"></i> Create a database backup
                                </p>
                                <a href="{{ route('system.backup') }}" class="btn btn-primary btn-sm">
                                    <i class="fas fa-database"></i> Manage Backups
                                </a>
                            </div>
                            <div class="col-md-4 mb-3">
                                <p class="text-muted mb-2">
                                    <i class="fas fa-info-circle"></i> View system logs and errors
                                </p>
                                <a href="{{ route('system.logs') }}" class="btn btn-secondary btn-sm">
                                    <i class="fas fa-file-alt"></i> View Logs
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Health Check Info -->
        <div class="row mt-4">
            <div class="col-md-12">
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i>
                    <strong>Health Checks:</strong> This page performs real-time checks on all critical system services.
                    Tests are run on database, cache, queue system, disk storage, and environment configuration.
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    <style>
        .card-outline {
            border-top: 3px solid;
        }
        .card-outline.card-success {
            border-top-color: #28a745;
        }
        .card-outline.card-danger {
            border-top-color: #dc3545;
        }
        .card-outline.card-warning {
            border-top-color: #ffc107;
        }
        .badge {
            padding: 0.5rem 1rem;
            font-weight: 500;
        }
        .bg-light {
            border: 1px solid #dee2e6;
        }
    </style>
@endpush
