@extends('layouts.app')

@section('title', 'Dashboard')
@section('page_title', $user->hasRole('owner') ? 'Admin / Owner Dashboard' : ($user->hasRole('cashier') ? 'Cashier / Manager Dashboard' : 'Dashboard'))
@section('page_subtitle', date('l, F j, Y'))

@section('header_actions')
    @if($user->hasRole('owner'))
        <a href="{{ route('reports') }}" class="btn btn-primary">
            <x-icon name="reports" :size="16" />
            <span>BI Reports</span>
        </a>
    @elseif($user->hasRole('cashier'))
        <a href="{{ route('pos') }}" class="btn btn-primary">
            <x-icon name="plus" :size="16" />
            <span>New Print Order</span>
        </a>
    @elseif($user->hasRole('staff'))
        <a href="{{ route('production') }}" class="btn btn-primary">
            <x-icon name="kanban" :size="16" />
            <span>Production Board</span>
        </a>
    @elseif($user->hasRole('inventory'))
        <a href="{{ route('inventory') }}" class="btn btn-primary">
            <x-icon name="plus" :size="16" />
            <span>Manage Stock</span>
        </a>
    @endif
@endsection

@section('content')
@php $role = $user->role; @endphp

@if($user->hasRole('owner', 'inventory') && count($lowStockItems) > 0)
    <div class="alert-strip alert-warning">
        <div class="alert-strip-left">
            <span class="alert-icon"><x-icon name="alert" :size="17" /></span>
            <span>
                <strong>Low Stock:</strong>
                {{ implode(', ', array_map(fn ($i) => $i['name'] . ' (' . $i['current_stock'] . ' ' . $i['unit'] . ')', array_slice($lowStockItems, 0, 4))) }}
            </span>
        </div>
        <a href="{{ route('inventory') }}" class="btn btn-sm btn-secondary">View Stock</a>
    </div>
@endif

{{-- =======================================================================
     OWNER: EXECUTIVE KPIs, BUSINESS INTELLIGENCE (BI), APPROVALS & LOGS
     ======================================================================= --}}
@if($role === 'owner')
    {{-- 5 Executive KPI Cards (All Clickable, Balanced 5-Column Row) --}}
    <div class="kpi-grid-5">
        <a href="{{ route('reports') }}" class="kpi-card kpi-card-clickable">
            <div class="kpi-top">
                <div class="kpi-icon-box"><x-icon name="cash" :size="17" /></div>
                <span class="chip chip-success">{{ $stats['collection_rate'] }}% collected</span>
            </div>
            <div>
                <div class="kpi-label">Gross Revenue</div>
                <div class="kpi-value">₱{{ number_format($stats['gross_revenue'], 2) }}</div>
                <div class="kpi-sub">Collected: ₱{{ number_format($stats['total_collected'], 2) }}</div>
            </div>
        </a>
        <a href="{{ route('reports') }}" class="kpi-card kpi-card-clickable">
            <div class="kpi-top">
                <div class="kpi-icon-box kpi-icon-blue"><x-icon name="reports" :size="17" /></div>
                <span class="chip chip-info">{{ $stats['total_orders'] }} orders</span>
            </div>
            <div>
                <div class="kpi-label">Average Order Value</div>
                <div class="kpi-value">₱{{ number_format($stats['aov'], 2) }}</div>
                <div class="kpi-sub">{{ $stats['total_customers'] }} customers</div>
            </div>
        </a>
        <a href="{{ route('reports') }}" class="kpi-card kpi-card-clickable">
            <div class="kpi-top">
                <div class="kpi-icon-box kpi-icon-gold"><x-icon name="printer" :size="17" /></div>
                <span class="chip chip-gold">{{ $stats['ready_pickup'] }} ready</span>
            </div>
            <div>
                <div class="kpi-label">Order Completion Rate</div>
                <div class="kpi-value">{{ $stats['completion_rate'] }}%</div>
                <div class="kpi-sub">{{ $stats['completed_jobs'] }} completed &middot; {{ $stats['active_jobs'] }} active</div>
            </div>
        </a>
        <a href="{{ route('inventory') }}" class="kpi-card kpi-card-clickable">
            <div class="kpi-top">
                <div class="kpi-icon-box {{ $stats['low_stock'] > 0 ? 'kpi-icon-red' : 'kpi-icon-green' }}"><x-icon name="inventory" :size="17" /></div>
                <span class="chip {{ $stats['low_stock'] > 0 ? 'chip-danger' : 'chip-success' }}">{{ $stats['low_stock'] }} low</span>
            </div>
            <div>
                <div class="kpi-label">Inventory Health</div>
                <div class="kpi-value">{{ $stats['inventory_health'] }}%</div>
                <div class="kpi-sub">Value: ₱{{ number_format($stats['inventory_value'], 2) }}</div>
            </div>
        </a>
        <div class="kpi-card kpi-card-clickable kpi-danger" role="button" tabindex="0" onclick="openModal('voidedOrdersModal')" onkeydown="if(event.key==='Enter'||event.key===' ')openModal('voidedOrdersModal')">
            <div class="kpi-top">
                <div class="kpi-icon-box kpi-icon-red"><x-icon name="trash" :size="17" /></div>
                <span class="chip {{ $stats['voided_jobs'] > 0 ? 'chip-danger' : 'chip-neutral' }}">{{ $stats['void_rate'] }}% void rate</span>
            </div>
            <div>
                <div class="kpi-label">Voided Orders (BI)</div>
                <div class="kpi-value">{{ $stats['voided_jobs'] }}</div>
                <div class="kpi-sub">Value: ₱{{ number_format($stats['voided_value'], 2) }} &middot; <span style="color:var(--holy-orange);font-weight:600;">View &rarr;</span></div>
            </div>
        </div>
    </div>

    {{-- Pending Approvals (Owner Action Queue) --}}
    @if($approvals['total'] > 0)
        <div class="card">
            <div class="card-header">
                <div class="card-title">Pending Approvals</div>
                <span class="chip chip-gold">{{ $approvals['total'] }} pending</span>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th>Type</th><th>Reference</th><th>Details</th><th style="text-align:right;">Decision</th></tr>
                    </thead>
                    <tbody>
                        @foreach($approvals['pos'] as $po)
                            <tr>
                                <td><x-status-chip status="Pending" :dot="false" /></td>
                                <td class="td-id">{{ $po['id'] }}</td>
                                <td><strong>{{ $po['supplier_name'] }}</strong> — {{ $po['items_summary'] }} (₱{{ number_format($po['total_cost'], 2) }})</td>
                                <td style="text-align:right;white-space:nowrap;">
                                    <form method="POST" action="{{ route('po.status', $po['id']) }}" style="display:inline;">@csrf<input type="hidden" name="status" value="Confirmed"><button class="btn btn-sm btn-primary">Confirm</button></form>
                                    <form method="POST" action="{{ route('po.status', $po['id']) }}" style="display:inline;">@csrf<input type="hidden" name="status" value="Declined"><button class="btn btn-sm btn-secondary">Decline</button></form>
                                </td>
                            </tr>
                        @endforeach
                        @foreach($approvals['discounts'] as $o)
                            <tr>
                                <td><x-status-chip status="Partially Paid" :dot="false" /></td>
                                <td class="td-id">{{ $o['id'] }}</td>
                                <td><strong>Discount</strong> — {{ $o['customer_name'] }} (−₱{{ number_format($o['requested_discount'], 2) }})</td>
                                <td style="text-align:right;white-space:nowrap;">
                                    <form method="POST" action="{{ route('orders.discount.decide', $o['id']) }}" style="display:inline;">@csrf<input type="hidden" name="decision" value="approve"><button class="btn btn-sm btn-primary">Approve</button></form>
                                    <form method="POST" action="{{ route('orders.discount.decide', $o['id']) }}" style="display:inline;">@csrf<input type="hidden" name="decision" value="decline"><button class="btn btn-sm btn-secondary">Decline</button></form>
                                </td>
                            </tr>
                        @endforeach
                        @foreach($approvals['voids'] as $o)
                            <tr>
                                <td><x-status-chip status="Voided" :dot="false" /></td>
                                <td class="td-id">{{ $o['id'] }}</td>
                                <td><strong>Void Request</strong> — {{ $o['customer_name'] }} (₱{{ number_format($o['total_amount'], 2) }})</td>
                                <td style="text-align:right;white-space:nowrap;">
                                    <form method="POST" action="{{ route('orders.void.decide', $o['id']) }}" style="display:inline;">@csrf<input type="hidden" name="decision" value="approve"><button class="btn btn-sm btn-destructive">Approve Void</button></form>
                                    <form method="POST" action="{{ route('orders.void.decide', $o['id']) }}" style="display:inline;">@csrf<input type="hidden" name="decision" value="decline"><button class="btn btn-sm btn-secondary">Decline</button></form>
                                </td>
                            </tr>
                        @endforeach
                        @foreach($approvals['adjustments'] as $adj)
                            <tr>
                                <td><x-status-chip status="Adjustment" :dot="false" /></td>
                                <td class="td-id">{{ $adj['id'] }}</td>
                                <td><strong>{{ $adj['material_name'] }}</strong> ({{ $adj['delta'] > 0 ? '+' : '' }}{{ $adj['delta'] }} {{ $adj['unit'] }}) — {{ $adj['reason'] }}</td>
                                <td style="text-align:right;white-space:nowrap;">
                                    <form method="POST" action="{{ route('inventory.adjustments.decide', $adj['id']) }}" style="display:inline;">@csrf<input type="hidden" name="decision" value="approve"><button class="btn btn-sm btn-primary">Approve</button></form>
                                    <form method="POST" action="{{ route('inventory.adjustments.decide', $adj['id']) }}" style="display:inline;">@csrf<input type="hidden" name="decision" value="decline"><button class="btn btn-sm btn-secondary">Decline</button></form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- BI Row 1: Channel Performance + Payment Mix (All Bars Clickable) --}}
    <div class="grid-2">
        <div class="card">
            <div class="card-header">
                <div class="card-title">Sales by Order Channel (BI)</div>
                <span class="td-muted">Click a bar to inspect</span>
            </div>
            <div class="card-body" style="display:flex;flex-direction:column;gap:6px;">
                @foreach($channelBi as $ch)
                    <div class="bar-row bar-row-clickable" role="button" tabindex="0" onclick="openBiDrilldown('channel', {{ json_encode($ch['channel']) }})">
                        <div class="bar-meta">
                            <span><strong>{{ $ch['channel'] }}</strong> <span class="td-muted">({{ $ch['count'] }})</span></span>
                            <span class="td-strong">₱{{ number_format($ch['revenue'], 2) }} · {{ $ch['pct'] }}%</span>
                        </div>
                        <div class="bar-track">
                            <div class="bar-fill" style="width: {{ $ch['pct'] }}%; background: {{ $ch['color'] }};"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <div class="card-title">Payment Method Mix (BI)</div>
                <span class="td-muted">Click a bar to inspect</span>
            </div>
            <div class="card-body" style="display:flex;flex-direction:column;gap:6px;">
                @foreach($collections as $c)
                    <div class="bar-row bar-row-clickable" role="button" tabindex="0" onclick="openBiDrilldown('payment', {{ json_encode($c['method']) }})">
                        <div class="bar-meta">
                            <span><strong>{{ $c['method'] }}</strong> <span class="td-muted">({{ $c['count'] }})</span></span>
                            <span class="td-strong">₱{{ number_format($c['amount'], 2) }} · {{ $c['pct'] }}%</span>
                        </div>
                        <div class="bar-track">
                            <div class="bar-fill" style="width: {{ $c['pct'] }}%; background: {{ $c['color'] }};"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- BI Row 2: Top Services + Production Pipeline --}}
    <div class="grid-2">
        <div class="card">
            <div class="card-header">
                <div class="card-title">Top Printing Services (BI)</div>
                <span class="td-muted">Click a service</span>
            </div>
            <div class="card-body" style="display:flex;flex-direction:column;gap:6px;">
                @forelse($topServices as $svc)
                    <div class="bar-row bar-row-clickable" role="button" tabindex="0" onclick="openBiDrilldown('service', {{ json_encode($svc['name']) }})">
                        <div class="bar-meta">
                            <span><strong>{{ $svc['name'] }}</strong> <span class="td-muted">({{ $svc['count'] }} orders)</span></span>
                            <span class="td-strong">₱{{ number_format($svc['revenue'], 2) }}</span>
                        </div>
                        <div class="bar-track">
                            <div class="bar-fill" style="width: {{ $svc['pct'] }}%; background: var(--holy-orange);"></div>
                        </div>
                    </div>
                @empty
                    <div style="text-align:center;padding:24px 8px;color:var(--ink-400);">No sales recorded yet.</div>
                @endforelse
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <div class="card-title">Production Pipeline</div>
            </div>
            <div class="card-body" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(120px,1fr));gap:12px;">
                <div style="padding:14px;border-radius:10px;background:var(--ink-50);border:1px solid var(--ink-100);">
                    <x-status-chip status="Pending" />
                    <div class="kpi-value" style="margin-top:10px;">{{ $stats['pending_jobs'] }}</div>
                </div>
                <div style="padding:14px;border-radius:10px;background:var(--ink-50);border:1px solid var(--ink-100);">
                    <x-status-chip status="In Production" />
                    <div class="kpi-value" style="margin-top:10px;">{{ $stats['in_prod_jobs'] }}</div>
                </div>
                <div style="padding:14px;border-radius:10px;background:var(--ink-50);border:1px solid var(--ink-100);">
                    <x-status-chip status="Ready for Pickup" />
                    <div class="kpi-value" style="margin-top:10px;">{{ $stats['ready_pickup'] }}</div>
                </div>
                <div style="padding:14px;border-radius:10px;background:var(--ink-50);border:1px solid var(--ink-100);">
                    <x-status-chip status="Completed" />
                    <div class="kpi-value" style="margin-top:10px;">{{ $stats['completed_jobs'] }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Live Activity & Audit Logs --}}
    <div class="card">
        <div class="card-header">
            <div class="card-title">Recent System Activity</div>
            <a href="{{ route('settings') }}" style="font-size:12.5px;font-weight:600;color:var(--holy-orange);">All Logs &rarr;</a>
        </div>
        @if(empty($auditLogs))
            <div class="card-body" style="text-align:center;padding:36px 20px;color:var(--ink-400);">No activity logged yet.</div>
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th>Time</th><th>Employee</th><th>Role</th><th>Action</th><th>Record</th></tr>
                    </thead>
                    <tbody>
                        @foreach($auditLogs as $log)
                            <tr>
                                <td class="td-muted">{{ $log['time'] }}</td>
                                <td class="td-strong">{{ $log['user'] }}</td>
                                <td><x-status-chip :status="$log['role']" :dot="false" /></td>
                                <td class="td-strong">{{ $log['action'] }}</td>
                                <td class="td-muted">{{ $log['target'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

{{-- =======================================================================
     CASHIER DASHBOARD
     ======================================================================= --}}
@elseif($role === 'cashier')
    <div class="kpi-grid">
        <a href="{{ route('cash-balancing') }}" class="kpi-card kpi-card-clickable">
            <div class="kpi-top">
                <div class="kpi-icon-box"><x-icon name="cash" :size="17" /></div>
                <span class="chip chip-success">Today</span>
            </div>
            <div>
                <div class="kpi-label">Today's Collections</div>
                <div class="kpi-value">₱{{ number_format($stats['today_sales'], 2) }}</div>
            </div>
        </a>
        <a href="{{ route('orders', ['status' => 'In Production']) }}" class="kpi-card kpi-card-clickable">
            <div class="kpi-top">
                <div class="kpi-icon-box kpi-icon-blue"><x-icon name="orders" :size="17" /></div>
                <span class="chip chip-info">{{ $stats['in_prod_jobs'] }} printing</span>
            </div>
            <div>
                <div class="kpi-label">Active Orders</div>
                <div class="kpi-value">{{ $stats['active_jobs'] }}</div>
            </div>
        </a>
        <a href="{{ route('orders', ['status' => 'Ready for Pickup']) }}" class="kpi-card kpi-card-clickable">
            <div class="kpi-top">
                <div class="kpi-icon-box kpi-icon-gold"><x-icon name="printer" :size="17" /></div>
                <span class="chip chip-gold">Pickup</span>
            </div>
            <div>
                <div class="kpi-label">Ready for Pickup</div>
                <div class="kpi-value">{{ $stats['ready_pickup'] }}</div>
            </div>
        </a>
        <a href="{{ route('orders', ['payment' => 'Partially Paid']) }}" class="kpi-card kpi-card-clickable">
            <div class="kpi-top">
                <div class="kpi-icon-box kpi-icon-red"><x-icon name="wallet" :size="17" /></div>
            </div>
            <div>
                <div class="kpi-label">Outstanding Balance</div>
                <div class="kpi-value">₱{{ number_format($stats['outstanding'], 2) }}</div>
            </div>
        </a>
    </div>

    <div class="grid-dash">
        <div class="card">
            <div class="card-header">
                <div class="card-title">Recent Print Orders</div>
                <a href="{{ route('orders') }}" style="font-size:12.5px;font-weight:600;color:var(--holy-orange);">View All &rarr;</a>
            </div>
            @if(empty($orders))
                <div class="card-body" style="text-align:center;padding:44px 20px;color:var(--ink-500);">
                    <p style="margin-bottom:14px;">No print orders yet.</p>
                    <a href="{{ route('pos') }}" class="btn btn-sm btn-primary">+ Create First Order</a>
                </div>
            @else
                <div class="table-wrap">
                    <table class="data-table">
                        <tbody>
                            @foreach($orders as $o)
                                <tr>
                                    <td class="td-id">{{ $o['id'] }}</td>
                                    <td>
                                        <div class="td-strong">{{ $o['customer_name'] }}</div>
                                        <div class="td-muted">{{ $o['service_name'] }} · {{ $o['size_specs'] }}</div>
                                    </td>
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

        <div class="card">
            <div class="card-header">
                <div class="card-title">Today's Collections</div>
                <a href="{{ route('cash-balancing') }}" style="font-size:12.5px;font-weight:600;color:var(--holy-orange);">Cash Balancing &rarr;</a>
            </div>
            <div class="card-body" style="display:flex;flex-direction:column;gap:12px;">
                @foreach($collections as $c)
                    <div class="bar-row">
                        <div class="bar-meta">
                            <span style="font-weight:600;color:var(--ink-800);">{{ $c['method'] }}</span>
                            <span style="font-weight:600;color:var(--ink-900);">₱{{ number_format($c['amount'], 2) }}</span>
                        </div>
                        <div class="bar-track">
                            <div class="bar-fill" style="width: {{ $c['pct'] }}%; background: {{ $c['color'] }};"></div>
                        </div>
                    </div>
                @endforeach
                <div style="margin-top:6px;padding:11px 14px;border-radius:10px;background:var(--holy-orange-50);border:1px solid var(--holy-orange-200);display:flex;justify-content:space-between;align-items:center;">
                    <span style="font-size:12.5px;font-weight:600;color:var(--holy-orange-800);">Total</span>
                    <span style="font-family:var(--font-display);font-size:16px;font-weight:800;color:var(--holy-orange-700);">₱{{ number_format($stats['today_sales'], 2) }}</span>
                </div>
            </div>
        </div>
    </div>

{{-- =======================================================================
     STAFF DASHBOARD
     ======================================================================= --}}
@elseif($role === 'staff')
    <div class="kpi-grid">
        <a href="{{ route('production') }}" class="kpi-card kpi-card-clickable">
            <div class="kpi-label">Active Print Jobs</div>
            <div class="kpi-value">{{ $stats['active_jobs'] }}</div>
        </a>
        <a href="{{ route('production', ['scope' => 'unassigned']) }}" class="kpi-card kpi-card-clickable">
            <div class="kpi-label">Pending</div>
            <div class="kpi-value">{{ $stats['pending_jobs'] }}</div>
        </a>
        <a href="{{ route('production', ['scope' => 'mine']) }}" class="kpi-card kpi-card-clickable">
            <div class="kpi-label">In Production</div>
            <div class="kpi-value">{{ $stats['in_prod_jobs'] }}</div>
        </a>
        <a href="{{ route('production.records') }}" class="kpi-card kpi-card-clickable">
            <div class="kpi-label">Ready for Pickup</div>
            <div class="kpi-value">{{ $stats['ready_pickup'] }}</div>
        </a>
    </div>

    <div class="card">
        <div class="card-header">
            <div class="card-title">Print Queue</div>
            <a href="{{ route('production') }}" style="font-size:12.5px;font-weight:600;color:var(--holy-orange);">Open Board &rarr;</a>
        </div>
        @if(empty($orders))
            <div class="card-body" style="text-align:center;padding:44px 20px;color:var(--ink-500);">No print jobs queued yet.</div>
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th>Order ID</th><th>Customer</th><th>Specs</th><th>Pickup</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        @foreach($orders as $o)
                            <tr>
                                <td class="td-id">{{ $o['id'] }}</td>
                                <td class="td-strong">{{ $o['customer_name'] }}</td>
                                <td>{{ $o['service_name'] }} · {{ $o['size_specs'] }} (×{{ $o['quantity'] }})</td>
                                <td class="td-muted">{{ $o['pickup_date'] ?: '—' }}</td>
                                <td><x-status-chip :status="$o['job_status']" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

{{-- =======================================================================
     INVENTORY PERSONNEL DASHBOARD
     ======================================================================= --}}
@else
    <div class="kpi-grid">
        <a href="{{ route('inventory') }}" class="kpi-card kpi-card-clickable">
            <div class="kpi-label">Total Materials</div>
            <div class="kpi-value">{{ $stats['total_skus'] }}</div>
        </a>
        <a href="{{ route('inventory') }}" class="kpi-card kpi-card-clickable">
            <div class="kpi-label">In Stock</div>
            <div class="kpi-value">{{ $stats['healthy_stock'] }}</div>
        </a>
        <a href="{{ route('inventory') }}" class="kpi-card kpi-card-clickable kpi-danger">
            <div class="kpi-label">Low Stock</div>
            <div class="kpi-value">{{ $stats['low_stock'] - $stats['out_stock'] }}</div>
        </a>
        <a href="{{ route('inventory') }}" class="kpi-card kpi-card-clickable kpi-danger">
            <div class="kpi-label">Out of Stock</div>
            <div class="kpi-value">{{ $stats['out_stock'] }}</div>
        </a>
    </div>

    <div class="card">
        <div class="card-header">
            <div class="card-title">Materials Stock</div>
            <a href="{{ route('inventory') }}" style="font-size:12.5px;font-weight:600;color:var(--holy-orange);">Manage Stock &rarr;</a>
        </div>
        @if(empty($inventory))
            <div class="card-body" style="text-align:center;padding:44px 20px;color:var(--ink-500);">
                <p style="margin-bottom:14px;">No materials added yet.</p>
                <a href="{{ route('inventory') }}" class="btn btn-sm btn-primary">+ Add Material</a>
            </div>
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th>Material</th><th>Category</th><th>Stock</th><th>Min</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        @foreach($inventory as $item)
                            <tr>
                                <td class="td-strong">{{ $item['name'] }}</td>
                                <td>{{ $item['category'] }}</td>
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
@endif
@endsection

@if($user->hasRole('owner'))
@push('modals')
<div class="modal-backdrop" id="voidedOrdersModal">
    <div class="modal-card" style="max-width:740px;">
        <div class="modal-header">
            <div style="display:flex;align-items:center;gap:8px;">
                <span style="color:var(--danger-700);"><x-icon name="trash" :size="17" /></span>
                <div class="card-title">Voided Orders ({{ $stats['voided_jobs'] }})</div>
            </div>
            <button type="button" class="btn-icon" onclick="closeModal('voidedOrdersModal')"><x-icon name="close" :size="16" /></button>
        </div>
        <div class="modal-body" style="padding:0;">
            @if(empty($voidedOrders))
                <div style="text-align:center;padding:40px 20px;color:var(--ink-500);font-size:13.5px;">
                    No voided orders recorded.
                </div>
            @else
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Customer</th>
                                <th>Service / Items</th>
                                <th>Date</th>
                                <th style="text-align:right;">Voided Value</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($voidedOrders as $vo)
                                <tr>
                                    <td class="td-id">{{ $vo['id'] }}</td>
                                    <td class="td-strong">{{ $vo['customer_name'] }}</td>
                                    <td>
                                        <div class="td-strong">{{ $vo['service_name'] }}</div>
                                        <div class="td-muted">{{ $vo['size_specs'] }} &middot; Qty {{ $vo['quantity'] }}</div>
                                    </td>
                                    <td class="td-muted">{{ $vo['created_at'] }}</td>
                                    <td class="td-strong" style="text-align:right;color:var(--danger-700);">₱{{ number_format($vo['total_amount'], 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
        <div class="modal-footer" style="justify-content:space-between;">
            <span style="font-size:12.5px;color:var(--ink-500);">Total Voided Value: <strong style="color:var(--danger-700);">₱{{ number_format($stats['voided_value'], 2) }}</strong> ({{ $stats['void_rate'] }}% void rate)</span>
            <button type="button" class="btn btn-secondary" onclick="closeModal('voidedOrdersModal')">Close</button>
        </div>
    </div>
</div>

{{-- Interactive BI Drill-down Modal (Channel / Payment Method / Service) --}}
<div class="modal-backdrop" id="biDrilldownModal">
    <div class="modal-card" style="max-width:760px;">
        <div class="modal-header">
            <div class="card-title" id="biDrillTitle">Details</div>
            <button type="button" class="btn-icon" onclick="closeModal('biDrilldownModal')"><x-icon name="close" :size="16" /></button>
        </div>
        <div class="modal-body" style="padding:0;max-height:65vh;overflow-y:auto;">
            <div class="table-wrap">
                <table class="data-table">
                    <thead id="biDrillHead"></thead>
                    <tbody id="biDrillBody"></tbody>
                </table>
            </div>
        </div>
        <div class="modal-footer" style="justify-content:space-between;">
            <span id="biDrillSummary" style="font-size:12.5px;color:var(--ink-500);"></span>
            <button type="button" class="btn btn-secondary" onclick="closeModal('biDrilldownModal')">Close</button>
        </div>
    </div>
</div>
@endpush

@push('scripts')
@php
    $biOrdersJson = array_map(fn ($o) => [
        'id' => $o['id'],
        'customer' => $o['customer_name'],
        'channel' => $o['channel'],
        'service' => $o['service_name'],
        'status' => $o['job_status'],
        'date' => $o['created_date'] ?: $o['created_at'],
        'total' => (float) $o['total_amount'],
    ], $allActiveOrders ?? []);

    $biPaymentsJson = array_map(fn ($p) => [
        'id' => $p['id'],
        'order_id' => $p['order_id'],
        'customer' => $p['customer_name'],
        'method' => $p['method'],
        'ref' => $p['reference_number'] ?: '—',
        'date' => $p['paid_date'] ?: $p['paid_at'],
        'amount' => (float) $p['amount'],
    ], $allPayments ?? []);
@endphp
<script>
    const biOrdersData = @json($biOrdersJson);
    const biPaymentsData = @json($biPaymentsJson);

    function openBiDrilldown(type, value) {
        const titleEl = document.getElementById('biDrillTitle');
        const headEl = document.getElementById('biDrillHead');
        const bodyEl = document.getElementById('biDrillBody');
        const sumEl = document.getElementById('biDrillSummary');

        if (type === 'payment') {
            const rows = biPaymentsData.filter(p => p.method === value);
            const total = rows.reduce((s, r) => s + r.amount, 0);
            titleEl.textContent = value + ' Payments (' + rows.length + ')';
            headEl.innerHTML = '<tr><th>Receipt</th><th>Order</th><th>Customer</th><th>Ref No.</th><th>Date</th><th style="text-align:right;">Amount</th></tr>';
            bodyEl.innerHTML = rows.length
                ? rows.map(r => `<tr><td class="td-id">${r.id}</td><td class="td-id">${r.order_id}</td><td class="td-strong">${r.customer}</td><td class="td-muted">${r.ref}</td><td class="td-muted">${r.date}</td><td class="td-strong" style="text-align:right;">₱${r.amount.toLocaleString('en-PH', {minimumFractionDigits:2})}</td></tr>`).join('')
                : '<tr><td colspan="6" style="text-align:center;padding:32px;color:var(--ink-400);">No payments for this method.</td></tr>';
            sumEl.innerHTML = 'Total Collected: <strong>₱' + total.toLocaleString('en-PH', {minimumFractionDigits:2}) + '</strong>';
        } else {
            const rows = type === 'channel'
                ? biOrdersData.filter(o => o.channel === value)
                : biOrdersData.filter(o => o.service === value);
            const total = rows.reduce((s, r) => s + r.total, 0);
            titleEl.textContent = (type === 'channel' ? 'Channel: ' : 'Service: ') + value + ' (' + rows.length + ' orders)';
            headEl.innerHTML = '<tr><th>Order ID</th><th>Customer</th><th>Service</th><th>Status</th><th>Date</th><th style="text-align:right;">Total</th></tr>';
            bodyEl.innerHTML = rows.length
                ? rows.map(r => `<tr><td class="td-id">${r.id}</td><td class="td-strong">${r.customer}</td><td>${r.service}</td><td class="td-muted">${r.status}</td><td class="td-muted">${r.date}</td><td class="td-strong" style="text-align:right;">₱${r.total.toLocaleString('en-PH', {minimumFractionDigits:2})}</td></tr>`).join('')
                : '<tr><td colspan="6" style="text-align:center;padding:32px;color:var(--ink-400);">No orders found.</td></tr>';
            sumEl.innerHTML = 'Total Revenue: <strong>₱' + total.toLocaleString('en-PH', {minimumFractionDigits:2}) + '</strong>';
        }
        openModal('biDrilldownModal');
    }
</script>
@endpush
@endif
