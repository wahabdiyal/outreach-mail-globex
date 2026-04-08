@extends('adminlte::page')

@section('title', 'Queue Management')
@section('page_title', 'Queue Management')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Queue Management</li>
@endsection

@section('content')
    <div class="container-fluid">
        <!-- Queue Statistics -->
        <div class="row mb-4">
            <!-- Pending Jobs -->
            <div class="col-md-3">
                <div class="info-box">
                    <span class="info-box-icon bg-info">
                        <i class="fas fa-hourglass-start"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Pending Jobs</span>
                        <span class="info-box-number">{{ $queueStats['pending'] }}</span>
                    </div>
                </div>
            </div>

            <!-- Failed Jobs -->
            <div class="col-md-3">
                <div class="info-box">
                    <span class="info-box-icon bg-danger">
                        <i class="fas fa-exclamation-triangle"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Failed Jobs</span>
                        <span class="info-box-number">{{ $queueStats['failed'] }}</span>
                    </div>
                </div>
            </div>

            <!-- Processed Today -->
            <div class="col-md-3">
                <div class="info-box">
                    <span class="info-box-icon bg-success">
                        <i class="fas fa-check-circle"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Processed Today</span>
                        <span class="info-box-number">{{ $queueStats['processed_today'] }}</span>
                    </div>
                </div>
            </div>

            <!-- Failed Today -->
            <div class="col-md-3">
                <div class="info-box">
                    <span class="info-box-icon bg-warning">
                        <i class="fas fa-times-circle"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Failed Today</span>
                        <span class="info-box-number">{{ $queueStats['failed_today'] }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Queue Tabs -->
        <div class="card">
            <div class="card-header p-0 border-bottom-0">
                <ul class="nav nav-tabs" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" href="#pending" data-toggle="tab" role="tab">
                            <i class="fas fa-hourglass-start"></i> Pending Jobs
                            <span class="badge badge-info ml-2">{{ $queueStats['pending'] }}</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#failed" data-toggle="tab" role="tab">
                            <i class="fas fa-times-circle"></i> Failed Jobs
                            <span class="badge badge-danger ml-2">{{ $queueStats['failed'] }}</span>
                        </a>
                    </li>
                </ul>
            </div>

            <div class="card-body">
                <div class="tab-content">
                    <!-- Pending Jobs Tab -->
                    <div class="tab-pane fade show active" id="pending" role="tabpanel">
                        @if($recentJobs->count() > 0)
                            <div class="table-responsive">
                                <table class="table table-hover table-bordered">
                                    <thead>
                                    <tr>
                                        <th style="width: 50px">ID</th>
                                        <th>Queue</th>
                                        <th>Payload</th>
                                        <th>Attempts</th>
                                        <th>Created</th>
                                        <th>Reserved Until</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @foreach($recentJobs as $job)
                                        <tr>
                                            <td>
                                                <code class="text-muted text-sm">{{ substr($job->id, 0, 8) }}...</code>
                                            </td>
                                            <td>
                                                <span class="badge badge-primary">{{ $job->queue }}</span>
                                            </td>
                                            <td>
                                                <button class="btn btn-xs btn-info" data-toggle="tooltip" title="View payload">
                                                    <i class="fas fa-code"></i>
                                                </button>
                                            </td>
                                            <td>
                                                <span class="badge badge-secondary">{{ $job->attempts ?? 0 }}</span>
                                            </td>
                                            <td>
                                                <small>{{ \Carbon\Carbon::createFromTimestamp($job->created_at)->diffForHumans() }}</small>
                                            </td>
                                            <td>
                                                @if($job->reserved_at)
                                                    <small class="text-warning">
                                                        <i class="fas fa-lock"></i> Reserved
                                                    </small>
                                                @else
                                                    <small class="text-success">
                                                        <i class="fas fa-check"></i> Ready
                                                    </small>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="alert alert-success text-center">
                                <i class="fas fa-check-circle fa-2x mb-2 d-block"></i>
                                <h5>No Pending Jobs</h5>
                                <p class="text-muted mb-0">All jobs have been processed</p>
                            </div>
                        @endif
                    </div>

                    <!-- Failed Jobs Tab -->
                    <div class="tab-pane fade" id="failed" role="tabpanel">
                        @if($recentFailures->count() > 0)
                            <div class="table-responsive">
                                <table class="table table-hover table-bordered">
                                    <thead>
                                    <tr>
                                        <th style="width: 50px">ID</th>
                                        <th>Queue</th>
                                        <th>Connection</th>
                                        <th>Exception</th>
                                        <th>Failed At</th>
                                        <th>Action</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @foreach($recentFailures as $failure)
                                        <tr>
                                            <td>
                                                <code class="text-muted text-sm">{{ substr($failure->id, 0, 8) }}...</code>
                                            </td>
                                            <td>
                                                <span class="badge badge-danger">{{ $failure->queue }}</span>
                                            </td>
                                            <td>
                                                <small>{{ $failure->connection }}</small>
                                            </td>
                                            <td>
                                                <button class="btn btn-xs btn-warning" data-toggle="modal"
                                                        data-target="#exceptionModal{{ $loop->index }}">
                                                    <i class="fas fa-exclamation"></i> View
                                                </button>
                                            </td>
                                            <td>
                                                <small>{{ \Carbon\Carbon::createFromTimestamp($failure->failed_at)->diffForHumans() }}</small>
                                            </td>
                                            <td>
                                                <button class="btn btn-xs btn-info" title="Retry job">
                                                    <i class="fas fa-redo"></i> Retry
                                                </button>
                                            </td>
                                        </tr>

                                        <!-- Exception Modal -->
                                        <div class="modal fade" id="exceptionModal{{ $loop->index }}" tabindex="-1">
                                            <div class="modal-dialog modal-lg">
                                                <div class="modal-content">
                                                    <div class="modal-header bg-danger">
                                                        <h5 class="modal-title text-white">Exception Details</h5>
                                                        <button type="button" class="close text-white" data-dismiss="modal">
                                                            <span>&times;</span>
                                                        </button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <pre class="bg-light p-3 rounded">{{ $failure->exception }}</pre>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="alert alert-success text-center">
                                <i class="fas fa-check-circle fa-2x mb-2 d-block"></i>
                                <h5>No Failed Jobs</h5>
                                <p class="text-muted mb-0">All jobs are executing successfully</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Queue Information -->
        <div class="row mt-4">
            <div class="col-md-6">
                <div class="card card-info">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-lightbulb"></i> Queue Management Tips
                        </h3>
                    </div>
                    <div class="card-body text-sm">
                        <ul class="list-unstyled">
                            <li class="mb-2">
                                <i class="fas fa-check text-success"></i> Monitor pending jobs regularly
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-check text-success"></i> Keep queue worker processes running
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-check text-success"></i> Review failed jobs for errors
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-check text-success"></i> Retry failed jobs when appropriate
                            </li>
                            <li>
                                <i class="fas fa-check text-success"></i> Clean up old failed jobs periodically
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card card-warning">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-exclamation-triangle"></i> Important Notes
                        </h3>
                    </div>
                    <div class="card-body text-sm">
                        <ul class="list-unstyled">
                            <li class="mb-2">
                                <i class="fas fa-info text-info"></i> Queue worker: <code>php artisan queue:work</code>
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-info text-info"></i> View failed jobs: <code>php artisan queue:failed</code>
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-info text-info"></i> Retry failed jobs: <code>php artisan queue:retry all</code>
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-info text-info"></i> Flush queue: <code>php artisan queue:flush</code>
                            </li>
                            <li>
                                <i class="fas fa-info text-info"></i> Production: Use supervisor or systemd for workers
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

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
        .badge {
            padding: 0.35rem 0.65rem;
        }
        pre {
            max-height: 400px;
            overflow-y: auto;
        }
    </style>
@endpush
