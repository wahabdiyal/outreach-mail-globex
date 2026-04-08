@extends('adminlte::page')

@section('title', 'Template Categories')
@section('page_title', 'Template Categories')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('templates.index') }}">Templates</a></li>
    <li class="breadcrumb-item active">Categories</li>
@endsection

@section('content')
    <div class="container-fluid">
        <div class="row mb-3">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Template Categories</h3>
                        <div class="card-tools">
                            <a href="{{ route('templates.create') }}" class="btn btn-primary btn-sm">
                                <i class="fas fa-plus"></i> Create Template
                            </a>
                            <a href="{{ route('templates.index') }}" class="btn btn-default btn-sm">
                                <i class="fas fa-list"></i> List View
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        @if($categories->count() > 0)
                            <!-- Template Types Overview -->
                            <div class="row mb-4">
                                <div class="col-md-12">
                                    <h5 class="font-weight-bold mb-3">Overview</h5>
                                </div>
                                @php
                                    $types = [
                                        'initial' => ['color' => 'primary', 'icon' => 'fa-paper-plane', 'label' => 'Initial Outreach'],
                                        'followup' => ['color' => 'info', 'icon' => 'fa-repeat', 'label' => 'Follow-up'],
                                        'response' => ['color' => 'success', 'icon' => 'fa-reply', 'label' => 'Response'],
                                        'negotiation' => ['color' => 'warning', 'icon' => 'fa-handshake', 'label' => 'Negotiation'],
                                        'confirmation' => ['color' => 'secondary', 'icon' => 'fa-check', 'label' => 'Confirmation'],
                                    ];
                                @endphp

                                @foreach($types as $typeKey => $typeInfo)
                                    @php
                                        $typeTemplates = $categories->get($typeKey);
                                        $count = $typeTemplates ? $typeTemplates->sum('count') : 0;
                                    @endphp
                                    <div class="col-md-6 col-lg-4 mb-3">
                                        <div class="info-box">
                                            <span class="info-box-icon bg-{{ $typeInfo['color'] }}">
                                                <i class="fas {{ $typeInfo['icon'] }}"></i>
                                            </span>
                                            <div class="info-box-content">
                                                <span class="info-box-text">{{ $typeInfo['label'] }}</span>
                                                <span class="info-box-number">{{ $count }}</span>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <hr class="mb-4">

                            <!-- Templates by Type -->
                            @foreach($categories as $type => $typeCategories)
                                @php
                                    $typeInfo = $types[$type] ?? ['color' => 'secondary', 'icon' => 'fa-folder', 'label' => ucfirst($type)];
                                @endphp
                                <div class="row mb-4">
                                    <div class="col-md-12">
                                        <h5 class="font-weight-bold mb-3">
                                            <i class="fas {{ $typeInfo['icon'] }}"></i>
                                            {{ $typeInfo['label'] }} Templates
                                        </h5>
                                    </div>

                                    @foreach($typeCategories->groupBy('language') as $language => $languageTemplates)
                                        <div class="col-md-6 col-lg-4 mb-3">
                                            <div class="card card-outline card-{{ $typeInfo['color'] }}">
                                                <div class="card-header">
                                                    <h5 class="card-title">
                                                        {{ strtoupper($language) }}
                                                        <span class="badge badge-{{ $typeInfo['color'] }} float-right">
                                                            {{ $languageTemplates->count() }}
                                                        </span>
                                                    </h5>
                                                </div>
                                                <div class="card-body p-0">
                                                    <ul class="list-group list-group-flush">
                                                        @foreach($languageTemplates as $item)
                                                            @php
                                                                $template = \App\Models\EmailTemplate::where('type', $item->type)
                                                                    ->where('language', $item->language)
                                                                    ->first();
                                                            @endphp
                                                            @if($template)
                                                                <li class="list-group-item">
                                                                    <a href="{{ route('templates.show', $template) }}" class="text-decoration-none">
                                                                        <div class="d-flex justify-content-between align-items-center">
                                                                            <div>
                                                                                <strong>{{ $template->name }}</strong>
                                                                                <br>
                                                                                <small class="text-muted">
                                                                                    @if($template->is_default)
                                                                                        <span class="badge badge-warning">Default</span>
                                                                                    @endif
                                                                                    @if($template->is_active)
                                                                                        <span class="badge badge-success">Active</span>
                                                                                    @else
                                                                                        <span class="badge badge-secondary">Inactive</span>
                                                                                    @endif
                                                                                </small>
                                                                            </div>
                                                                            <div class="text-right">
                                                                            <span class="badge badge-info">
                                                                                {{ $template->campaigns()->count() }} campaigns
                                                                            </span>
                                                                            </div>
                                                                        </div>
                                                                    </a>
                                                                </li>
                                                            @endif
                                                        @endforeach
                                                    </ul>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endforeach
                        @else
                            <div class="alert alert-info text-center">
                                <i class="fas fa-inbox"></i> No templates found. <a href="{{ route('templates.create') }}">Create one now</a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Category Guide -->
        <div class="row">
            <div class="col-md-12">
                <div class="card card-primary">
                    <div class="card-header">
                        <h3 class="card-title">Template Type Guide</h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-4">
                                    <h5><i class="fas fa-paper-plane text-primary"></i> Initial Outreach</h5>
                                    <p class="text-muted">
                                        First contact emails to bloggers. These should be compelling and introduce your offer clearly.
                                    </p>
                                </div>

                                <div class="mb-4">
                                    <h5><i class="fas fa-repeat text-info"></i> Follow-up</h5>
                                    <p class="text-muted">
                                        Sent after initial outreach receives no response. These should reference the previous email and add value.
                                    </p>
                                </div>

                                <div class="mb-4">
                                    <h5><i class="fas fa-reply text-success"></i> Response</h5>
                                    <p class="text-muted">
                                        Replies to blogger inquiries or negotiations. Use these to answer their questions professionally.
                                    </p>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="mb-4">
                                    <h5><i class="fas fa-handshake text-warning"></i> Negotiation</h5>
                                    <p class="text-muted">
                                        Used when discussing prices or terms. Be professional and flexible in your approach.
                                    </p>
                                </div>

                                <div class="mb-4">
                                    <h5><i class="fas fa-check text-secondary"></i> Confirmation</h5>
                                    <p class="text-muted">
                                        Final confirmation emails before article publication. Include all details clearly.
                                    </p>
                                </div>

                                <div class="alert alert-info mt-4">
                                    <strong>Tip:</strong> Create multiple templates for each type and test them to find the most effective ones.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    <style>
        .info-box {
            margin-bottom: 10px;
        }
        .card-outline {
            border-top: 3px solid;
        }
        .list-group-item {
            border-left: 0;
            border-right: 0;
        }
        .list-group-item:first-child {
            border-top: 0;
        }
        .list-group-item a {
            color: inherit;
        }
        .list-group-item a:hover {
            background-color: #f5f5f5;
        }
    </style>
@endpush
