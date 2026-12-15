@extends('layouts.app')

@section('title', 'Inventory')
@section('page_title', 'Inventory')

@section('header_actions')
    @if($user->hasRole('inventory'))
        @if(! empty($items))
            <button class="btn btn-secondary" onclick="openModal('usageModal')">Log Usage</button>
            <button class="btn btn-secondary" onclick="openModal('adjustModal')">Adjust</button>
            <button class="btn btn-secondary" onclick="openModal('deliveryModal')">Receive Stock</button>
        @endif
        <button class="btn btn-primary" onclick="openModal('addMaterialModal')">
            <x-icon name="plus" :size="16" />
            <span>Add Material</span>
        </button>
    @endif
@endsection

@section('content')
<div class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-label">Total Materials</div>
        <div class="kpi-value">{{ $stats['total'] }}</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">In Stock</div>
        <div class="kpi-value">{{ $stats['healthy'] }}</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Low Stock</div>
        <div class="kpi-value">{{ $stats['low'] }}</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Out of Stock</div>
        <div class="kpi-value">{{ $stats['out'] }}</div>
    </div>
</div>

<div class="grid-dash">
    <div class="card">
        <div class="card-header">
            <div class="card-title">Materials Stock</div>
        </div>
        @if(empty($items))
            <div class="card-body" style="text-align:center;padding:48px 20px;color:var(--ink-500);">
                <p style="margin-bottom:14px;">No materials in inventory yet.</p>
                @if($user->hasRole('inventory'))
                    <button class="btn btn-sm btn-primary" onclick="openModal('addMaterialModal')">+ Add First Material</button>
                @endif
            </div>
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Material</th>
                            <th>Stock</th>
                            <th>Min</th>
                            <th>Unit Cost</th>
                            <th>Status</th>
                            @if($user->hasRole('inventory'))<th style="text-align:right;">Deduct</th>@endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($items as $item)
                            @php
                                $isLiquid = str_contains(strtolower($item['category'] ?? ''), 'ink')
                                    || str_contains(strtolower($item['unit'] ?? ''), 'bottle');
                            @endphp
                            <tr>
                                <td class="td-id">{{ $item['id'] }}</td>
                                <td>
                                    <div class="td-strong">{{ $item['name'] }}</div>
                                    <div class="td-muted">{{ $item['category'] }}{{ $isLiquid ? ' · Manual per bottle' : '' }}</div>
                                </td>
                                <td class="td-strong">{{ $item['current_stock'] }} {{ $item['unit'] }}</td>
                                <td class="td-muted">{{ $item['min_stock'] }}</td>
                                <td>₱{{ number_format($item['unit_cost'], 2) }}</td>
                                <td><x-status-chip :status="$item['status']" /></td>
                                @if($user->hasRole('inventory'))
                                    <td style="text-align:right;white-space:nowrap;">
                                        @if($item['current_stock'] > 0)
                                            <button type="button" class="btn btn-sm btn-secondary"
                                                    onclick="openConfirmDeduct('{{ $item['id'] }}', '{{ addslashes($item['name']) }}', 1, '{{ addslashes($item['unit']) }}', {{ $item['current_stock'] }}, {{ $item['min_stock'] }}, '', '{{ $isLiquid ? 'Bottle refilled / consumed' : 'Manual usage deduction' }}')">
                                                −1 {{ $isLiquid ? 'Bottle' : $item['unit'] }}
                                            </button>
                                        @else
                                            <span class="td-muted">Empty</span>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="card">
        <div class="card-header">
            <div class="card-title">Suppliers</div>
            <a href="{{ route('suppliers') }}" style="font-size:12.5px;font-weight:600;color:var(--holy-orange);">Manage &rarr;</a>
        </div>
        <div class="card-body" style="display:flex;flex-direction:column;gap:10px;">
            @forelse($suppliers as $s)
                <div class="supplier-card">
                    <div class="td-strong">{{ $s['name'] }}</div>
                    <div style="font-size:12px;color:var(--ink-600);">{{ $s['materials'] ?: $s['contact_person'] }}</div>
                    <div class="td-muted">{{ $s['phone'] }} &middot; {{ $s['address'] }}</div>
                </div>
            @empty
                <div style="text-align:center;padding:24px 8px;color:var(--ink-400);font-size:13px;">No suppliers added yet.</div>
            @endforelse
            <a href="{{ route('suppliers') }}" class="btn btn-secondary" style="width:100%;margin-top:4px;">Purchase Orders</a>
        </div>
    </div>
</div>

@if(! empty($pendingAdjustments))
    <div class="card">
        <div class="card-header">
            <div class="card-title">Pending Stock Adjustments</div>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr><th>ID</th><th>Material</th><th>Delta</th><th>Reason</th><th>Requested By</th>@if($user->hasRole('owner'))<th style="text-align:right;">Decision</th>@endif</tr>
                </thead>
                <tbody>
                    @foreach($pendingAdjustments as $adj)
                        <tr>
                            <td class="td-id">{{ $adj['id'] }}</td>
                            <td class="td-strong">{{ $adj['material_name'] }}</td>
                            <td class="td-id">{{ $adj['delta'] > 0 ? '+' : '' }}{{ $adj['delta'] }} {{ $adj['unit'] }}</td>
                            <td>{{ $adj['reason'] }}</td>
                            <td class="td-muted">{{ $adj['requested_by'] }}</td>
                            @if($user->hasRole('owner'))
                                <td style="text-align:right;white-space:nowrap;">
                                    <form method="POST" action="{{ route('inventory.adjustments.decide', $adj['id']) }}" style="display:inline;">@csrf<input type="hidden" name="decision" value="approve"><button class="btn btn-sm btn-primary">Approve</button></form>
                                    <form method="POST" action="{{ route('inventory.adjustments.decide', $adj['id']) }}" style="display:inline;">@csrf<input type="hidden" name="decision" value="decline"><button class="btn btn-sm btn-secondary">Decline</button></form>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

<div class="card">
    <div class="card-header">
        <div class="card-title">Stock Movements</div>
    </div>
    @if(empty($movements))
        <div class="card-body" style="text-align:center;padding:36px 20px;color:var(--ink-400);">No stock movements recorded yet.</div>
    @else
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr><th>Date</th><th>Material</th><th>Type</th><th>Quantity</th><th>Reference</th><th>By</th></tr>
                </thead>
                <tbody>
                    @foreach($movements as $m)
                        <tr>
                            <td class="td-muted">{{ $m['date'] }}</td>
                            <td class="td-strong">{{ $m['item'] }}</td>
                            <td><x-status-chip :status="$m['type']" :dot="false" /></td>
                            <td class="td-id">{{ $m['qty'] }}</td>
                            <td>{{ $m['ref'] }}</td>
                            <td>{{ $m['by'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection

@push('modals')
@if($user->hasRole('inventory'))
<div class="modal-backdrop" id="addMaterialModal">
    <div class="modal-card">
        <div class="modal-header">
            <div class="card-title">Add Material</div>
            <button class="btn-icon" onclick="closeModal('addMaterialModal')"><x-icon name="close" :size="16" /></button>
        </div>
        <form method="POST" action="{{ route('inventory.materials.store') }}">
            @csrf
            <div class="modal-body">
                <div class="field">
                    <label class="field-label">Material Name<span class="field-req">*</span></label>
                    <input type="text" name="name" class="input" placeholder="e.g., A4 Bond Paper 80gsm" required>
                </div>
                <div class="grid-2">
                    <div class="field">
                        <label class="field-label">Category<span class="field-req">*</span></label>
                        <input type="text" name="category" class="input" placeholder="Paper, Ink, Tarpaulin..." required>
                    </div>
                    <div class="field">
                        <label class="field-label">Unit<span class="field-req">*</span></label>
                        <input type="text" name="unit" class="input" placeholder="reams, bottles, rolls, sq.ft" required>
                    </div>
                </div>
                <div class="grid-2">
                    <div class="field">
                        <label class="field-label">Initial Stock<span class="field-req">*</span></label>
                        <input type="number" step="0.01" min="0" name="current_stock" class="input" value="0" required>
                    </div>
                    <div class="field">
                        <label class="field-label">Min Stock Alert<span class="field-req">*</span></label>
                        <input type="number" step="0.01" min="0" name="min_stock" class="input" value="5" required>
                    </div>
                </div>
                <div class="field">
                    <label class="field-label">Unit Cost (₱)<span class="field-req">*</span></label>
                    <input type="number" step="0.01" min="0" name="unit_cost" class="input" value="0" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('addMaterialModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save</button>
            </div>
        </form>
    </div>
</div>

@if(! empty($items))
<div class="modal-backdrop" id="usageModal">
    <div class="modal-card">
        <div class="modal-header">
            <div class="card-title">Log Material Usage</div>
            <button class="btn-icon" onclick="closeModal('usageModal')"><x-icon name="close" :size="16" /></button>
        </div>
        <form id="usageDraftForm" onsubmit="return triggerUsageConfirm(event)">
            <div class="modal-body">
                <div class="field">
                    <label class="field-label">Material<span class="field-req">*</span></label>
                    <select id="usageMatSelect" class="select" required>
                        @foreach($items as $item)
                            <option value="{{ $item['id'] }}"
                                    data-name="{{ $item['name'] }}"
                                    data-unit="{{ $item['unit'] }}"
                                    data-stock="{{ $item['current_stock'] }}"
                                    data-min="{{ $item['min_stock'] }}">
                                {{ $item['name'] }} ({{ $item['current_stock'] }} {{ $item['unit'] }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="grid-2">
                    <div class="field">
                        <label class="field-label">Quantity to Deduct<span class="field-req">*</span></label>
                        <input type="number" step="0.01" min="0.01" id="usageQtyInput" class="input" value="1" required>
                    </div>
                    <div class="field">
                        <label class="field-label">Linked Order</label>
                        <select id="usageOrderSelect" class="select">
                            <option value="">— None —</option>
                            @foreach($orders as $o)
                                <option value="{{ $o['id'] }}">{{ $o['id'] }} · {{ $o['customer_name'] }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="field">
                    <label class="field-label">Remarks</label>
                    <input type="text" id="usageRemarksInput" class="input" placeholder="e.g., Printer ink bottle refill">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('usageModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Review &amp; Confirm</button>
            </div>
        </form>
    </div>
</div>

{{-- Confirmation Popup Modal for Stock / Bottle Deduction --}}
<div class="modal-backdrop" id="confirmDeductModal">
    <div class="modal-card" style="max-width:440px;">
        <div class="modal-header">
            <div style="display:flex;align-items:center;gap:8px;">
                <span style="color:var(--holy-orange);"><x-icon name="alert" :size="18" /></span>
                <div class="card-title">Confirm Deduction</div>
            </div>
            <button class="btn-icon" onclick="closeModal('confirmDeductModal')"><x-icon name="close" :size="16" /></button>
        </div>
        <form method="POST" action="{{ route('inventory.usage.store') }}">
            @csrf
            <input type="hidden" name="material_id" id="cdMatId">
            <input type="hidden" name="quantity" id="cdQty">
            <input type="hidden" name="order_id" id="cdOrderId">
            <input type="hidden" name="remarks" id="cdRemarks">
            <div class="modal-body" style="gap:12px;">
                <p style="font-size:13.5px;color:var(--ink-700);">
                    Are you sure you want to deduct <strong id="cdSummaryQty"></strong> of <strong id="cdSummaryName"></strong>?
                </p>
                <div style="padding:12px 14px;border-radius:10px;background:var(--ink-50);border:1px solid var(--ink-100);display:flex;justify-content:space-between;font-size:13px;">
                    <span style="color:var(--ink-500);">Stock After Deduction</span>
                    <strong id="cdStockPreview"></strong>
                </div>
                <div id="cdLowAlert" class="alert-strip alert-warning" style="display:none;padding:9px 12px;font-size:12px;">
                    <div class="alert-strip-left">
                        <span class="alert-icon"><x-icon name="alert" :size="15" /></span>
                        <span>This deduction will put the material at or below its reorder level.</span>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('confirmDeductModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Confirm Deduction</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-backdrop" id="deliveryModal">
    <div class="modal-card">
        <div class="modal-header">
            <div class="card-title">Receive Stock Delivery</div>
            <button class="btn-icon" onclick="closeModal('deliveryModal')"><x-icon name="close" :size="16" /></button>
        </div>
        <form method="POST" action="{{ route('inventory.delivery.store') }}">
            @csrf
            <div class="modal-body">
                <div class="field">
                    <label class="field-label">Material<span class="field-req">*</span></label>
                    <select name="material_id" class="select" required>
                        @foreach($items as $item)
                            <option value="{{ $item['id'] }}">{{ $item['name'] }} ({{ $item['unit'] }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid-2">
                    <div class="field">
                        <label class="field-label">Quantity Received<span class="field-req">*</span></label>
                        <input type="number" step="0.01" min="0.01" name="quantity" class="input" required>
                    </div>
                    <div class="field">
                        <label class="field-label">Approved PO</label>
                        <select name="po_id" class="select">
                            <option value="">— Direct Delivery —</option>
                            @foreach($approvedPos as $po)
                                <option value="{{ $po['id'] }}">{{ $po['id'] }} · {{ $po['supplier_name'] }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="field">
                    <label class="field-label">Remarks</label>
                    <input type="text" name="remarks" class="input">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('deliveryModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Add Stock</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-backdrop" id="adjustModal">
    <div class="modal-card">
        <div class="modal-header">
            <div class="card-title">{{ $user->hasRole('owner') ? 'Adjust Stock' : 'Request Stock Adjustment' }}</div>
            <button class="btn-icon" onclick="closeModal('adjustModal')"><x-icon name="close" :size="16" /></button>
        </div>
        <form method="POST" action="{{ route('inventory.adjust') }}">
            @csrf
            <div class="modal-body">
                <div class="field">
                    <label class="field-label">Material<span class="field-req">*</span></label>
                    <select name="material_id" class="select" required>
                        @foreach($items as $item)
                            <option value="{{ $item['id'] }}">{{ $item['name'] }} ({{ $item['current_stock'] }} {{ $item['unit'] }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label class="field-label">Adjustment (+/-)<span class="field-req">*</span></label>
                    <input type="number" step="0.01" name="delta" class="input" placeholder="e.g., -2 or +5" required>
                </div>
                <div class="field">
                    <label class="field-label">Reason<span class="field-req">*</span></label>
                    <input type="text" name="reason" class="input" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('adjustModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Submit</button>
            </div>
        </form>
    </div>
</div>
@endif
@endif
@endpush

@push('scripts')
<script>
    function openConfirmDeduct(matId, matName, qty, unit, currentStock, minStock, orderId, remarks) {
        const q = parseFloat(qty) || 0;
        const after = Math.max(0, Math.round((currentStock - q) * 100) / 100);
        document.getElementById('cdMatId').value = matId;
        document.getElementById('cdQty').value = q;
        document.getElementById('cdOrderId').value = orderId || '';
        document.getElementById('cdRemarks').value = remarks || '';
        document.getElementById('cdSummaryQty').textContent = q + ' ' + unit;
        document.getElementById('cdSummaryName').textContent = matName;
        document.getElementById('cdStockPreview').textContent = currentStock + ' → ' + after + ' ' + unit;
        document.getElementById('cdLowAlert').style.display = after <= minStock ? 'flex' : 'none';
        closeModal('usageModal');
        openModal('confirmDeductModal');
    }

    function triggerUsageConfirm(e) {
        e.preventDefault();
        const sel = document.getElementById('usageMatSelect');
        const opt = sel.options[sel.selectedIndex];
        const qty = parseFloat(document.getElementById('usageQtyInput').value) || 0;
        if (qty <= 0) return false;
        openConfirmDeduct(
            sel.value,
            opt.dataset.name,
            qty,
            opt.dataset.unit,
            parseFloat(opt.dataset.stock),
            parseFloat(opt.dataset.min),
            document.getElementById('usageOrderSelect').value,
            document.getElementById('usageRemarksInput').value
        );
        return false;
    }
</script>
@endpush
