@extends('adminlte::page')

@section('title', 'Connect Gmail Account')
@section('page_title', 'Connect Gmail Account')

@section('content_header')
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">Connect Account</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('gmail.accounts.index') }}">Gmail Accounts</a></li>
                        <li class="breadcrumb-item active">Connect Account</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('content')
    <div class="container-fluid">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="card card-primary">
                    <div class="card-header bg-primary">
                        <h3 class="card-title">
                            <i class="fab fa-google"></i> Connect Gmail Account
                        </h3>
                    </div>
                    <div class="card-body">
                        <div class="text-center mb-4">
                            <i class="fab fa-google fa-5x text-danger mb-3"></i>
                            <h5>Secure OAuth Connection</h5>
                            <p class="text-muted">
                                You will be redirected to Google's login page. Your email will be securely connected to this application.
                            </p>
                        </div>

                        <div class="alert alert-info">
                            <h5 class="alert-heading">
                                <i class="fas fa-info-circle"></i> Before You Connect
                            </h5>
                            <ul class="mb-0">
                                <li>Make sure you're using a Gmail account you want to use for outreach</li>
                                <li>Enable "Less secure app access" if using regular Gmail (not recommended)</li>
                                <li>Use App Passwords if you have 2-Factor Authentication enabled (recommended)</li>
                                <li>You can disconnect this account anytime from the accounts list</li>
                            </ul>
                        </div>

                        <!-- Steps -->
                        <div class="row mb-4">
                            <div class="col-md-12">
                                <h5 class="font-weight-bold mb-3">Connection Steps</h5>
                                <div class="timeline">
                                    <div class="time-label">
                                        <span class="badge badge-primary">Step 1</span>
                                    </div>
                                    <div class="timeline-item">
                                        <h3 class="timeline-header">
                                            <i class="fas fa-click"></i> Click Connect Button
                                        </h3>
                                        <div class="timeline-body">
                                            You will be redirected to Google's secure login page.
                                        </div>
                                    </div>

                                    <div class="time-label">
                                        <span class="badge badge-info">Step 2</span>
                                    </div>
                                    <div class="timeline-item">
                                        <h3 class="timeline-header">
                                            <i class="fas fa-sign-in-alt"></i> Sign In with Google
                                        </h3>
                                        <div class="timeline-body">
                                            Log in with the Gmail account you want to connect.
                                        </div>
                                    </div>

                                    <div class="time-label">
                                        <span class="badge badge-success">Step 3</span>
                                    </div>
                                    <div class="timeline-item">
                                        <h3 class="timeline-header">
                                            <i class="fas fa-check-circle"></i> Grant Permissions
                                        </h3>
                                        <div class="timeline-body">
                                            Approve access to your Gmail account for sending emails.
                                        </div>
                                    </div>

                                    <div class="time-label">
                                        <span class="badge badge-success">Complete</span>
                                    </div>
                                    <div class="timeline-item">
                                        <h3 class="timeline-header no-border">
                                            <i class="fas fa-check"></i> Account Connected
                                        </h3>
                                        <div class="timeline-body">
                                            Your account is ready to use for sending emails.
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Permissions Info -->
                        <div class="card card-outline card-warning mb-3">
                            <div class="card-header">
                                <h3 class="card-title">Permissions Required</h3>
                            </div>
                            <div class="card-body">
                                <p class="text-muted mb-2">
                                    We request the following permissions from Google:
                                </p>
                                <ul class="mb-0">
                                    <li><strong>Send emails:</strong> To send outreach emails on your behalf</li>
                                    <li><strong>Read emails:</strong> To verify delivery and track responses</li>
                                    <li><strong>Basic account info:</strong> To verify and label your account</li>
                                </ul>
                            </div>
                        </div>

                        <!-- FAQ -->
                        <div class="card card-outline card-secondary mb-4">
                            <div class="card-header">
                                <h3 class="card-title">Frequently Asked Questions</h3>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <strong>Is this connection secure?</strong>
                                    <p class="text-muted mb-0">
                                        Yes! We use OAuth 2.0 which is the standard for secure authentication. Your password is never shared with us.
                                    </p>
                                </div>
                                <div class="mb-3">
                                    <strong>Can I use multiple Gmail accounts?</strong>
                                    <p class="text-muted mb-0">
                                        Yes, you can connect multiple Gmail accounts and manage them separately.
                                    </p>
                                </div>
                                <div class="mb-3">
                                    <strong>What if I want to disconnect?</strong>
                                    <p class="text-muted mb-0">
                                        You can disconnect anytime from the Gmail accounts list. Your data will be retained.
                                    </p>
                                </div>
                                <div>
                                    <strong>Is there a limit to emails per day?</strong>
                                    <p class="text-muted mb-0">
                                        Gmail has rate limits (typically 300/day for standard accounts). We track this and alert you when approaching limits.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card-footer bg-light">
                        <form action="{{ route('gmail.auth.url') }}" method="GET">
                            @csrf
                            <button type="submit" class="btn btn-danger btn-lg btn-block">
                                <i class="fab fa-google"></i> Connect with Google
                            </button>
                        </form>
                        <a href="{{ route('gmail.accounts.index') }}" class="btn btn-default btn-block mt-2">
                            <i class="fas fa-arrow-left"></i> Back to Accounts
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    <style>
        .timeline {
            position: relative;
            padding: 20px 0;
        }

        .timeline::before {
            content: '';
            position: absolute;
            left: 30px;
            top: 0;
            bottom: 0;
            width: 4px;
            background: #e9ecef;
        }

        .time-label {
            margin-bottom: 15px;
            margin-left: 20px;
        }

        .time-label span {
            padding: 5px 10px;
        }

        .timeline-item {
            margin-bottom: 30px;
            margin-left: 100px;
            padding-bottom: 15px;
            border-bottom: 1px solid #e9ecef;
        }

        .timeline-item:last-child {
            border-bottom: none;
        }

        .timeline-item .timeline-header {
            margin-top: 0;
            color: #111;
        }

        .timeline-item .timeline-body {
            color: #777;
            font-size: 13px;
        }

        .timeline-header.no-border {
            border: none;
        }

        .card-outline {
            border-top: 3px solid;
        }
    </style>
@endpush
