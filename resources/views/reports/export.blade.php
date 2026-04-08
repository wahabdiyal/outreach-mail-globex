</div>
<div class="card-body">
    <p class="text-muted mb-4">
        Select the type of data and format you'd like to export. Your data will be generated and downloaded to your device.
    </p>

    <form id="exportForm" method="GET" action="{{ route('reports.export') }}">
        <div class="row mb-4">
            <!-- Data Type Selection -->
            <div class="col-md-6">
                <div class="form-group">
                    <label for="exportType" class="font-weight-bold">
                        <i class="fas fa-database"></i> Data Type
                    </label>
                    <select name="type" id="exportType" class="form-control form-control-lg" required>
                        <option value="">-- Select Data Type --</option>
                        <option value="campaigns">
                            📊 Campaigns
                        </option>
                        <option value="bloggers">
                            👥 Bloggers
                        </option>
                        <option value="emails">
                            ✉️ Sent Emails
                        </option>
                        <option value="quotes">
                            💰 Price Quotes
                        </option>
                    </select>
                    <small class="text-muted d-block mt-2">
                        Choose what data you want to export
                    </small>
                </div>
            </div>

            <!-- Format Selection -->
            <div class="col-md-6">
                <div class="form-group">
                    <label for="exportFormat" class="font-weight-bold">
                        <i class="fas fa-file"></i> File Format
                    </label>
                    <select name="format" id="exportFormat" class="form-control form-control-lg" required>
                        <option value="">-- Select Format --</option>
                        <option value="csv">
                            📋 CSV (Excel/Spreadsheet)
                        </option>
                        <option value="json">
                            {} JSON (API/Development)
                        </option>
                        <option value="pdf">
                            📄 PDF (Report)
                        </option>
                    </select>
                    <small class="text-muted d-block mt-2">
                        Choose your preferred file format
                    </small>
                </div>
            </div>
        </div>

        <!-- Options -->
        <div class="row mb-4">
            <div class="col-md-12">
                <div class="form-group">
                    <label class="font-weight-bold">
                        <i class="fas fa-sliders-h"></i> Export Options
                    </label>
                    <div class="custom-control custom-checkbox mb-2">
                        <input type="checkbox" class="custom-control-input" id="includeStats" name="include_stats">
                        <label class="custom-control-label" for="includeStats">
                            Include Summary Statistics
                        </label>
                    </div>
                    <div class="custom-control custom-checkbox mb-2">
                        <input type="checkbox" class="custom-control-input" id="includeCharts" name="include_charts">
                        <label class="custom-control-label" for="includeCharts">
                            Include Charts & Visualizations (PDF only)
                        </label>
                    </div>
                    <div class="custom-control custom-checkbox">
                        <input type="checkbox" class="custom-control-input" id="includeTimestamp" name="include_timestamp" checked>
                        <label class="custom-control-label" for="includeTimestamp">
                            Include Timestamp
                        </label>
                    </div>
                </div>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="row">
            <div class="col-md-12">
                <button type="submit" class="btn btn-success btn-lg btn-block">
                    <i class="fas fa-download"></i> Export Data
                </button>
            </div>
        </div>
    </form>
</div>
</div>

<!-- Export Information -->
<div class="row mt-4">
    <!-- CSV Info -->
    <div class="col-md-6 mb-3">
        <div class="card card-info">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-file-csv"></i> CSV Format
                </h3>
            </div>
            <div class="card-body">
                <ul class="list-unstyled text-muted">
                    <li class="mb-2">
                        <i class="fas fa-check"></i> Best for spreadsheets (Excel, Google Sheets)
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-check"></i> Lightweight and easy to share
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-check"></i> Universal compatibility
                    </li>
                    <li>
                        <i class="fas fa-check"></i> Easy data analysis and filtering
                    </li>
                </ul>
            </div>
        </div>
    </div>

    <!-- JSON Info -->
    <div class="col-md-6 mb-3">
        <div class="card card-success">
            <div class="card-header">
                <h3 class="card-title">
                    {} JSON Format
                </h3>
            </div>
            <div class="card-body">
                <ul class="list-unstyled text-muted">
                    <li class="mb-2">
                        <i class="fas fa-check"></i> Perfect for API integration
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-check"></i> Maintains data structure
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-check"></i> Great for developers
                    </li>
                    <li>
                        <i class="fas fa-check"></i> Easily import to other systems
                    </li>
                </ul>
            </div>
        </div>
    </div>

    <!-- PDF Info -->
    <div class="col-md-6 mb-3">
        <div class="card card-warning">
            <div class="card-header">
                <h3 class="card-title">
                    📄 PDF Format
                </h3>
            </div>
            <div class="card-body">
                <ul class="list-unstyled text-muted">
                    <li class="mb-2">
                        <i class="fas fa-check"></i> Professional report format
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-check"></i> Includes charts and visualizations
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-check"></i> Great for presentations
                    </li>
                    <li>
                        <i class="fas fa-check"></i> Easy to share and print
                    </li>
                </ul>
            </div>
        </div>
    </div>

    <!-- Data Types Info -->
    <div class="col-md-6 mb-3">
        <div class="card card-secondary">
            <div class="card-header">
                <h3 class="card-title">
                    📊 What's Included
                </h3>
            </div>
            <div class="card-body">
                <ul class="list-unstyled text-muted small">
                    <li class="mb-1">
                        <i class="fas fa-check"></i> <strong>Campaigns:</strong> All campaign data with metrics
                    </li>
                    <li class="mb-1">
                        <i class="fas fa-check"></i> <strong>Bloggers:</strong> Full blogger database
                    </li>
                    <li class="mb-1">
                        <i class="fas fa-check"></i> <strong>Emails:</strong> All sent emails with engagement
                    </li>
                    <li>
                        <i class="fas fa-check"></i> <strong>Quotes:</strong> Price quotes data
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>

<!-- Recent Exports -->
<div class="row mt-3">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header bg-secondary">
                <h3 class="card-title">
                    <i class="fas fa-history"></i> Export Instructions
                </h3>
            </div>
            <div class="card-body">
                <ol class="text-muted">
                    <li class="mb-2">
                        <strong>Select Data Type:</strong> Choose what data you want to export (Campaigns, Bloggers, Emails, or Quotes)
                    </li>
                    <li class="mb-2">
                        <strong>Choose Format:</strong> Select your preferred format (CSV for spreadsheets, JSON for APIs, PDF for reports)
                    </li>
                    <li class="mb-2">
                        <strong>Configure Options:</strong> Choose whether to include stats, charts, or timestamps
                    </li>
                    <li class="mb-2">
                        <strong>Click Export:</strong> Click the "Export Data" button to generate your file
                    </li>
                    <li>
                        <strong>Download:</strong> Your file will automatically download to your device
                    </li>
                </ol>
            </div>
        </div>
    </div>
</div>

<!-- FAQ -->
<div class="row mt-3 mb-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header bg-info">
                <h3 class="card-title">
                    <i class="fas fa-question-circle"></i> Frequently Asked Questions
                </h3>
            </div>
            <div class="card-body">
                <div class="accordion" id="exportFaq">
                    <!-- FAQ 1 -->
                    <div class="card border-0 mb-2">
                        <div class="card-header p-0 border-0 bg-light">
                            <h2 class="mb-0">
                                <button class="btn btn-link" type="button" data-toggle="collapse" data-target="#faq1">
                                    <i class="fas fa-chevron-right"></i> What's the maximum file size?
                                </button>
                            </h2>
                        </div>
                        <div id="faq1" class="collapse" data-parent="#exportFaq">
                            <div class="card-body text-muted">
                                There is no maximum file size limit. You can export all your data at once.
                            </div>
                        </div>
                    </div>

                    <!-- FAQ 2 -->
                    <div class="card border-0 mb-2">
                        <div class="card-header p-0 border-0 bg-light">
                            <h2 class="mb-0">
                                <button class="btn btn-link" type="button" data-toggle="collapse" data-target="#faq2">
                                    <i class="fas fa-chevron-right"></i> How often can I export?
                                </button>
                            </h2>
                        </div>
                        <div id="faq2" class="collapse" data-parent="#exportFaq">
                            <div class="card-body text-muted">
                                You can export your data as often as you'd like. No limits or restrictions.
                            </div>
                        </div>
                    </div>

                    <!-- FAQ 3 -->
                    <div class="card border-0 mb-2">
                        <div class="card-header p-0 border-0 bg-light">
                            <h2 class="mb-0">
                                <button class="btn btn-link" type="button" data-toggle="collapse" data-target="#faq3">
                                    <i class="fas fa-chevron-right"></i> Is my data private?
                                </button>
                            </h2>
                        </div>
                        <div id="faq3" class="collapse" data-parent="#exportFaq">
                            <div class="card-body text-muted">
                                Yes, your data is completely private. Exports are only accessible to you and generated on-demand.
                            </div>
                        </div>
                    </div>

                    <!-- FAQ 4 -->
                    <div class="card border-0 mb-2">
                        <div class="card-header p-0 border-0 bg-light">
                            <h2 class="mb-0">
                                <button class="btn btn-link" type="button" data-toggle="collapse" data-target="#faq4">
                                    <i class="fas fa-chevron-right"></i> Can I export specific date ranges?
                                </button>
                            </h2>
                        </div>
                        <div id="faq4" class="collapse" data-parent="#exportFaq">
                            <div class="card-body text-muted">
                                Currently, exports include all available data. Contact support for custom date range exports.
                            </div>
                        </div>
                    </div>

                    <!-- FAQ 5 -->
                    <div class="card border-0">
                        <div class="card-header p-0 border-0 bg-light">
                            <h2 class="mb-0">
                                <button class="btn btn-link" type="button" data-toggle="collapse" data-target="#faq5">
                                    <i class="fas fa-chevron-right"></i> Which format should I choose?
                                </button>
                            </h2>
                        </div>
                        <div id="faq5" class="collapse" data-parent="#exportFaq">
                            <div class="card-body text-muted">
                                <ul class="mb-0">
                                    <li><strong>CSV:</strong> Best for spreadsheets and data analysis</li>
                                    <li><strong>JSON:</strong> Best for developers and API integration</li>
                                    <li><strong>PDF:</strong> Best for reports and presentations</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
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
            // Form validation
            $('#exportForm').on('submit', function(e) {
                var type = $('#exportType').val();
                var format = $('#exportFormat').val();

                if (!type || !format) {
                    e.preventDefault();
                    alert('Please select both data type and format');
                    return false;
                }

                // Show loading state
                $(this).find('button[type="submit"]').prop('disabled', true)
                    .html('<i class="fas fa-spinner fa-spin"></i> Generating Export...');
            });

            // Format selection change
            $('#exportFormat').on('change', function() {
                var format = $(this).val();

                // Disable chart option for non-PDF formats
                if (format !== 'pdf') {
                    $('#includeCharts').prop('disabled', true).prop('checked', false);
                } else {
                    $('#includeCharts').prop('disabled', false);
                }
            });

            // Trigger format change on load
            $('#exportFormat').trigger('change');
        });
    </script>
@endpush

@push('styles')
    <style>
        .form-control-lg {
            padding: 0.75rem 1rem;
            font-size: 1rem;
        }

        .card-header {
            border-bottom: 2px solid #dee2e6;
        }

        .accordion .card {
            border: 1px solid #dee2e6 !important;
        }

        .btn-link {
            color: #333;
            text-decoration: none;
            font-weight: 500;
        }

        .btn-link:hover {
            color: #007bff;
        }

        .custom-checkbox .custom-control-label {
            cursor: pointer;
            user-select: none;
        }

        .list-unstyled li {
            margin-bottom: 8px;
        }

        .info-section {
            padding: 15px;
            border-left: 4px solid #007bff;
            background-color: #f8f9fa;
            margin-bottom: 15px;
            border-radius: 4px;
        }
    </style>
@endpush
