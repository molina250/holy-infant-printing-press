@extends('layouts.app')

@section('title', 'Suppliers & Re-Supply')
@section('page_title', 'Suppliers & Re-Supply')

@section('header_actions')
    @if($user->hasRole('owner'))
        <button class="btn btn-secondary" onclick="openModal('addSupplierModal')">
            <x-icon name="plus" :size="15" />
            <span>Add Supplier</span>
        </button>
    @endif
    @if(! empty($suppliers) && ! empty($materials))
        <button class="btn btn-primary" onclick="openModal('poModal')">
            <x-icon name="file-text" :size="16" />
            <span>Request Re-Supply</span>
        </button>
    @endif
@endsection

@section('content')
<div class="card">
    <div class="card-header">
        <div class="card-title">Inventory Re-Supply Orders</div>
        <div style="display:flex;gap:6px;flex-wrap:wrap;">
            <x-status-chip status="Pending" />
            <x-status-chip status="Confirmed" />
            <x-status-chip status="Ready to Ship" />
            <x-status-chip status="Completed" />
        </div>
    </div>
    @if(empty($purchaseOrders))
        <div class="card-body" style="text-align:center;padding:44px 20px;color:var(--ink-500);">
            <p style="margin-bottom:12px;">No re-supply requests yet.</p>
            @if(! empty($suppliers) && ! empty($materials))
                <button class="btn btn-sm btn-primary" onclick="openModal('poModal')">+ Request Re-Supply</button>
            @elseif(empty($suppliers))
                <div class="td-muted">Add a supplier first before creating a re-supply request.</div>
            @else
                <div class="td-muted">Add inventory materials first before creating a re-supply request.</div>
            @endif
        </div>
    @else
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>PO #</th>
                        <th>Supplier</th>
                        <th>Material &amp; Qty</th>
                        <th>Requested By</th>
                        <th style="text-align:right;">Total Cost</th>
                        <th>Status</th>
                        <th style="text-align:right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($purchaseOrders as $po)
                        <tr>
                            <td class="td-id">{{ $po['id'] }}</td>
                            <td class="td-strong">{{ $po['supplier_name'] }}</td>
                            <td>
                                <div class="td-strong">{{ $po['items_summary'] }}</div>
                                @if(! empty($po['notes']))
                                    <div class="td-muted">{{ $po['notes'] }}</div>
                                @endif
                            </td>
                            <td>
                                <div>{{ $po['requested_by'] }}</div>
                                <div class="td-muted">{{ $po['created_at'] }}</div>
                            </td>
                            <td class="td-strong" style="text-align:right;">₱{{ number_format($po['total_cost'], 2) }}</td>
                            <td>
                                <x-status-chip :status="$po['status']" />
                                @if(! empty($po['auto_restocked']))
                                    <div class="td-muted" style="color:var(--success-800);margin-top:3px;">Stock added &check;</div>
                                @endif
                            </td>
                            <td style="text-align:right;white-space:nowrap;">
                                @if($user->hasRole('owner'))
                                    @if($po['status'] === 'Pending')
                                        <form method="POST" action="{{ route('po.status', $po['id']) }}" style="display:inline;">
                                            @csrf
                                            <input type="hidden" name="status" value="Confirmed">
                                            <button class="btn btn-sm btn-primary">Confirm</button>
                                        </form>
                                        <form method="POST" action="{{ route('po.status', $po['id']) }}" style="display:inline;">
                                            @csrf
                                            <input type="hidden" name="status" value="Declined">
                                            <button class="btn btn-sm btn-secondary">Decline</button>
                                        </form>
                                    @elseif($po['status'] === 'Confirmed')
                                        <form method="POST" action="{{ route('po.status', $po['id']) }}" style="display:inline;">
                                            @csrf
                                            <input type="hidden" name="status" value="Ready to Ship">
                                            <button class="btn btn-sm btn-secondary">Ready to Ship</button>
                                        </form>
                                        <form method="POST" action="{{ route('po.status', $po['id']) }}" style="display:inline;">
                                            @csrf
                                            <input type="hidden" name="status" value="Completed">
                                            <button class="btn btn-sm btn-primary">Complete &amp; Restock</button>
                                        </form>
                                    @elseif($po['status'] === 'Ready to Ship')
                                        <form method="POST" action="{{ route('po.status', $po['id']) }}" style="display:inline;">
                                            @csrf
                                            <input type="hidden" name="status" value="Completed">
                                            <button class="btn btn-sm btn-primary">Complete &amp; Restock</button>
                                        </form>
                                    @else
                                        <span class="td-muted">{{ $po['completed_at'] ?? '—' }}</span>
                                    @endif
                                @else
                                    @if($po['status'] === 'Pending')
                                        <span class="td-muted">Waiting for Admin</span>
                                    @elseif($po['status'] === 'Confirmed')
                                        <span class="td-muted">Ordered with Supplier</span>
                                    @elseif($po['status'] === 'Ready to Ship')
                                        <span class="td-muted">In Transit / Shipping</span>
                                    @elseif($po['status'] === 'Completed')
                                        <span style="font-size:12px;font-weight:600;color:var(--success-800);">Restocked &check;</span>
                                    @else
                                        <span class="td-muted">Declined</span>
                                    @endif
                                @endif
                            </td>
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
    </div>
    @if(empty($suppliers))
        <div class="card-body" style="text-align:center;padding:44px 20px;color:var(--ink-500);">
            <p style="margin-bottom:12px;">No suppliers registered yet.</p>
            @if($user->hasRole('owner'))
                <button class="btn btn-sm btn-primary" onclick="openModal('addSupplierModal')">+ Add Supplier</button>
            @endif
        </div>
    @else
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Supplier</th>
                        <th>Contact Person</th>
                        <th>Phone</th>
                        <th>Address</th>
                        <th>Materials</th>
                        @if($user->hasRole('owner'))<th style="text-align:right;">Action</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @foreach($suppliers as $s)
                        <tr>
                            <td class="td-strong">{{ $s['name'] }}</td>
                            <td>{{ $s['contact_person'] }}</td>
                            <td class="td-id">{{ $s['phone'] }}</td>
                            <td>{{ $s['address'] }}</td>
                            <td>{{ $s['materials'] ?: '—' }}</td>
                            @if($user->hasRole('owner'))
                                <td style="text-align:right;">
                                    <form method="POST" action="{{ route('suppliers.delete', $s['id']) }}" onsubmit="return confirm('Delete supplier?')">
                                        @csrf
                                        <button type="submit" class="btn-icon btn-icon-danger"><x-icon name="trash" :size="15" /></button>
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection

@push('modals')
@if($user->hasRole('owner'))
<div class="modal-backdrop" id="addSupplierModal">
    <div class="modal-card">
        <div class="modal-header">
            <div class="card-title">Add Supplier</div>
            <button class="btn-icon" onclick="closeModal('addSupplierModal')"><x-icon name="close" :size="16" /></button>
        </div>
        <form method="POST" action="{{ route('suppliers.store') }}">
            @csrf
            <div class="modal-body">
                <div class="field">
                    <label class="field-label">Supplier Name<span class="field-req">*</span></label>
                    <input type="text" name="name" class="input" required>
                </div>
                <div class="grid-2">
                    <div class="field">
                        <label class="field-label">Contact Person<span class="field-req">*</span></label>
                        <input type="text" name="contact_person" class="input" required>
                    </div>
                    <div class="field">
                        <label class="field-label">Phone<span class="field-req">*</span></label>
                        <input type="text" name="phone" class="input" required>
                    </div>
                </div>
                <div class="field">
                    <label class="field-label">Address<span class="field-req">*</span></label>
                    <input type="text" name="address" class="input" required>
                </div>
                <div class="field">
                    <label class="field-label">Materials Supplied</label>
                    <input type="text" name="materials" class="input" placeholder="Paper, Inks, Tarpaulin...">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('addSupplierModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save</button>
            </div>
        </form>
    </div>
</div>
@endif

@if(! empty($suppliers) && ! empty($materials))
<div class="modal-backdrop" id="poModal">
    <div class="modal-card">
        <div class="modal-header">
            <div class="card-title">Request Inventory Re-Supply</div>
            <button class="btn-icon" onclick="closeModal('poModal')"><x-icon name="close" :size="16" /></button>
        </div>
        <form method="POST" action="{{ route('po.store') }}">
            @csrf
            <div class="modal-body">
                <div class="field">
                    <label class="field-label">Supplier<span class="field-req">*</span></label>
                    <select name="supplier_id" class="select" required>
                        @foreach($suppliers as $s)
                            <option value="{{ $s['id'] }}">{{ $s['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label class="field-label">Inventory Material<span class="field-req">*</span></label>
                    <select name="material_id" id="poMaterialSelect" class="select" onchange="estimatePoCost()" required>
                        @foreach($materials as $m)
                            <option value="{{ $m['id'] }}" data-cost="{{ $m['unit_cost'] }}" data-unit="{{ $m['unit'] }}">
                                {{ $m['name'] }} (Stock: {{ $m['current_stock'] }} {{ $m['unit'] }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="grid-2">
                    <div class="field">
                        <label class="field-label">Quantity<span class="field-req">*</span></label>
                        <input type="number" step="0.01" min="0.01" name="quantity" id="poQtyInput" class="input" value="10" oninput="estimatePoCost()" required>
                    </div>
                    <div class="field">
                        <label class="field-label">Total Cost (₱)<span class="field-req">*</span></label>
                        <input type="number" step="0.01" min="0" name="total_cost" id="poCostInput" class="input" required>
                    </div>
                </div>
                <div class="field">
                    <label class="field-label">Notes</label>
                    <input type="text" name="notes" class="input" placeholder="Optional delivery or urgency note">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('poModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Submit Request</button>
            </div>
        </form>
    </div>
</div>
@endif
@endpush

@push('scripts')
<script>
    function estimatePoCost() {
        const sel = document.getElementById('poMaterialSelect');
        const qtyEl = document.getElementById('poQtyInput');
        const costEl = document.getElementById('poCostInput');
        if (!sel || !qtyEl || !costEl) return;
        const unitCost = parseFloat(sel.options[sel.selectedIndex]?.dataset.cost || 0);
        const qty = parseFloat(qtyEl.value || 0);
        costEl.value = (unitCost * qty).toFixed(2);
    }
    estimatePoCost();
</script>
@endpush
