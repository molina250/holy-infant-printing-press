@extends('layouts.app')

@section('title', 'Completed Tasks')
@section('page_title', 'Completed Tasks')
@section('page_subtitle', $period_label)

@section('header_actions')
    <a href="{{ route('production.records.download', array_filter(['period' => $period, 'from' => $from, 'to' => $to])) }}" class="btn btn-primary">
        <x-icon name="download" :size="16" />
        <span>Download Records</span>
    </a>
@endsection

@section('content')
<div class="filter-bar">
    <div class="pill-tabs">
        @foreach(['today' => 'Today', 'week' => 'This Week', 'month' => 'This Month', 'all' => 'All Time'] as $key => $label)
            <a href="{{ route('production.records', ['period' => $key]) }}"
               class="pill-tab {{ $period === $key ? 'active' : '' }}" style="display:inline-flex;align-items:center;">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <form method="GET" action="{{ route('production.records') }}" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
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
            <a href="{{ route('production.records', ['period' => 'all']) }}" class="btn btn-sm btn-secondary">Clear</a>
        @endif
    </form>
</div>

<div class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-label">Completed Tasks</div>
        <div class="kpi-value">{{ $stats['completed_count'] }}</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Total Quantity Printed</div>
        <div class="kpi-value">{{ $stats['total_units'] }}</div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div class="card-title">Completed Print Records</div>
        <span class="td-muted">{{ count($records) }} records</span>
    </div>
    @if(empty($records))
        <div class="card-body" style="text-align:center;padding:48px 20px;color:var(--ink-400);">
            No completed tasks found for this filter.
        </div>
    @else
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Completed At</th>
                        <th>Customer</th>
                        <th>Channel</th>
                        <th>Service &amp; Specs</th>
                        <th style="text-align:right;">Qty</th>
                        <th>Completed By</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($records as $r)
                        <tr>
                            <td class="td-id">{{ $r['id'] }}</td>
                            <td class="td-muted">{{ $r['completed_at'] ?? ($r['created_at'] ?? '—') }}</td>
                            <td class="td-strong">{{ $r['customer_name'] }}</td>
                            <td><x-status-chip :status="$r['channel']" :dot="false" /></td>
                            <td>
                                <div class="td-strong">{{ $r['service_name'] }}</div>
                                <div class="td-muted">{{ $r['size_specs'] }}</div>
                            </td>
                            <td class="td-id" style="text-align:right;">{{ $r['quantity'] }}</td>
                            <td>
                                <span class="chip {{ (int)($r['assigned_staff_id'] ?? 0) === $user->id ? 'chip-orange' : 'chip-neutral' }}" style="height:22px;font-size:11px;">
                                    {{ $r['assigned_staff_name'] ?? '—' }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
