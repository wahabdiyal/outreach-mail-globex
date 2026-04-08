@extends('adminlte::page')

@section('title', 'Edit Blogger')
@section('page_title', 'Edit Blogger')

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
                        <li class="breadcrumb-item active">Edit</li>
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

                    <form action="{{ route('bloggers.update', $blogger) }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="name">Name *</label>
                                        <input type="text" class="form-control" id="name" name="name"
                                               value="{{ old('name', $blogger->name) }}" required>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="email">Email *</label>
                                        <input type="email" class="form-control" id="email" name="email"
                                               value="{{ old('email', $blogger->email) }}" required>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="website">Website *</label>
                                        <input type="url" class="form-control" id="website" name="website"
                                               value="{{ old('website', $blogger->website) }}" required>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="niche">Niche *</label>
                                        <select class="form-control select2" id="niche" name="niche" required>
                                            <option value="">Select Niche</option>
                                            @foreach($niches as $niche)
                                                <option value="{{ $niche }}" {{ old('niche', $blogger->niche) === $niche ? 'selected' : '' }}>
                                                    {{ $niche }}
                                                </option>
                                            @endforeach
                                            <option value="other" {{ old('niche', $blogger->niche) === 'other' ? 'selected' : '' }}>Other</option>
                                        </select>
                                        <input type="text" class="form-control mt-2" id="other_niche"
                                               name="other_niche" placeholder="Specify other niche"
                                               value="{{ old('other_niche', $blogger->niche === 'other' ? $blogger->other_niche : '') }}"
                                               style="{{ old('niche', $blogger->niche) === 'other' ? '' : 'display:none;' }}">
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="domain_rating">Domain Rating (DR)</label>
                                        <input type="number" class="form-control" id="domain_rating" name="domain_rating"
                                               value="{{ old('domain_rating', $blogger->domain_rating) }}" min="0" max="100">
                                    </div>
                                </div>

                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="monthly_traffic">Monthly Traffic</label>
                                        <input type="number" class="form-control" id="monthly_traffic" name="monthly_traffic"
                                               value="{{ old('monthly_traffic', $blogger->monthly_traffic) }}" min="0">
                                    </div>
                                </div>

                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="country">Country</label>
                                        <select class="form-control select2" id="country" name="country">
                                            <option value="">Select Country</option>
                                            @foreach($countries as $code => $country)
                                                <option value="{{ $code }}" {{ old('country', $blogger->country) === $code ? 'selected' : '' }}>
                                                    {{ $country }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>

                            {{-- Pricing --}}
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
                                                           value="{{ old('guest_posting_price', $blogger->guest_posting_price) }}">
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
                                                           value="{{ old('link_insertion_price', $blogger->link_insertion_price) }}">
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
                                                           value="{{ old('press_release_price', $blogger->press_release_price) }}">
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="currency">Currency</label>
                                                <select class="form-control" id="currency" name="currency">
                                                    <option value="USD" {{ old('currency', $blogger->currency) === 'USD' ? 'selected' : '' }}>USD ($)</option>
                                                    <option value="EUR" {{ old('currency', $blogger->currency) === 'EUR' ? 'selected' : '' }}>EUR (€)</option>
                                                    <option value="GBP" {{ old('currency', $blogger->currency) === 'GBP' ? 'selected' : '' }}>GBP (£)</option>
                                                    <option value="INR" {{ old('currency', $blogger->currency) === 'INR' ? 'selected' : '' }}>INR (₹)</option>
                                                    <option value="AUD" {{ old('currency', $blogger->currency) === 'AUD' ? 'selected' : '' }}>AUD (A$)</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Notes --}}
                            <div class="form-group">
                                <label for="notes">Notes</label>
                                <textarea class="form-control" id="notes" name="notes" rows="3">{{ old('notes', $blogger->notes) }}</textarea>
                            </div>

                            {{-- Status --}}
                            <div class="form-group">
                                <label for="status">Status</label>
                                <select class="form-control" id="status" name="status" required>
                                    @foreach(['active','pending','blacklisted','unresponsive'] as $status)
                                        <option value="{{ $status }}" {{ old('status', $blogger->status) === $status ? 'selected' : '' }}>
                                            {{ ucfirst($status) }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                        </div>

                        <div class="card-footer">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Update Blogger
                            </button>
                            <a href="{{ route('bloggers.show', $blogger) }}" class="btn btn-default">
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
