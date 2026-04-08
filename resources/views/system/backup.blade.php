@extends('adminlte::page')

@section('title', 'Backup Management')
@section('page_title', 'Backup Management')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Backup Management</li>
@endsection

@section('content')
    <div class="container-fluid">
        <!-- Backup Statistics -->
        <div class="row mb-4">
            <!-- Total Backups -->
            <div class="col-md-4">
                <div class="info-box">
                    <span class="info-box-icon bg-primary">
                        <i class="fas fa-save"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Total Backups</span>
                        <span class="info-box-number">{{ count($backups) }}</span>
                    </div>
                </div>
            </div>

            <!-- Total Size -->
            <div class="col-md-4">
                <div class="info-box">
                    <span class="info-box-icon bg-info">
                        <i class="fas fa-database"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Total Size</span>
                        <span class="info-box-number text-sm">
                            {{ number_format(array_sum(array_column($backups, 'size')) / 1024 / 1024, 2) }} MB
                        </span>
                    </div>
                </div>
            </div>

            <!-- Latest Backup -->
            <div class="col-md-4">
                <div class="info-box">
                    <span class="info-box-icon bg-success">
                        <i class="fas fa-check-circle"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Latest Backup</span>
                        <span class="info-box-number text-sm">
                            @if(count($backups) > 0)
                                {{ \Carbon\Carbon::createFromTimestamp($backups[0]['modified'])->diffForHumans() }}
                            @else
                                Never
                            @endif
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Create Backup Card -->
        <div class="card card-success mb-4">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-plus-circle"></i> Create New Backup
                </h3>
                <div class="card-tools">
                    <span class="text-muted small">Create a backup of your database</span>
                </div>
            </div>
            <div class="card-body">
                <p class="text-muted mb-3">
                    <i class="fas fa-info-circle"></i>
                    Click the button below to create a new database backup. This will be stored securely
                    and can be used for recovery or data export.
                </p>
                <form action="{{ route('system.backup.create') }}" method="POST" style="display:inline;">
                    @csrf
                    <button type="submit" class="btn btn-success btn-lg">
                        <i class="fas fa-plus"></i> Create Backup Now
                    </button>
                </form>
            </div>
        </div>

        <!-- Backups List -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-list"></i> Backup History
                </h3>
                <div class="card-tools">
                    <input type="text" class="form-control form-control-sm" style="width: 150px;"
                           id="backupSearch" placeholder="Search backups...">
                </div>
            </div>
            <div class="card-body p-0">
                @if(count($backups) > 0)
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered mb-0">
                            <thead>
                            <tr>
                                <th>Filename</th>
                                <th>Size</th>
                                <th>Created</th>
                                <th>File Type</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                            </thead>
                            <tbody id="backupTableBody">
                            @foreach($backups as $backup)
                                @php
                                    $fileSize = $backup['size'];
                                    $fileExt = strtoupper(pathinfo($backup['name'], PATHINFO_EXTENSION));
                                    $createdDate = \Carbon\Carbon::createFromTimestamp($backup['modified']);
                                    $fileSizeFormatted = $fileSize >= 1024 * 1024 * 1024 
                                        ? number_format($fileSize / 1024 / 1024 / 1024, 2) . ' GB'
                                        : number_format($fileSize / 1024 / 1024, 2) . ' MB';
                                @endphp
                                <tr class="backup-row">
                                    <td>
                                        <strong>
                                            <i class="fas fa-file-archive"></i> {{ $backup['name'] }}
                                        </strong>
                                    </td>
                                    <td>
                                        {{ $fileSizeFormatted }}
                                    </td>
                                    <td>
                                        <small>{{ $createdDate->format('M d, Y H:i:s') }}</small>
                                        <br>
                                        <small class="text-muted">{{ $createdDate->diffForHumans() }}</small>
                                    </td>
                                    <td>
                                        <span class="badge badge-info">{{ $fileExt }}</span>
                                    </td>
                                    <td>
                                        <span class="badge badge-success">
                                            <i class="fas fa-check"></i> Ready
                                        </span>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-info backup-info-btn"
                                                data-toggle="tooltip" title="View details">
                                            <i class="fas fa-info-circle"></i>
                                        </button>
                                        <a href="#" class="btn btn-sm btn-primary backup-download-btn">
                                            <i class="fas fa-download"></i> Download
                                        </a>
                                        <button class="btn btn-sm btn-danger backup-delete-btn"
                                                onclick="return confirm('Are you sure?')">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="alert alert-info text-center py-5 m-0">
                        <i class="fas fa-save fa-3x mb-3 d-block text-muted"></i>
                        <h5>No Backups Yet</h5>
                        <p class="text-muted">Create your first backup to get started</p>
                    </div>
                @endif
            </div>
        </div>

        <!-- Backup Information -->
        <div class="row mt-4">
            <div class="col-md-6">
                <div class="card card-info">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-lightbulb"></i> Backup Best Practices
                        </h3>
                    </div>
                    <div class="card-body text-sm">
                        <ul class="list-unstyled">
                            <li class="mb-2">
                                <i class="fas fa-check text-success"></i> Create regular backups (daily/weekly)
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-check text-success"></i> Test backup restoration periodically
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-check text-success"></i> Store backups in multiple locations
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-check text-success"></i> Monitor backup success/failure
                            </li>
                            <li>
                                <i class="fas fa-check text-success"></i> Document recovery procedures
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
                        <p class="mb-3">
                            <strong>Backup Location:</strong>
                            <code>storage/app/backups</code>
                        </p>
                        <p class="mb-3">
                            <strong>Manual Backup Command:</strong>
                            <code>php artisan backup:run</code>
                        </p>
                        <p>
                            <strong>Backup Configuration:</strong>
                            <code>config/backup.php</code>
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
            // Backup search functionality
            $('#backupSearch').on('keyup', function() {
                const searchTerm = $(this).val().toLowerCase();
                $('.backup-row').each(function() {
                    const filename = $(this).find('strong').text().toLowerCase();
                    $(this).toggle(filename.includes(searchTerm) || searchTerm === '');
                });
            });

            // Initialize tooltips
            $('[data-toggle="tooltip"]').tooltip();

            // Backup info button
            $('.backup-info-btn').on('click', function() {
                const row = $(this).closest('tr');
                const filename = row.find('strong').text().trim();
                const size = row.find('td').eq(1).text().trim();
                const created = row.find('td').eq(2).text().trim();

                alert(`Backup: ${filename}\nSize: ${size}\nCreated: ${created}`);
            });

            // Backup download button
            $('.backup-download-btn').on('click', function(e) {
                e.preventDefault();
                const filename = $(this).closest('tr').find('strong').text().trim();
                // Replace with actual download route
                window.location.href = `/system/backup/download/${filename}`;
            });

            // Backup delete button
            $('.backup-delete-btn').on('click', function() {
                const filename = $(this).closest('tr').find('strong').text().trim();
                // Replace with actual delete route
                window.location.href = `/system/backup/delete/${filename}`;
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
        .info-box-content .info-box-number {
            font-weight: bold;
            color: #007bff;
        }
        .info-box-content .info-box-text {
            color: #6c757d;
            font-size: 12px;
            font-weight: 500;
        }
        .table td {
            vertical-align: middle;
        }
        .badge {
            padding: 0.35rem 0.65rem;
        }
        code {
            background-color: #f8f9fa;
            padding: 0.25rem 0.5rem;
            border-radius: 0.25rem;
            color: #d63384;
        }
    </style>
@endpush
