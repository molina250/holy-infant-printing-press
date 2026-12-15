@extends('layouts.app')

@section('title', 'Print Orders & History')
@section('page_title', 'Print Orders & History')

@section('header_actions')
    <a href="{{ route('pos') }}" class="btn btn-primary">
        <x-icon name="plus" :size="16" />
        <span>New Print Order</span>
    </a>
@endsection

@section('content')
<div class="filter-bar">
    <div class="pill-tabs">
        @foreach(['All', 'Pending', 'In Production', 'Ready for Pickup', 'Completed', 'Voided'] as $st)
            <a href="{{ route('orders', array_filter(['status' => $st, 'payment' => $paymentFilter !== 'All' ? $paymentFilter : null, 'channel' => $channelFilter !== 'All' ? $channelFilter : null, 'period' => $period !== 'all' ? $period : null, 'from' => $from ?: null, 'to' => $to ?: null, 'q' => $search ?: null])) }}"
               class="pill-tab {{ $statusFilter === $st ? 'active' : '' }}"
               style="display:inline-flex;align-items:center;">
                {{ $st }} ({{ $counts[$st] ?? 0 }})
            </a>
        @endforeach
    </div>

    <div class="pill-tabs">
        @foreach(['all' => 'All Time', 'today' => 'Today', 'week' => 'This Week', 'month' => 'This Month'] as $pk => $pl)
            <a href="{{ route('orders', array_filter(['status' => $statusFilter !== 'All' ? $statusFilter : null, 'payment' => $paymentFilter !== 'All' ? $paymentFilter : null, 'channel' => $channelFilter !== 'All' ? $channelFilter : null, 'period' => $pk !== 'all' ? $pk : null, 'q' => $search ?: null])) }}"
               class="pill-tab {{ $period === $pk ? 'active' : '' }}"
               style="display:inline-flex;align-items:center;">
                {{ $pl }}
            </a>
        @endforeach
    </div>
</div>

<div class="card">
    <div class="card-body" style="padding:14px 18px;">
        <form method="GET" action="{{ route('orders') }}" style="display:flex;flex-wrap:wrap;align-items:flex-end;gap:10px;">
            <input type="hidden" name="status" value="{{ $statusFilter }}">
            <div class="field" style="flex:1;min-width:180px;">
                <label class="field-label" style="font-size:11.5px;">Search</label>
                <input type="text" name="q" value="{{ $search }}" class="input" placeholder="Order ID, customer, service...">
            </div>
            <div class="field" style="min-width:140px;">
                <label class="field-label" style="font-size:11.5px;">Payment</label>
                <select name="payment" class="select">
                    @foreach(['All' => 'All Payments', 'Paid' => 'Paid', 'Partially Paid' => 'Partially Paid', 'Unpaid' => 'Unpaid'] as $pk => $pl)
                        <option value="{{ $pk }}" {{ $paymentFilter === $pk ? 'selected' : '' }}>{{ $pl }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field" style="min-width:130px;">
                <label class="field-label" style="font-size:11.5px;">Channel</label>
                <select name="channel" class="select">
                    @foreach(['All' => 'All Channels', 'Walk-in' => 'Walk-in', 'Facebook' => 'Facebook', 'Phone' => 'Phone', 'Email' => 'Email'] as $ck => $cl)
                        <option value="{{ $ck }}" {{ $channelFilter === $ck ? 'selected' : '' }}>{{ $cl }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field" style="min-width:140px;">
                <label class="field-label" style="font-size:11.5px;">From Date</label>
                <input type="date" name="from" value="{{ $from }}" class="input">
            </div>
            <div class="field" style="min-width:140px;">
                <label class="field-label" style="font-size:11.5px;">To Date</label>
                <input type="date" name="to" value="{{ $to }}" class="input">
            </div>
            <button type="submit" class="btn btn-primary btn-sm">Apply</button>
            @if($statusFilter !== 'All' || $paymentFilter !== 'All' || $channelFilter !== 'All' || $period !== 'all' || $search !== '')
                <a href="{{ route('orders') }}" class="btn btn-secondary btn-sm">Reset</a>
            @endif
        </form>
    </div>
</div>

<div class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-label">Orders Shown</div>
        <div class="kpi-value">{{ $summary['count'] }}</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Total Value</div>
        <div class="kpi-value">₱{{ number_format($summary['total_value'], 2) }}</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Collected</div>
        <div class="kpi-value" style="color:var(--success-700);">₱{{ number_format($summary['total_paid'], 2) }}</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Remaining Balance</div>
        <div class="kpi-value" style="color:var(--holy-orange);">₱{{ number_format($summary['total_balance'], 2) }}</div>
    </div>
</div>

<div class="card">
    @if(empty($orders))
        <div class="card-body" style="text-align:center;padding:52px 20px;color:var(--ink-500);">
            <p style="margin-bottom:14px;">No orders found.</p>
            <a href="{{ route('pos') }}" class="btn btn-sm btn-primary">+ New Print Order</a>
        </div>
    @else
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Date</th>
                        <th>Customer</th>
                        <th>Channel</th>
                        <th>Item</th>
                        <th>Job Status</th>
                        <th>Payment</th>
                        <th style="text-align:right;">Total</th>
                        <th style="text-align:right;">Balance</th>
                        <th style="text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($orders as $o)
                        @php $bal = max(0, round($o['total_amount'] - $o['amount_paid'], 2)); @endphp
                        <tr>
                            <td class="td-id">{{ $o['id'] }}</td>
                            <td class="td-muted" style="white-space:nowrap;">{{ $o['created_date'] ?: $o['created_at'] }}</td>
                            <td class="td-strong">{{ $o['customer_name'] }}</td>
                            <td><x-status-chip :status="$o['channel']" :dot="false" /></td>
                            <td>
                                <div class="td-strong">{{ $o['service_name'] }}</div>
                                <div class="td-muted">{{ $o['size_specs'] }} &middot; Qty {{ $o['quantity'] }}</div>
                                @if(! empty($o['file_name']) || ! empty($o['file_source']))
                                    <div style="font-size:11.5px;color:var(--holy-orange-700);font-weight:600;margin-top:2px;">
                                        {{ $o['file_name'] ? 'File: ' . $o['file_name'] : '' }}{{ $o['file_name'] && $o['file_source'] ? ' · ' : '' }}{{ $o['file_source'] ? 'via ' . $o['file_source'] : '' }}
                                    </div>
                                @endif
                            </td>
                            <td><x-status-chip :status="$o['job_status']" /></td>
                            <td><x-status-chip :status="$o['payment_status']" /></td>
                            <td class="td-strong" style="text-align:right;">₱{{ number_format($o['total_amount'], 2) }}</td>
                            <td style="text-align:right;font-weight:600;color:{{ $bal > 0 ? 'var(--holy-orange)' : 'var(--ink-500)' }};">
                                ₱{{ number_format($bal, 2) }}
                            </td>
                            <td style="text-align:right;white-space:nowrap;">
                                @if($o['job_status'] !== 'Voided' && $bal > 0)
                                    <button type="button" class="btn btn-sm btn-primary"
                                            onclick="openPayModal('{{ $o['id'] }}', '{{ addslashes($o['customer_name']) }}', '{{ number_format($bal, 2, '.', '') }}')">
                                        Pay
                                    </button>
                                @endif
                                @if(! empty($paymentsByOrder[$o['id']]))
                                    <a href="{{ route('pos', ['receipt' => $paymentsByOrder[$o['id']][0]['id']]) }}" class="btn-icon btn-icon-orange" title="View Receipt">
                                        <x-icon name="pos-receipt" :size="15" />
                                    </a>
                                @endif
                                @if($o['job_status'] === 'Pending' && empty($o['assigned_staff_id']))
                                    <form method="POST" action="{{ route('orders.void', $o['id']) }}" style="display:inline;" onsubmit="return confirm('Void order {{ $o['id'] }}? Any reserved material will be returned to inventory.')">
                                        @csrf
                                        <button type="submit" class="btn-icon btn-icon-danger" title="Void Order (Before Production)">
                                            <x-icon name="trash" :size="15" />
                                        </button>
                                    </form>
                                @elseif($o['job_status'] !== 'Voided')
                                    <button type="button" class="btn-icon" disabled title="Cannot void — already with Production Staff (Late Notice)" style="opacity:0.4;cursor:not-allowed;">
                                        <x-icon name="lock" :size="15" />
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection

@push('modals')
<div class="modal-backdrop" id="payOrderModal">
    <div class="modal-card" style="max-width:440px;">
        <div class="modal-header">
            <div class="card-title" id="payModalTitle">Record Payment</div>
            <button class="btn-icon" onclick="closeModal('payOrderModal')"><x-icon name="close" :size="16" /></button>
        </div>
        <form method="POST" id="payModalForm">
            @csrf
            <div class="modal-body">
                <div class="field">
                    <label class="field-label">Payment Method<span class="field-req">*</span></label>
                    <select name="payment_method" id="modalPayMethod" class="select" onchange="toggleModalRef()">
                        <option value="Cash">Cash</option>
                        <option value="GCash">GCash</option>
                        <option value="Maya">Maya</option>
                        <option value="MariBank">MariBank</option>
                        <option value="GoTyme">GoTyme</option>
                    </select>
                </div>
                <div class="field">
                    <label class="field-label">Amount (₱)<span class="field-req">*</span></label>
                    <input type="number" step="0.01" min="0.01" name="amount" id="modalPayAmount" class="input" required>
                </div>
                <div class="field" id="modalRefWrap" style="display:none;">
                    <label class="field-label">Reference Number<span class="field-req">*</span></label>
                    <input type="text" name="reference_number" id="modalPayRef" class="input" placeholder="E-wallet reference no.">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('payOrderModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Payment</button>
            </div>
        </form>
    </div>
</div>
@endpush

@push('scripts')
<script>
    function openPayModal(orderId, customer, balance) {
        document.getElementById('payModalTitle').textContent = 'Payment · ' + orderId + ' (' + customer + ')';
        document.getElementById('payModalForm').action = '/orders/' + orderId + '/payments';
        document.getElementById('modalPayAmount').value = balance;
        document.getElementById('modalPayAmount').max = balance;
        document.getElementById('modalPayMethod').value = 'Cash';
        toggleModalRef();
        openModal('payOrderModal');
    }
    function toggleModalRef() {
        const isCash = document.getElementById('modalPayMethod').value === 'Cash';
        document.getElementById('modalRefWrap').style.display = isCash ? 'none' : 'flex';
        document.getElementById('modalPayRef').required = !isCash;
    }
</script>
@endpush
