@extends('adminlte::page')

@section('title', 'Edit Email Template')
@section('page_title', 'Edit Email Template')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('templates.index') }}">Templates</a></li>
    <li class="breadcrumb-item active">Edit</li>
@endsection

@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-8">
                <div class="card card-warning">
                    <div class="card-header">
                        <h3 class="card-title">Edit Email Template</h3>
                        <div class="card-tools">
                            <a href="{{ route('templates.show', $template) }}" class="btn btn-sm btn-info">
                                <i class="fas fa-eye"></i> View Template
                            </a>
                        </div>
                    </div>
                    <form action="{{ route('templates.update', $template) }}" method="POST" id="templateForm">
                        @csrf
                        @method('PUT')
                        <div class="card-body">
                            <!-- Basic Information -->
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="name">Template Name *</label>
                                        <input type="text" class="form-control @error('name') is-invalid @enderror"
                                               id="name" name="name" placeholder="e.g., Initial Outreach - Tech Blogs"
                                               value="{{ old('name', $template->name) }}" required>
                                        @error('name')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="type">Type *</label>
                                        <select class="form-control @error('type') is-invalid @enderror"
                                                id="type" name="type" required>
                                            <option value="">Select Type</option>
                                            <option value="initial" {{ old('type', $template->type) == 'initial' ? 'selected' : '' }}>Initial Outreach</option>
                                            <option value="followup" {{ old('type', $template->type) == 'followup' ? 'selected' : '' }}>Follow-up</option>
                                            <option value="response" {{ old('type', $template->type) == 'response' ? 'selected' : '' }}>Response to Inquiry</option>
                                            <option value="negotiation" {{ old('type', $template->type) == 'negotiation' ? 'selected' : '' }}>Price Negotiation</option>
                                            <option value="confirmation" {{ old('type', $template->type) == 'confirmation' ? 'selected' : '' }}>Confirmation</option>
                                        </select>
                                        @error('type')
                                        <span class="invalid-feedback d-block">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>
                            </div>

                            <!-- Language -->
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="language">Language *</label>
                                        <select class="form-control @error('language') is-invalid @enderror"
                                                id="language" name="language" required>
                                            <option value="">Select Language</option>
                                            <option value="en" {{ old('language', $template->language) == 'en' ? 'selected' : '' }}>English</option>
                                            <option value="es" {{ old('language', $template->language) == 'es' ? 'selected' : '' }}>Spanish</option>
                                            <option value="fr" {{ old('language', $template->language) == 'fr' ? 'selected' : '' }}>French</option>
                                            <option value="de" {{ old('language', $template->language) == 'de' ? 'selected' : '' }}>German</option>
                                            <option value="it" {{ old('language', $template->language) == 'it' ? 'selected' : '' }}>Italian</option>
                                            <option value="pt" {{ old('language', $template->language) == 'pt' ? 'selected' : '' }}>Portuguese</option>
                                        </select>
                                        @error('language')
                                        <span class="invalid-feedback d-block">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>
                            </div>

                            <!-- Subject Line -->
                            <div class="form-group">
                                <label for="subject">Email Subject *</label>
                                <input type="text" class="form-control @error('subject') is-invalid @enderror"
                                       id="subject" name="subject" placeholder="e.g., Guest Post Opportunity - @{{blogger_name}}"
                                       value="{{ old('subject', $template->subject) }}" required>
                                <small class="form-text text-muted">
                                    Use variables: @{{blogger_name}}, @{{website}}, @{{niche}}, @{{company_name}}
                                </small>
                                @error('subject')
                                <span class="invalid-feedback d-block">{{ $message }}</span>
                                @enderror
                            </div>

                            <!-- Email Body -->
                            <div class="form-group">
                                <label for="body">Email Body *</label>
                                <textarea class="form-control summernote @error('body') is-invalid @enderror"
                                          id="body" name="body" rows="15" required>{{ old('body', $template->body) }}</textarea>
                                <small class="form-text text-muted d-block mt-2">
                                    Available variables: @{{blogger_name}}, @{{website}}, @{{niche}}, @{{company_name}}, @{{unsubscribe_link}}
                                </small>
                                @error('body')
                                <span class="invalid-feedback d-block">{{ $message }}</span>
                                @enderror
                            </div>

                            <!-- Custom Variables -->
                            <div class="card card-secondary mt-3">
                                <div class="card-header">
                                    <h3 class="card-title">Custom Variables (Optional)</h3>
                                    <div class="card-tools">
                                        <button type="button" class="btn btn-tool btn-sm" id="addVariableBtn">
                                            <i class="fas fa-plus"></i> Add Variable
                                        </button>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div id="variablesContainer">
                                        @if($template->variables && count($template->variables) > 0)
                                            @foreach($template->variables as $key => $variable)
                                                <div class="variable-row row mb-2">
                                                    <div class="col-md-5">
                                                        <input type="text" class="form-control" name="variables[{{ $key }}][name]"
                                                               placeholder="Variable name" value="{{ $variable['name'] ?? '' }}">
                                                    </div>
                                                    <div class="col-md-5">
                                                        <input type="text" class="form-control" name="variables[{{ $key }}][description]"
                                                               placeholder="Description" value="{{ $variable['description'] ?? '' }}">
                                                    </div>
                                                    <div class="col-md-2">
                                                        <button type="button" class="btn btn-danger btn-sm remove-variable">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </div>
                                                </div>
                                            @endforeach
                                        @endif
                                    </div>
                                    <small class="form-text text-muted">
                                        Custom variables can be used in subject and body as @{{variable_name}}
                                    </small>
                                </div>
                            </div>

                            <!-- Status -->
                            <div class="card card-info mt-3">
                                <div class="card-header">
                                    <h3 class="card-title">Status & Settings</h3>
                                </div>
                                <div class="card-body">
                                    <div class="custom-control custom-checkbox">
                                        <input type="checkbox" class="custom-control-input" id="is_active" name="is_active" value="1"
                                                {{ old('is_active', $template->is_active) ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="is_active">
                                            Active (available for use)
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card-footer">
                            <button type="submit" class="btn btn-warning">
                                <i class="fas fa-save"></i> Update Template
                            </button>
                            <a href="{{ route('templates.show', $template) }}" class="btn btn-default">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Preview Panel -->
            <div class="col-md-4">
                <div class="card card-outline card-secondary">
                    <div class="card-header">
                        <h3 class="card-title">Preview</h3>
                    </div>
                    <div class="card-body" id="previewPanel" style="max-height: 600px; overflow-y: auto;">
                        <div class="email-preview">
                            <div class="preview-subject" style="background: #f8f9fa; padding: 10px; border-bottom: 1px solid #dee2e6; margin-bottom: 15px;">
                                <strong>Subject:</strong> {{ $template->subject }}
                            </div>
                            <div class="preview-body">
                                {!! $template->body !!}
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Test Email -->
                <div class="card card-outline card-success mt-3">
                    <div class="card-header">
                        <h3 class="card-title">Send Test Email</h3>
                    </div>
                    <div class="card-body">
                        <form id="testEmailForm">
                            <div class="form-group">
                                <label for="test_email">Email Address</label>
                                <input type="email" class="form-control" id="test_email" name="test_email"
                                       placeholder="your@email.com" required>
                            </div>
                            <button type="submit" class="btn btn-success btn-block">
                                <i class="fas fa-envelope"></i> Send Test Email
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Template Info -->
                <div class="card card-outline card-info mt-3">
                    <div class="card-header">
                        <h3 class="card-title">Template Info</h3>
                    </div>
                    <div class="card-body">
                        <dl class="row">
                            <dt class="col-sm-6">Created:</dt>
                            <dd class="col-sm-6">{{ $template->created_at->format('M d, Y') }}</dd>

                            <dt class="col-sm-6">Updated:</dt>
                            <dd class="col-sm-6">{{ $template->updated_at->format('M d, Y') }}</dd>

                            <dt class="col-sm-6">Usage:</dt>
                            <dd class="col-sm-6">
                                @php
                                    $campaigns = $template->campaigns()->count();
                                    $emails = $template->sentEmails()->count();
                                @endphp
                                {{ $campaigns }} campaigns, {{ $emails }} emails
                            </dd>

                            <dt class="col-sm-6">Reply Rate:</dt>
                            <dd class="col-sm-6">
                                <span class="badge badge-{{ $template->reply_rate >= 20 ? 'success' : ($template->reply_rate >= 10 ? 'warning' : 'danger') }}">
                                    {{ $template->reply_rate ?? 0 }}%
                                </span>
                            </dd>
                        </dl>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            let variableCount = {{ $template->variables && count($template->variables) > 0 ? count($template->variables) : 0 }};

            // Initialize Summernote
            $('#body').summernote({
                height: 400,
                toolbar: [
                    ['style', ['style']],
                    ['font', ['bold', 'underline', 'clear']],
                    ['fontname', ['fontname']],
                    ['color', ['color']],
                    ['para', ['ul', 'ol', 'paragraph']],
                    ['table', ['table']],
                    ['insert', ['link']],
                    ['view', ['fullscreen', 'codeview', 'help']]
                ]
            });

            // Preview update
            function updatePreview() {
                var subject = $('#subject').val();
                var body = $('#body').summernote('code');

                if (!subject && !body) {
                    $('#previewPanel').html(`
                        <div class="text-muted text-center py-5">
                            <i class="fas fa-eye-slash fa-2x mb-3 d-block"></i>
                            Fill in the form to preview
                        </div>
                    `);
                    return;
                }

                $('#previewPanel').html(`
                    <div class="email-preview">
                        <div class="preview-subject" style="background: #f8f9fa; padding: 10px; border-bottom: 1px solid #dee2e6; margin-bottom: 15px;">
                            <strong>Subject:</strong> ${subject}
                        </div>
                        <div class="preview-body">
                            ${body}
                        </div>
                    </div>
                `);
            }

            $('#subject').on('input', updatePreview);
            $('#body').on('summernote.change', updatePreview);

            // Add variable
            $('#addVariableBtn').click(function() {
                var html = `
                    <div class="variable-row row mb-2">
                        <div class="col-md-5">
                            <input type="text" class="form-control" name="variables[${variableCount}][name]"
                                   placeholder="Variable name">
                        </div>
                        <div class="col-md-5">
                            <input type="text" class="form-control" name="variables[${variableCount}][description]"
                                   placeholder="Description">
                        </div>
                        <div class="col-md-2">
                            <button type="button" class="btn btn-danger btn-sm remove-variable">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                `;
                $('#variablesContainer').append(html);
                variableCount++;
            });

            // Remove variable
            $(document).on('click', '.remove-variable', function() {
                $(this).closest('.variable-row').remove();
            });

            // Test email form submission
            $('#testEmailForm').submit(function(e) {
                e.preventDefault();
                var formData = $(this).serialize();

                $.ajax({
                    url: '{{ route("templates.sendTest", $template) }}',
                    type: 'POST',
                    data: formData,
                    beforeSend: function() {
                        showLoading();
                    },
                    success: function(response) {
                        hideLoading();
                        showSuccess(response.message);
                        $('#testEmailForm')[0].reset();
                    },
                    error: function(xhr) {
                        hideLoading();
                        showError(xhr.responseJSON.message || 'Failed to send test email');
                    }
                });
            });
        });
    </script>
@endpush

@push('styles')
    <style>
        .email-preview {
            background: white;
            padding: 15px;
            border: 1px solid #dee2e6;
            border-radius: 4px;
        }
        .preview-subject {
            word-break: break-word;
        }
        .preview-body {
            line-height: 1.6;
        }
    </style>
@endpush

