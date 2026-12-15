@extends('layouts.app')

@section('title', 'BI & Reports')
@section('page_title', 'Business Intelligence & Operational Reports')
@section('page_subtitle', $period_label)

@section('header_actions')
    <a href="{{ route('reports.download', array_filter(['period' => $period, 'from' => $from, 'to' => $to])) }}" class="btn btn-primary">
        <x-icon name="download" :size="16" />
        <span>Download Report</span>
    </a>
@endsection

@section('content')
<div class="filter-bar">
    <div class="pill-tabs">
        @foreach(['today' => 'Today', 'week' => 'This Week', 'month' => 'This Month', 'all' => 'All Time'] as $key => $label)
            <a href="{{ route('reports', ['period' => $key]) }}"
               class="pill-tab {{ $period === $key ? 'active' : '' }}"
               style="display:inline-flex;align-items:center;">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <form method="GET" action="{{ route('reports') }}" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
        <label style="display:inline-flex;align-items:center;gap:6px;font-size:12.5px;font-weight:600;color:var(--ink-600);">
            <span>From</span>
            <input type="date" name="from" value="{{ $from }}" class="input" style="height:34px;width:auto;padding:0 10px;font-size:12.5px;">
        </label>
        <label style="display:inline-flex;align-items:center;gap:6px;font-size:12.5px;font-weight:600;color:var(--ink-600);">
            <span>To</span>
            <input type="date" name="to" value="{{ $to }}" class="input" style="height:34px;width:auto;padding:0 10px;font-size:12.5px;">
        </label>
        <button type="submit" class="btn btn-sm btn-dark">Apply</button>
        @if($period === 'custom')
            <a href="{{ route('reports', ['period' => 'all']) }}" class="btn btn-sm btn-secondary">Clear</a>
        @endif
    </form>
</div>

{{-- Financial & Executive KPI Strip --}}
<div class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-label">Gross Sales</div>
        <div class="kpi-value">₱{{ number_format($summary['gross_sales'], 2) }}</div>
        <div class="kpi-sub">{{ $summary['order_count'] }} orders &middot; AOV ₱{{ number_format($summary['aov'], 2) }}</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Collection Rate</div>
        <div class="kpi-value">{{ $summary['collection_rate'] }}%</div>
        <div class="kpi-sub">Cash ₱{{ number_format($summary['cash_collected'], 2) }} &middot; E-Wallet ₱{{ number_format($summary['ewallet_collected'], 2) }}</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Completion Rate</div>
        <div class="kpi-value">{{ $summary['completion_rate'] }}%</div>
        <div class="kpi-sub">{{ $summary['completed_count'] }} of {{ $summary['order_count'] }} completed</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Outstanding / Stock Value</div>
        <div class="kpi-value">₱{{ number_format($summary['outstanding'], 2) }}</div>
        <div class="kpi-sub">Inventory Value: ₱{{ number_format($summary['inventory_value'], 2) }}</div>
    </div>
</div>

{{-- Visual Graphs Row 1: Sales vs Collections Trend + Payment Method Doughnut --}}
<div class="grid-dash">
    <div class="card">
        <div class="card-header">
            <div class="card-title">Sales vs. Collections Trend</div>
        </div>
        <div class="card-body" style="height:280px;position:relative;">
            <canvas id="trendChart"></canvas>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div class="card-title">Payment Method Distribution</div>
        </div>
        <div class="card-body" style="height:280px;position:relative;display:flex;align-items:center;justify-content:center;">
            <canvas id="paymentChart"></canvas>
        </div>
    </div>
</div>

{{-- Visual Graphs Row 2: Production Pipeline Bar + Revenue by Service Bar --}}
<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <div class="card-title">Print Production Pipeline</div>
        </div>
        <div class="card-body" style="height:260px;position:relative;">
            <canvas id="pipelineChart"></canvas>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div class="card-title">Revenue by Printing Service</div>
        </div>
        <div class="card-body" style="height:260px;position:relative;">
            <canvas id="serviceChart"></canvas>
        </div>
    </div>
</div>

{{-- Financial Reconciliation & Channel Breakdown --}}
<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <div class="card-title">Collections by Payment Method</div>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr><th>Method</th><th>Transactions</th><th style="text-align:right;">Total</th></tr>
                </thead>
                <tbody>
                    @foreach($reconciliation as $row)
                        <tr>
                            <td class="td-strong">{{ $row['method'] }}</td>
                            <td class="td-muted">{{ $row['txns'] }}</td>
                            <td class="td-strong" style="text-align:right;">₱{{ number_format($row['amount'], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div class="card-title">Sales by Order Channel</div>
        </div>
        <div class="card-body" style="display:flex;flex-direction:column;gap:14px;">
            @foreach($channelBi as $ch)
                <div class="bar-row">
                    <div class="bar-meta">
                        <span><strong>{{ $ch['channel'] }}</strong> <span class="td-muted">({{ $ch['count'] }} orders)</span></span>
                        <span class="td-strong">₱{{ number_format($ch['revenue'], 2) }} · {{ $ch['pct'] }}%</span>
                    </div>
                    <div class="bar-track">
                        <div class="bar-fill" style="width: {{ $ch['pct'] }}%; background: {{ $ch['color'] }};"></div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>

{{-- =======================================================================
     OPERATIONAL REPORTS SECTION
     ======================================================================= --}}
<div style="padding-top:6px;">
    <h2 style="font-family:var(--font-display);font-size:17px;font-weight:700;color:var(--ink-900);margin-bottom:14px;">Operational Reports</h2>
    <div class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-label">Discount Card Usage</div>
            <div class="kpi-value">{{ $operational['discount_card_count'] }}</div>
            <div class="kpi-sub">Total Discounts: ₱{{ number_format($operational['total_discount_given'], 2) }}</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Voided Orders</div>
            <div class="kpi-value">{{ $operational['pipeline']['Voided'] }}</div>
            <div class="kpi-sub">Void Rate: {{ $operational['void_rate'] }}%</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Stock Movements</div>
            <div class="kpi-value">{{ array_sum($operational['movements']) }}</div>
            <div class="kpi-sub">Usage {{ $operational['movements']['Usage'] }} &middot; Restock {{ $operational['movements']['Restock'] }} &middot; Adj {{ $operational['movements']['Adjustment'] }}</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Re-Supply Orders</div>
            <div class="kpi-value">₱{{ number_format($operational['po']['TotalValue'], 2) }}</div>
            <div class="kpi-sub">{{ $operational['po']['Pending'] }} pending &middot; {{ $operational['po']['Confirmed'] }} confirmed &middot; {{ $operational['po']['Ready to Ship'] }} shipping &middot; {{ $operational['po']['Completed'] }} done</div>
        </div>
    </div>
</div>

<div class="grid-2">
    {{-- Employee Operational Activity --}}
    <div class="card">
        <div class="card-header">
            <div class="card-title">Employee Operational Activity</div>
        </div>
        @if(empty($operational['employee_activity']))
            <div class="card-body" style="text-align:center;padding:32px 16px;color:var(--ink-400);">No employee activity recorded yet.</div>
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th>Employee</th><th>Role</th><th style="text-align:right;">Actions</th><th>Latest Activity</th></tr>
                    </thead>
                    <tbody>
                        @foreach($operational['employee_activity'] as $emp)
                            <tr>
                                <td class="td-strong">{{ $emp['user'] }}</td>
                                <td><x-status-chip :status="$emp['role']" :dot="false" /></td>
                                <td class="td-id" style="text-align:right;">{{ $emp['actions'] }}</td>
                                <td class="td-muted">{{ $emp['last_action'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- Materials Needing Restock --}}
    <div class="card">
        <div class="card-header">
            <div class="card-title">Inventory Restock Report</div>
        </div>
        @if(empty($lowStock))
            <div class="card-body" style="text-align:center;padding:32px 16px;color:var(--ink-400);">All inventory materials are healthy.</div>
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th>Material</th><th>Stock</th><th>Min</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        @foreach($lowStock as $item)
                            <tr>
                                <td class="td-strong">{{ $item['name'] }}</td>
                                <td class="td-strong">{{ $item['current_stock'] }} {{ $item['unit'] }}</td>
                                <td class="td-muted">{{ $item['min_stock'] }}</td>
                                <td><x-status-chip :status="$item['status']" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

{{-- Order Operations Log --}}
<div class="card">
    <div class="card-header">
        <div class="card-title">Order Operations Log</div>
        <span class="td-muted">{{ count($operational['orders_log']) }} shown</span>
    </div>
    @if(empty($operational['orders_log']))
        <div class="card-body" style="text-align:center;padding:36px 20px;color:var(--ink-400);">No orders in this date range.</div>
    @else
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Date</th>
                        <th>Customer</th>
                        <th>Channel</th>
                        <th>Service</th>
                        <th>Job Status</th>
                        <th>Payment</th>
                        <th style="text-align:right;">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($operational['orders_log'] as $o)
                        <tr>
                            <td class="td-id">{{ $o['id'] }}</td>
                            <td class="td-muted">{{ $o['created_date'] ?? '—' }}</td>
                            <td class="td-strong">{{ $o['customer_name'] }}</td>
                            <td><x-status-chip :status="$o['channel']" :dot="false" /></td>
                            <td>{{ $o['service_name'] }}</td>
                            <td><x-status-chip :status="$o['job_status']" /></td>
                            <td><x-status-chip :status="$o['payment_status']" /></td>
                            <td class="td-strong" style="text-align:right;">₱{{ number_format($o['total_amount'], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
    const chartData = @json($charts);

    if (typeof Chart !== 'undefined') {
        Chart.defaults.font.family = "'Inter', sans-serif";
        Chart.defaults.color = '#6E6E76';

        // 1. Sales vs Collections Trend
        const trendLabels = chartData.trend_labels.length ? chartData.trend_labels : ['No Data'];
        const trendSales = chartData.trend_sales.length ? chartData.trend_sales : [0];
        const trendCollected = chartData.trend_collected.length ? chartData.trend_collected : [0];

        new Chart(document.getElementById('trendChart'), {
            type: 'line',
            data: {
                labels: trendLabels,
                datasets: [
                    {
                        label: 'Billed Sales (₱)',
                        data: trendSales,
                        borderColor: '#F7861B',
                        backgroundColor: 'rgba(247, 134, 27, 0.14)',
                        fill: true,
                        tension: 0.35,
                        borderWidth: 2.5,
                        pointRadius: 4,
                    },
                    {
                        label: 'Collected (₱)',
                        data: trendCollected,
                        borderColor: '#111113',
                        backgroundColor: 'rgba(17, 17, 19, 0.06)',
                        fill: false,
                        tension: 0.35,
                        borderWidth: 2.2,
                        pointRadius: 4,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'top', align: 'end' } },
                scales: {
                    y: { beginAtZero: true, grid: { color: '#EEEEF0' } },
                    x: { grid: { display: false } }
                }
            }
        });

        // 2. Payment Method Doughnut
        const hasPay = chartData.payment_values.some(v => v > 0);
        new Chart(document.getElementById('paymentChart'), {
            type: 'doughnut',
            data: {
                labels: hasPay ? chartData.payment_labels : ['No Payments'],
                datasets: [{
                    data: hasPay ? chartData.payment_values : [1],
                    backgroundColor: hasPay ? ['#111113', '#2563EB', '#16A34A', '#F7861B', '#0891B2'] : ['#EEEEF0'],
                    borderWidth: 2,
                    borderColor: '#FFFFFF'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '64%',
                plugins: {
                    legend: { position: 'bottom' }
                }
            }
        });

        // 3. Production Pipeline Bar
        new Chart(document.getElementById('pipelineChart'), {
            type: 'bar',
            data: {
                labels: chartData.pipeline_labels,
                datasets: [{
                    label: 'Orders',
                    data: chartData.pipeline_values,
                    backgroundColor: ['#94949C', '#2563EB', '#FDB813', '#16A34A', '#DC2626'],
                    borderRadius: 6,
                    maxBarThickness: 42
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#EEEEF0' } },
                    x: { grid: { display: false } }
                }
            }
        });

        // 4. Revenue by Printing Service (Horizontal Bar)
        const hasSvc = chartData.service_labels.length > 0;
        new Chart(document.getElementById('serviceChart'), {
            type: 'bar',
            data: {
                labels: hasSvc ? chartData.service_labels : ['No Sales Yet'],
                datasets: [{
                    label: 'Revenue (₱)',
                    data: hasSvc ? chartData.service_values : [0],
                    backgroundColor: '#F7861B',
                    borderRadius: 6,
                    maxBarThickness: 28
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { beginAtZero: true, grid: { color: '#EEEEF0' } },
                    y: { grid: { display: false } }
                }
            }
        });
    }
</script>
@endpush
