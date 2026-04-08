@extends('adminlte::page')

@section('title', 'Price Quote Reports')
@section('page_title', 'Price Quote Reports')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('quotes.index') }}">Price Quotes</a></li>
    <li class="breadcrumb-item active">Reports</li>
@endsection

@section('content')
    <div class="container-fluid">
        <!-- Key Metrics -->
        <div class="row mb-3">
            <div class="col-md-3">
                <div class="info-box">
                    <span class="info-box-icon bg-info">
                        <i class="fas fa-file-invoice-dollar"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Total Quotes Collected</span>
                        <span class="info-box-number">{{ $stats['total_quotes'] }}</span>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="info-box">
                    <span class="info-box-icon bg-success">
                        <i class="fas fa-dollar-sign"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Price Shared Quotes</span>
                        <span class="info-box-number">{{ $stats['price_shared'] }}</span>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="info-box">
                    <span class="info-box-icon bg-primary">
                        <i class="fas fa-money-bill-wave"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Average Price</span>
                        <span class="info-box-number">${{ number_format($stats['average_price'], 2) }}</span>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="info-box">
                    <span class="info-box-icon bg-warning">
                        <i class="fas fa-chart-pie"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Price Shared %</span>
                        <span class="info-box-number">
                            {{ $stats['total_quotes'] > 0 ? round(($stats['price_shared'] / $stats['total_quotes']) * 100) : 0 }}%
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Charts Row 1 -->
        <div class="row mb-3">
            <!-- Intent Distribution -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Quotes by Intent</h3>
                    </div>
                    <div class="card-body">
                        <canvas id="intentChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Confidence Distribution -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Confidence Distribution</h3>
                    </div>
                    <div class="card-body">
                        <canvas id="confidenceChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Charts Row 2 -->
        <div class="row mb-3">
            <!-- Price Range Distribution -->
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Price Range Distribution</h3>
                    </div>
                    <div class="card-body">
                        <canvas id="priceRangeChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Summary Tables -->
        <div class="row mb-3">
            <!-- Intent Summary -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Intent Summary</h3>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-hover">
                            <thead>
                            <tr>
                                <th>Intent Type</th>
                                <th class="text-center">Count</th>
                                <th class="text-center">Percentage</th>
                            </tr>
                            </thead>
                            <tbody>
                            @php
                                $intentTypes = [
                                    'price_shared' => 'Price Shared',
                                    'asks_for_offer' => 'Asks For Offer',
                                    'negotiate' => 'Negotiate',
                                    'accepted' => 'Accepted',
                                    'rejected' => 'Rejected',
                                ];
                            @endphp
                            @foreach($intentTypes as $key => $label)
                                @php
                                    $count = $stats['by_intent'][$key] ?? 0;
                                    $percentage = $stats['total_quotes'] > 0 ? round(($count / $stats['total_quotes']) * 100, 2) : 0;
                                @endphp
                                <tr>
                                    <td>
                                        <span class="badge badge-light">{{ $label }}</span>
                                    </td>
                                    <td class="text-center">
                                        <strong>{{ $count }}</strong>
                                    </td>
                                    <td class="text-center">
                                        {{ $percentage }}%
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Confidence Summary -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Confidence Summary</h3>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-hover">
                            <thead>
                            <tr>
                                <th>Confidence Level</th>
                                <th class="text-center">Count</th>
                                <th class="text-center">Percentage</th>
                            </tr>
                            </thead>
                            <tbody>
                            @php
                                $confidenceLevels = ['high' => 'High', 'medium' => 'Medium', 'low' => 'Low'];
                            @endphp
                            @foreach($confidenceLevels as $key => $label)
                                @php
                                    $count = $stats['by_confidence'][$key] ?? 0;
                                    $percentage = $stats['total_quotes'] > 0 ? round(($count / $stats['total_quotes']) * 100, 2) : 0;
                                @endphp
                                <tr>
                                    <td>
                                            <span class="badge badge-{{ $key == 'high' ? 'success' : ($key == 'medium' ? 'warning' : 'danger') }}">
                                                {{ $label }}
                                            </span>
                                    </td>
                                    <td class="text-center">
                                        <strong>{{ $count }}</strong>
                                    </td>
                                    <td class="text-center">
                                        {{ $percentage }}%
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Price Range Table -->
        <div class="row mb-3">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Price Range Breakdown</h3>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-hover">
                            <thead>
                            <tr>
                                <th>Price Range</th>
                                <th class="text-center">Count</th>
                                <th class="text-center">Percentage</th>
                                <th class="text-right">Progress</th>
                            </tr>
                            </thead>
                            <tbody>
                            @php
                                $ranges = [
                                    '$0 - $50' => $stats['price_range']['0-50'] ?? 0,
                                    '$51 - $100' => $stats['price_range']['51-100'] ?? 0,
                                    '$101 - $200' => $stats['price_range']['101-200'] ?? 0,
                                    '$201 - $500' => $stats['price_range']['201-500'] ?? 0,
                                    '$501+' => $stats['price_range']['501+'] ?? 0,
                                ];
                                $totalWithPrice = array_sum($ranges);
                            @endphp
                            @foreach($ranges as $range => $count)
                                @php
                                    $percentage = $totalWithPrice > 0 ? round(($count / $totalWithPrice) * 100, 2) : 0;
                                @endphp
                                <tr>
                                    <td>
                                        <strong>{{ $range }}</strong>
                                    </td>
                                    <td class="text-center">
                                        {{ $count }}
                                    </td>
                                    <td class="text-center">
                                        {{ $percentage }}%
                                    </td>
                                    <td class="text-right">
                                        <div class="progress" style="margin-bottom: 0;">
                                            <div class="progress-bar bg-{{ $percentage > 40 ? 'danger' : ($percentage > 25 ? 'warning' : 'info') }}"
                                                 style="width: {{ $percentage }}%">
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Insights -->
        <div class="row">
            <div class="col-md-12">
                <div class="card card-primary">
                    <div class="card-header">
                        <h3 class="card-title">Key Insights</h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h5 class="font-weight-bold mb-2">
                                    <i class="fas fa-lightbulb text-warning"></i> Data Summary
                                </h5>
                                <ul class="list-unstyled">
                                    <li class="mb-2">
                                        <strong>Total Quotes:</strong> {{ $stats['total_quotes'] }} across all campaigns
                                    </li>
                                    <li class="mb-2">
                                        <strong>Price Information:</strong> {{ $stats['price_shared'] }} quotes ({{ round(($stats['price_shared'] / $stats['total_quotes']) * 100) }}%) have pricing shared
                                    </li>
                                    <li class="mb-2">
                                        <strong>Average Price:</strong> ${{ number_format($stats['average_price'], 2) }} (high confidence quotes only)
                                    </li>
                                    <li class="mb-2">
                                        <strong>Most Common Intent:</strong>
                                        @php
                                            $maxIntent = array_keys($stats['by_intent'], max($stats['by_intent']))[0] ?? 'Unknown';
                                        @endphp
                                        {{ ucfirst(str_replace('_', ' ', $maxIntent)) }}
                                    </li>
                                </ul>
                            </div>

                            <div class="col-md-6">
                                <h5 class="font-weight-bold mb-2">
                                    <i class="fas fa-chart-line text-success"></i> Recommendations
                                </h5>
                                <ul class="list-unstyled">
                                    <li class="mb-2">
                                        📊 Focus on high-confidence quotes for accurate pricing data
                                    </li>
                                    <li class="mb-2">
                                        💰 Most bloggers are in the ${{ array_key_first($ranges) }} range - adjust your offers accordingly
                                    </li>
                                    <li class="mb-2">
                                        ✅ Verify unverified quotes to ensure data accuracy
                                    </li>
                                    <li class="mb-2">
                                        📈 Track price trends over time to identify market shifts
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
    <script>
        $(document).ready(function() {
            // Intent Chart
            @php
                $intentData = $stats['by_intent'] ?? [];
                $intentLabels = array_map(fn($k) => ucfirst(str_replace('_', ' ', $k)), array_keys($intentData));
                $intentValues = array_values($intentData);
            @endphp
            const intentCtx = document.getElementById('intentChart').getContext('2d');
            new Chart(intentCtx, {
                type: 'doughnut',
                data: {
                    labels: @json($intentLabels),
                    datasets: [{
                        data: @json($intentValues),
                        backgroundColor: [
                            '#28a745',
                            '#ffc107',
                            '#fd7e14',
                            '#17a2b8',
                            '#dc3545'
                        ],
                        borderColor: '#fff',
                        borderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });

            // Confidence Chart
            @php
                $confidenceData = $stats['by_confidence'] ?? [];
                $confidenceLabels = array_map(fn($k) => ucfirst($k), array_keys($confidenceData));
                $confidenceValues = array_values($confidenceData);
            @endphp
            const confidenceCtx = document.getElementById('confidenceChart').getContext('2d');
            new Chart(confidenceCtx, {
                type: 'pie',
                data: {
                    labels: @json($confidenceLabels),
                    datasets: [{
                        data: @json($confidenceValues),
                        backgroundColor: [
                            '#28a745',
                            '#ffc107',
                            '#dc3545'
                        ],
                        borderColor: '#fff',
                        borderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });

            // Price Range Chart
            @php
                $priceRangeLabels = array_keys($stats['price_range']);
                $priceRangeValues = array_values($stats['price_range']);
            @endphp
            const priceRangeCtx = document.getElementById('priceRangeChart').getContext('2d');
            new Chart(priceRangeCtx, {
                type: 'bar',
                data: {
                    labels: @json($priceRangeLabels),
                    datasets: [{
                        label: 'Number of Quotes',
                        data: @json($priceRangeValues),
                        backgroundColor: [
                            '#17a2b8',
                            '#28a745',
                            '#ffc107',
                            '#fd7e14',
                            '#dc3545'
                        ],
                        borderColor: '#333',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: {
                            display: true,
                            position: 'top'
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Count'
                            }
                        }
                    }
                }
            });
        });
    </script>
@endpush

@push('styles')
    <style>
        .info-box {
            margin-bottom: 15px;
        }
        .progress {
            height: 20px;
        }
        .table th {
            background-color: #f8f9fa;
            border-top: 2px solid #dee2e6;
        }
    </style>
@endpush
