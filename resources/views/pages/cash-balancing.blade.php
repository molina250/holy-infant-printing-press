@extends('layouts.app')

@section('title', 'Cash Balancing')
@section('page_title', 'End-of-Day Cash Balancing')
@section('page_subtitle', \Illuminate\Support\Carbon::parse($selectedDate)->format('l, F j, Y'))

@section('header_actions')
    <form method="GET" action="{{ route('cash-balancing') }}" style="display:flex;align-items:center;gap:8px;">
        <input type="date" name="date" value="{{ $selectedDate }}" class="input" style="width:auto;height:36px;" onchange="this.form.submit()">
        @if($selectedDate !== now()->toDateString())
            <a href="{{ route('cash-balancing') }}" class="btn btn-sm btn-secondary">Today</a>
        @endif
    </form>
@endsection

@section('content')
{{-- 4 Daily Summary KPIs --}}
<div class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-top">
            <div class="kpi-icon-box"><x-icon name="cash" :size="17" /></div>
            <span class="chip chip-neutral">Drawer</span>
        </div>
        <div>
            <div class="kpi-label">Expected Cash</div>
            <div class="kpi-value">₱{{ number_format($expectedCash, 2) }}</div>
        </div>
    </div>
    <div class="kpi-card">
        <div class="kpi-top">
            <div class="kpi-icon-box kpi-icon-blue"><x-icon name="wallet" :size="17" /></div>
            <span class="chip chip-info">Online</span>
        </div>
        <div>
            <div class="kpi-label">E-Wallets Total</div>
            <div class="kpi-value">₱{{ number_format($ewalletTotal, 2) }}</div>
            <div class="kpi-sub">GCash, Maya, MariBank, GoTyme</div>
        </div>
    </div>
    <div class="kpi-card">
        <div class="kpi-top">
            <div class="kpi-icon-box kpi-icon-green"><x-icon name="check-circle" :size="17" /></div>
            <span class="chip chip-success">{{ count($dayPayments) }} receipts</span>
        </div>
        <div>
            <div class="kpi-label">Grand Total Collected</div>
            <div class="kpi-value">₱{{ number_format($grandTotal, 2) }}</div>
        </div>
    </div>
    <div class="kpi-card">
        <div class="kpi-top">
            <div class="kpi-icon-box kpi-icon-gold"><x-icon name="reports" :size="17" /></div>
            @if($dateClosing)
                <span class="chip {{ $dateClosing['status'] === 'Balanced' ? 'chip-success' : ($dateClosing['status'] === 'Short' ? 'chip-danger' : 'chip-gold') }}">{{ $dateClosing['status'] }}</span>
            @else
                <span class="chip chip-neutral">Pending</span>
            @endif
        </div>
        <div>
            <div class="kpi-label">Closing Status</div>
            <div class="kpi-value" style="font-size:18px;">
                {{ $dateClosing ? $dateClosing['status'] : 'Not Submitted' }}
            </div>
            <div class="kpi-sub">{{ $dateClosing ? 'By ' . $dateClosing['submitted_by'] : 'Awaiting cashier count' }}</div>
        </div>
    </div>
</div>

{{-- Main 2-Column Workspace: Method Breakdown + Physical Cash Count (Cashier) --}}
<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <div class="card-title">Collections by Payment Method</div>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Payment Method</th>
                        <th style="text-align:right;">Txns</th>
                        <th style="text-align:right;">Share</th>
                        <th style="text-align:right;">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($breakdown as $b)
                        <tr>
                            <td class="td-strong">
                                <span style="display:inline-block;width:9px;height:9px;border-radius:50%;background:{{ $b['color'] }};margin-right:7px;"></span>
                                {{ $b['method'] }}
                            </td>
                            <td class="td-muted" style="text-align:right;">{{ $b['count'] }}</td>
                            <td class="td-muted" style="text-align:right;">{{ $b['pct'] }}%</td>
                            <td class="td-strong" style="text-align:right;">₱{{ number_format($b['amount'], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @if($user->hasRole('cashier'))
        <div class="card">
            <div class="card-header">
                <div class="card-title">Submit Physical Cash Count</div>
                <span class="td-muted" style="font-size:12px;">Expected: <strong>₱{{ number_format($expectedCash, 2) }}</strong></span>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('cash-balancing.store') }}" style="display:flex;flex-direction:column;gap:14px;">
                    @csrf
                    <input type="hidden" name="closing_date" value="{{ $selectedDate }}">

                    <div class="field">
                        <label class="field-label">Actual Cash Counted in Drawer (₱)<span class="field-req">*</span></label>
                        <input type="number" step="0.01" min="0" name="actual_cash" id="actualCashInput" class="input" placeholder="0.00" oninput="previewCashVariance()" required>
                        <span id="cashVariancePreview" style="display:none;font-size:12.5px;font-weight:700;margin-top:4px;"></span>
                    </div>

                    <div class="field">
                        <label class="field-label">Remarks / E-Wallet Verification Notes</label>
                        <input type="text" name="remarks" class="input" placeholder="e.g., All GCash, Maya & GoTyme screenshots verified">
                    </div>

                    <button type="submit" class="btn btn-primary" style="width:100%;">
                        <x-icon name="check-circle" :size="16" />
                        <span>Submit End-of-Day Cash Balancing</span>
                    </button>
                </form>
            </div>
        </div>
    @else
        <div class="card">
            <div class="card-header">
                <div class="card-title">Closing Summary ({{ $selectedDate }})</div>
            </div>
            <div class="card-body" style="display:flex;flex-direction:column;gap:10px;font-size:13.5px;">
                @if($dateClosing)
                    <div style="display:flex;justify-content:space-between;"><span style="color:var(--ink-500);">Submitted By</span><strong>{{ $dateClosing['submitted_by'] }}</strong></div>
                    <div style="display:flex;justify-content:space-between;"><span style="color:var(--ink-500);">Submitted At</span><strong>{{ $dateClosing['submitted_at'] }}</strong></div>
                    <div style="display:flex;justify-content:space-between;"><span style="color:var(--ink-500);">Expected Cash</span><strong>₱{{ number_format($dateClosing['expected_cash'], 2) }}</strong></div>
                    <div style="display:flex;justify-content:space-between;"><span style="color:var(--ink-500);">Actual Cash Counted</span><strong>₱{{ number_format($dateClosing['actual_cash'], 2) }}</strong></div>
                    <div style="display:flex;justify-content:space-between;border-top:1px dashed var(--ink-200);padding-top:8px;">
                        <span style="color:var(--ink-500);">Variance</span>
                        @php $vs = $dateClosing['variance'] > 0 ? '+' : ''; @endphp
                        <span class="chip {{ $dateClosing['status'] === 'Balanced' ? 'chip-success' : ($dateClosing['status'] === 'Short' ? 'chip-danger' : 'chip-gold') }}">
                            {{ $dateClosing['status'] }} ({{ $vs }}₱{{ number_format($dateClosing['variance'], 2) }})
                        </span>
                    </div>
                    @if(! empty($dateClosing['remarks']))
                        <div style="padding:8px 10px;border-radius:8px;background:var(--ink-50);font-size:12.5px;color:var(--ink-700);">
                            <strong>Remarks:</strong> {{ $dateClosing['remarks'] }}
                        </div>
                    @endif
                @else
                    <div style="text-align:center;padding:34px 16px;color:var(--ink-400);">
                        Cashier has not submitted end-of-day cash balancing for {{ $selectedDate }} yet.
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>

{{-- Daily Payment Receipts (For verifying Cash & E-Wallet Ref Numbers) --}}
<div class="card">
    <div class="card-header">
        <div class="card-title">Payment Receipts for {{ $selectedDate }} ({{ count($dayPayments) }})</div>
    </div>
    @if(empty($dayPayments))
        <div class="card-body" style="text-align:center;padding:32px 20px;color:var(--ink-400);">
            No payments recorded on {{ $selectedDate }}.
        </div>
    @else
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Receipt</th>
                        <th>Order ID</th>
                        <th>Customer</th>
                        <th>Method</th>
                        <th>Reference No.</th>
                        <th>Time</th>
                        <th style="text-align:right;">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($dayPayments as $p)
                        <tr>
                            <td class="td-id">{{ $p['id'] }}</td>
                            <td class="td-id">{{ $p['order_id'] }}</td>
                            <td class="td-strong">{{ $p['customer_name'] }}</td>
                            <td><x-status-chip :status="$p['method']" :dot="false" /></td>
                            <td class="td-muted">{{ $p['reference_number'] ?: '—' }}</td>
                            <td class="td-muted">{{ $p['paid_at'] }}</td>
                            <td class="td-strong" style="text-align:right;">₱{{ number_format($p['amount'], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

{{-- Full Cash Balancing History --}}
<div class="card">
    <div class="card-header">
        <div class="card-title">Cash Balancing History</div>
    </div>
    @if(empty($cashClosings))
        <div class="card-body" style="text-align:center;padding:32px 20px;color:var(--ink-400);">
            No end-of-day cash balancing submissions yet.
        </div>
    @else
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Date</th>
                        <th>Cashier</th>
                        <th style="text-align:right;">Expected Cash</th>
                        <th style="text-align:right;">Actual Cash</th>
                        <th>Status / Variance</th>
                        <th style="text-align:right;">E-Wallets</th>
                        <th style="text-align:right;">Grand Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($cashClosings as $cc)
                        <tr>
                            <td class="td-id">{{ $cc['id'] }}</td>
                            <td class="td-muted">{{ $cc['closing_date'] }}<div style="font-size:11px;">{{ $cc['submitted_at'] }}</div></td>
                            <td class="td-strong">{{ $cc['submitted_by'] }}@if(! empty($cc['remarks']))<div class="td-muted">{{ $cc['remarks'] }}</div>@endif</td>
                            <td style="text-align:right;">₱{{ number_format($cc['expected_cash'], 2) }}</td>
                            <td class="td-strong" style="text-align:right;">₱{{ number_format($cc['actual_cash'], 2) }}</td>
                            <td>
                                @php
                                    $ccChip = $cc['status'] === 'Balanced' ? 'chip-success' : ($cc['status'] === 'Short' ? 'chip-danger' : 'chip-gold');
                                    $vSign = $cc['variance'] > 0 ? '+' : '';
                                @endphp
                                <span class="chip {{ $ccChip }}">{{ $cc['status'] }} ({{ $vSign }}₱{{ number_format($cc['variance'], 2) }})</span>
                            </td>
                            <td style="text-align:right;">₱{{ number_format($cc['ewallet_total'], 2) }}</td>
                            <td class="td-strong" style="text-align:right;">₱{{ number_format($cc['grand_total'], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
    function previewCashVariance() {
        const expected = {{ json_encode((float) $expectedCash) }};
        const val = document.getElementById('actualCashInput').value;
        const el = document.getElementById('cashVariancePreview');
        if (val === '') {
            el.style.display = 'none';
            return;
        }
        const actual = parseFloat(val) || 0;
        const diff = Math.round((actual - expected) * 100) / 100;
        el.style.display = 'block';
        if (Math.abs(diff) < 0.01) {
            el.style.color = 'var(--success-700)';
            el.textContent = 'Balanced (₱0.00 difference)';
        } else if (diff < 0) {
            el.style.color = 'var(--danger-700)';
            el.textContent = 'Short by ₱' + Math.abs(diff).toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2});
        } else {
            el.style.color = 'var(--warning-700, #B45309)';
            el.textContent = 'Over by +₱' + diff.toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2});
        }
    }
</script>
@endpush
