@extends('adminlte::page')

@section('title', 'Create Email Template')
@section('page_title', 'Create Email Template')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('templates.index') }}">Templates</a></li>
    <li class="breadcrumb-item active">Create</li>
@endsection

@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-8">
                <div class="card card-primary">
                    <div class="card-header">
                        <h3 class="card-title">Create New Email Template</h3>
                    </div>
                    <form action="{{ route('templates.store') }}" method="POST" id="templateForm">
                        @csrf
                        <div class="card-body">
                            <!-- Basic Information -->
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="name">Template Name *</label>
                                        <input type="text" class="form-control @error('name') is-invalid @enderror"
                                               id="name" name="name" placeholder="e.g., Initial Outreach - Tech Blogs"
                                               value="{{ old('name') }}" required>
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
                                            <option value="initial" {{ old('type') == 'initial' ? 'selected' : '' }}>Initial Outreach</option>
                                            <option value="followup" {{ old('type') == 'followup' ? 'selected' : '' }}>Follow-up</option>
                                            <option value="response" {{ old('type') == 'response' ? 'selected' : '' }}>Response to Inquiry</option>
                                            <option value="negotiation" {{ old('type') == 'negotiation' ? 'selected' : '' }}>Price Negotiation</option>
                                            <option value="confirmation" {{ old('type') == 'confirmation' ? 'selected' : '' }}>Confirmation</option>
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
                                            <option value="en" {{ old('language') == 'en' ? 'selected' : '' }}>English</option>
                                            <option value="es" {{ old('language') == 'es' ? 'selected' : '' }}>Spanish</option>
                                            <option value="fr" {{ old('language') == 'fr' ? 'selected' : '' }}>French</option>
                                            <option value="de" {{ old('language') == 'de' ? 'selected' : '' }}>German</option>
                                            <option value="it" {{ old('language') == 'it' ? 'selected' : '' }}>Italian</option>
                                            <option value="pt" {{ old('language') == 'pt' ? 'selected' : '' }}>Portuguese</option>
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
                                       value="{{ old('subject') }}" required>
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
                                          id="body" name="body" rows="15" required>{{ old('body') }}</textarea>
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
                                        @if(old('variables'))
                                            @foreach(old('variables', []) as $key => $value)
                                                <div class="variable-row row mb-2">
                                                    <div class="col-md-5">
                                                        <input type="text" class="form-control" name="variables[{{ $key }}][name]"
                                                               placeholder="Variable name" value="{{ $value['name'] ?? '' }}">
                                                    </div>
                                                    <div class="col-md-5">
                                                        <input type="text" class="form-control" name="variables[{{ $key }}][description]"
                                                               placeholder="Description" value="{{ $value['description'] ?? '' }}">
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
                                        <input type="checkbox" class="custom-control-input" id="is_active" name="is_active" value="1" checked>
                                        <label class="custom-control-label" for="is_active">
                                            Active (available for use)
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card-footer">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Create Template
                            </button>
                            <a href="{{ route('templates.index') }}" class="btn btn-default">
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
                        <div class="text-muted text-center py-5">
                            <i class="fas fa-eye-slash fa-2x mb-3 d-block"></i>
                            Fill in the form to preview
                        </div>
                    </div>
                </div>

                <!-- Template Tips -->
                <div class="card card-outline card-info mt-3">
                    <div class="card-header">
                        <h3 class="card-title">Tips</h3>
                    </div>
                    <div class="card-body">
                        <ul class="list-unstyled">
                            <li class="mb-2">
                                <strong>Keep it short:</strong> Most emails are read on mobile
                            </li>
                            <li class="mb-2">
                                <strong>Use variables:</strong> Personalize with @{{blogger_name}}
                            </li>
                            <li class="mb-2">
                                <strong>Clear CTA:</strong> Have a single clear call-to-action
                            </li>
                            <li class="mb-2">
                                <strong>Professional tone:</strong> Be respectful and courteous
                            </li>
                            <li class="mb-2">
                                <strong>Test first:</strong> Always send a test email
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            let variableCount = {{ old('variables') ? count(old('variables')) : 0 }};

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
