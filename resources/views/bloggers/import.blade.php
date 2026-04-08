@extends('adminlte::page')

@section('title', 'Import Bloggers')
@section('page_title', 'Import Bloggers')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('bloggers.index') }}">Bloggers</a></li>
    <li class="breadcrumb-item active">Import</li>
@endsection

@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-8 offset-md-2">
                <div class="card card-primary">
                    <div class="card-header">
                        <h3 class="card-title">Import Bloggers from CSV/Excel</h3>
                    </div>

                    <form action="{{ route('bloggers.import.process') }}" method="POST" enctype="multipart/form-data" id="importForm">
                        @csrf
                        <div class="card-body">
                            <!-- File Upload -->
                            <div class="form-group">
                                <label for="file">Select File</label>
                                <div class="custom-file">
                                    <input type="file" class="custom-file-input @error('file') is-invalid @enderror"
                                           id="file" name="file" accept=".xlsx,.xls,.csv" required>
                                    <label class="custom-file-label" for="file">Choose file...</label>
                                </div>
                                <small class="form-text text-muted">
                                    Supported formats: CSV, XLSX, XLS (Max 10MB)
                                </small>
                                @error('file')
                                <span class="invalid-feedback d-block">{{ $message }}</span>
                                @enderror
                            </div>

                            <!-- Update Existing -->
                            <div class="form-group">
                                <div class="custom-control custom-checkbox">
                                    <input type="checkbox" class="custom-control-input" id="update_existing"
                                           name="update_existing" value="1">
                                    <label class="custom-control-label" for="update_existing">
                                        Update existing bloggers (by email or website)
                                    </label>
                                </div>
                                <small class="form-text text-muted d-block mt-2">
                                    If unchecked, duplicate records will be skipped
                                </small>
                            </div>

                            <!-- Template Information -->
                            <div class="alert alert-info alert-dismissible fade show" role="alert">
                                <h5><i class="icon fas fa-info"></i> Required CSV/Excel Columns</h5>
                                <p>Your file must contain the following columns (exact names required):</p>
                                <ul class="mb-0">
                                    <li><strong>name</strong> - Blogger name (required)</li>
                                    <li><strong>email</strong> - Email address (required)</li>
                                    <li><strong>website</strong> - Website URL (required)</li>
                                    <li><strong>niche</strong> - Blog niche (required)</li>
                                    <li><strong>domain_rating</strong> - DR score 0-100 (optional)</li>
                                    <li><strong>monthly_traffic</strong> - Monthly visitors (optional)</li>
                                    <li><strong>country</strong> - Country code 2-char (optional)</li>
                                    <li><strong>language</strong> - Language code 2-char (optional)</li>
                                    <li><strong>guest_posting_price</strong> - Price in USD (optional)</li>
                                    <li><strong>link_insertion_price</strong> - Price in USD (optional)</li>
                                    <li><strong>press_release_price</strong> - Price in USD (optional)</li>
                                    <li><strong>currency</strong> - Currency code (optional, default: USD)</li>
                                    <li><strong>notes</strong> - Additional notes (optional)</li>
                                </ul>
                                <button type="button" class="btn btn-sm btn-primary mt-2" data-toggle="modal" data-target="#exampleModal">
                                    <i class="fas fa-download"></i> Download Template
                                </button>
                            </div>

                            <!-- Sample Data Preview -->
                            <div class="alert alert-light">
                                <h5><i class="icon fas fa-table"></i> Sample Format</h5>
                                <div class="table-responsive">
                                    <table class="table table-sm table-bordered">
                                        <thead>
                                        <tr>
                                            <th>name</th>
                                            <th>email</th>
                                            <th>website</th>
                                            <th>niche</th>
                                            <th>domain_rating</th>
                                            <th>monthly_traffic</th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        <tr>
                                            <td>John Smith</td>
                                            <td>john@example.com</td>
                                            <td>https://example.com</td>
                                            <td>Technology</td>
                                            <td>45</td>
                                            <td>10000</td>
                                        </tr>
                                        <tr>
                                            <td>Jane Doe</td>
                                            <td>jane@blog.com</td>
                                            <td>https://blog.com</td>
                                            <td>Finance</td>
                                            <td>52</td>
                                            <td>25000</td>
                                        </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- Tips -->
                            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                                <h5><i class="icon fas fa-lightbulb"></i> Import Tips</h5>
                                <ul class="mb-0">
                                    <li>Ensure all required columns are present in your file</li>
                                    <li>Email and website must be valid formats</li>
                                    <li>Duplicate emails/websites will be detected</li>
                                    <li>Domain Rating should be between 0-100</li>
                                    <li>Prices should be numeric values</li>
                                    <li>First row can be headers (will be auto-detected)</li>
                                </ul>
                            </div>
                        </div>

                        <div class="card-footer">
                            <button type="submit" class="btn btn-primary" id="submitBtn">
                                <i class="fas fa-file-import"></i> Import Bloggers
                            </button>
                            <a href="{{ route('bloggers.index') }}" class="btn btn-default">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Download Template Modal -->
        <div class="modal fade" id="exampleModal" tabindex="-1" role="dialog">
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Download Template</h5>
                        <button type="button" class="close" data-dismiss="modal">
                            <span>&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <p>Download the template file below and fill in your blogger data:</p>
                        <p class="text-muted"><small>The template includes all required and optional columns with example data.</small></p>
                    </div>
                    <div class="modal-footer">
                        <a href="{{ route('bloggers.template.download') }}" class="btn btn-primary">
                            <i class="fas fa-download"></i> Download Excel Template
                        </a>
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    <style>
        .alert {
            border-left: 4px solid #007bff;
        }
        .alert-info {
            border-left-color: #17a2b8;
        }
        .alert-warning {
            border-left-color: #ffc107;
        }
        .alert-light {
            border-left-color: #6c757d;
        }
        .table-responsive {
            overflow-x: auto;
        }
    </style>
@endpush

@push('scripts')
    <script>
        $(document).ready(function() {
            // Update file label with selected filename
            $('#file').on('change', function() {
                var fileName = $(this).val().split('\\').pop();
                $('.custom-file-label').text(fileName);
            });

            // Form submission with validation
            $('#importForm').submit(function(e) {
                e.preventDefault();

                var file = $('#file')[0].files[0];

                if (!file) {
                    showError('Please select a file');
                    return false;
                }

                // Check file size (10MB)
                if (file.size > 10 * 1024 * 1024) {
                    showError('File size exceeds 10MB limit');
                    return false;
                }

                // Check file type
                var allowedExtensions = ['csv', 'xlsx', 'xls'];
                var fileName = file.name;
                var fileExtension = fileName.split('.').pop().toLowerCase();

                if (!allowedExtensions.includes(fileExtension)) {
                    showError('Invalid file format. Allowed: CSV, XLSX, XLS');
                    return false;
                }

                // Show loading and disable button
                showLoading();
                $('#submitBtn').prop('disabled', true);

                // Submit form
                this.submit();
            });
        });
    </script>
@endpush
