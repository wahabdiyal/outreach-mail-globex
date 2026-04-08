@extends('adminlte::page')

@section('title', 'Add New Blogger')
@section('page_title', 'Add New Blogger')

@section('content_header')
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">Bloggers</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('bloggers.index') }}">Bloggers</a></li>
                        <li class="breadcrumb-item active">Add New</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-12">
                <div class="card card-primary">
                    <div class="card-header">
                        <h3 class="card-title">Blogger Information</h3>
                    </div>
                    <form action="{{ route('bloggers.store') }}" method="POST">
                        @csrf
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="name">Name *</label>
                                        <input type="text" class="form-control" id="name" name="name"
                                               placeholder="Enter blogger name" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="email">Email *</label>
                                        <input type="email" class="form-control" id="email" name="email"
                                               placeholder="Enter blogger email" required>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="website">Website *</label>
                                        <input type="url" class="form-control" id="website" name="website"
                                               placeholder="https://example.com" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="niche">Niche *</label>
                                        <select class="form-control select2" id="niche" name="niche" required>
                                            <option value="">Select Niche</option>
                                            @foreach($niches as $niche)
                                                <option value="{{ $niche }}">{{ $niche }}</option>
                                            @endforeach
                                            <option value="other">Other</option>
                                        </select>
                                        <input type="text" class="form-control mt-2" id="other_niche"
                                               name="other_niche" placeholder="Specify other niche" style="display: none;">
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="domain_rating">Domain Rating (DR)</label>
                                        <input type="number" class="form-control" id="domain_rating" name="domain_rating"
                                               placeholder="0-100" min="0" max="100">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="monthly_traffic">Monthly Traffic</label>
                                        <input type="number" class="form-control" id="monthly_traffic" name="monthly_traffic"
                                               placeholder="Estimated monthly visitors" min="0">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="country">Country</label>
                                        <select class="form-control select2" id="country" name="country">
                                            <option value="">Select Country</option>
                                            @foreach($countries as $code => $country)
                                                <option value="{{ $code }}">{{ $country }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="card card-secondary">
                                <div class="card-header">
                                    <h3 class="card-title">Pricing Information</h3>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="guest_posting_price">Guest Posting Price</label>
                                                <div class="input-group">
                                                    <div class="input-group-prepend">
                                                        <span class="input-group-text">$</span>
                                                    </div>
                                                    <input type="number" step="0.01" class="form-control"
                                                           id="guest_posting_price" name="guest_posting_price"
                                                           placeholder="0.00">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="link_insertion_price">Link Insertion Price</label>
                                                <div class="input-group">
                                                    <div class="input-group-prepend">
                                                        <span class="input-group-text">$</span>
                                                    </div>
                                                    <input type="number" step="0.01" class="form-control"
                                                           id="link_insertion_price" name="link_insertion_price"
                                                           placeholder="0.00">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="press_release_price">Press Release Price</label>
                                                <div class="input-group">
                                                    <div class="input-group-prepend">
                                                        <span class="input-group-text">$</span>
                                                    </div>
                                                    <input type="number" step="0.01" class="form-control"
                                                           id="press_release_price" name="press_release_price"
                                                           placeholder="0.00">
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="currency">Currency</label>
                                                <select class="form-control" id="currency" name="currency">
                                                    <option value="USD" selected>USD ($)</option>
                                                    <option value="EUR">EUR (€)</option>
                                                    <option value="GBP">GBP (£)</option>
                                                    <option value="INR">INR (₹)</option>
                                                    <option value="AUD">AUD (A$)</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="notes">Notes</label>
                                <textarea class="form-control" id="notes" name="notes" rows="3"
                                          placeholder="Additional notes about this blogger"></textarea>
                            </div>
                        </div>

                        <div class="card-footer">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save Blogger
                            </button>
                            <a href="{{ route('bloggers.index') }}" class="btn btn-default">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            // Show other niche input when "other" is selected
            $('#niche').change(function() {
                if ($(this).val() === 'other') {
                    $('#other_niche').show();
                } else {
                    $('#other_niche').hide();
                }
            });

            // Auto-fill other niche
            $('#other_niche').change(function() {
                $('#niche').val('other');
            });
        });
    </script>
@endpush