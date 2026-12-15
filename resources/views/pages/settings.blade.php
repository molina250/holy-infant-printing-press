@extends('layouts.app')

@section('title', 'Settings')
@section('page_title', 'Settings')

@section('header_actions')
    <button class="btn btn-secondary" onclick="openModal('addServiceModal')">
        <x-icon name="tag" :size="15" />
        <span>Add Service</span>
    </button>
    <button class="btn btn-primary" onclick="openModal('addAccountModal')">
        <x-icon name="plus" :size="16" />
        <span>Add Employee</span>
    </button>
@endsection

@section('content')
<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <div class="card-title">Discount Card Setting</div>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('settings.discount.update') }}" style="display:flex;align-items:flex-end;gap:12px;flex-wrap:wrap;">
                @csrf
                <div class="field" style="max-width:220px;width:100%;">
                    <label class="field-label">Discount Card Rate (%)</label>
                    <input type="number" step="0.5" min="0" max="100" name="discount_card_percent" value="{{ $discountCardPercent }}" class="input" required>
                </div>
                <button type="submit" class="btn btn-primary">Save Rate</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div class="card-title">Local Database Backup</div>
        </div>
        <div class="card-body" style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
            <div style="font-size:13px;color:var(--ink-600);">
                Download a complete <strong>.sql</strong> backup copy of all shop records to this computer.
            </div>
            <a href="{{ route('settings.backup') }}" class="btn btn-secondary">
                <x-icon name="download" :size="15" />
                <span>Download Backup (.sql)</span>
            </a>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div class="card-title">Employee Accounts</div>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Contact</th>
                    <th>Status</th>
                    <th style="text-align:right;">Action</th>
                </tr>
            </thead>
            <tbody>
                @foreach($users as $u)
                    <tr>
                        <td class="td-strong">{{ $u->name }}</td>
                        <td>{{ $u->email }}</td>
                        <td><x-status-chip :status="$u->roleShort()" :dot="false" /></td>
                        <td class="td-muted">{{ $u->contact_number ?: '—' }}</td>
                        <td><x-status-chip :status="$u->is_active ? 'Active' : 'Inactive'" /></td>
                        <td style="text-align:right;">
                            @if($u->id !== auth()->id())
                                <form method="POST" action="{{ route('settings.users.toggle', $u->id) }}" style="display:inline;">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-secondary">{{ $u->is_active ? 'Deactivate' : 'Activate' }}</button>
                                </form>
                            @else
                                <span class="td-muted">Current</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <div class="card-title">Service Price List</div>
            <button class="btn btn-sm btn-secondary" onclick="openModal('addServiceModal')">+ Add</button>
        </div>
        @if(empty($services))
            <div class="card-body" style="text-align:center;padding:36px 20px;color:var(--ink-400);">No services configured yet.</div>
        @else
            <div class="table-wrap" style="max-height:430px;overflow-y:auto;">
                <table class="data-table">
                    <tbody>
                        @foreach($services as $s)
                            <tr>
                                <td>
                                    <div class="td-strong">{{ $s['name'] }}</div>
                                    <div class="td-muted">{{ $s['category'] }} &middot; {{ $s['unit'] }}</div>
                                </td>
                                <td style="text-align:right;">
                                    <div class="td-strong">B&amp;W ₱{{ number_format($s['base_price'], 2) }}</div>
                                    <div class="td-muted">Color ₱{{ number_format($s['colored_price'] ?? $s['base_price'], 2) }}</div>
                                </td>
                                <td style="text-align:right;white-space:nowrap;">
                                    <button type="button" class="btn-icon btn-icon-orange"
                                            onclick="openEditService('{{ $s['id'] }}', '{{ addslashes($s['name']) }}', '{{ $s['base_price'] }}', '{{ $s['colored_price'] ?? $s['base_price'] }}', '{{ addslashes($s['unit']) }}')">
                                        <x-icon name="edit" :size="15" />
                                    </button>
                                    <form method="POST" action="{{ route('settings.services.delete', $s['id']) }}" style="display:inline;" onsubmit="return confirm('Delete service?')">
                                        @csrf
                                        <button type="submit" class="btn-icon btn-icon-danger"><x-icon name="trash" :size="15" /></button>
                                    </form>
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
            <div class="card-title">Material Price List</div>
        </div>
        @if(empty($materials))
            <div class="card-body" style="text-align:center;padding:30px 20px;color:var(--ink-400);">No materials in inventory yet. Once Inventory Personnel adds materials, you can set their prices here.</div>
        @else
            <div class="table-wrap" style="max-height:430px;overflow-y:auto;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Material</th>
                            <th>Category</th>
                            <th>Stock</th>
                            <th style="text-align:right;">Price / Unit</th>
                            <th style="text-align:right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($materials as $m)
                            <tr>
                                <td class="td-strong">{{ $m['name'] }}</td>
                                <td class="td-muted">{{ $m['category'] }}</td>
                                <td class="td-muted">{{ $m['current_stock'] }} {{ $m['unit'] }}</td>
                                <td class="td-strong" style="text-align:right;">₱{{ number_format($m['unit_cost'], 2) }} / {{ $m['unit'] }}</td>
                                <td style="text-align:right;">
                                    <button type="button" class="btn-icon btn-icon-orange"
                                            title="Set Material Price"
                                            onclick="openEditMaterialPrice('{{ $m['id'] }}', '{{ addslashes($m['name']) }}', '{{ $m['unit_cost'] }}', '{{ addslashes($m['unit']) }}')">
                                        <x-icon name="edit" :size="15" />
                                    </button>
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
            <div class="card-title">Finishing &amp; Rush Add-ons</div>
            <button class="btn btn-sm btn-secondary" onclick="openModal('addAddonModal')">+ Add Add-on</button>
        </div>
        @if(empty($addons))
            <div class="card-body" style="text-align:center;padding:30px 20px;color:var(--ink-400);">No finishing or rush add-ons configured yet.</div>
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Add-on Name</th>
                            <th>Charge Type</th>
                            <th style="text-align:right;">Price</th>
                            <th style="text-align:right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($addons as $a)
                            <tr>
                                <td class="td-strong">{{ $a['name'] }}</td>
                                <td class="td-muted">{{ $a['charge_type'] === 'per_unit' ? 'Per Unit / Copy' : 'Flat Fee' }}</td>
                                <td class="td-strong" style="text-align:right;">₱{{ number_format($a['price'], 2) }}</td>
                                <td style="text-align:right;">
                                    <form method="POST" action="{{ route('settings.addons.delete', $a['id']) }}" style="display:inline;" onsubmit="return confirm('Delete add-on?')">
                                        @csrf
                                        <button type="submit" class="btn-icon btn-icon-danger"><x-icon name="trash" :size="15" /></button>
                                    </form>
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
            <div class="card-title">Audit Logs</div>
        </div>
        @if(empty($auditLogs))
            <div class="card-body" style="text-align:center;padding:36px 20px;color:var(--ink-400);">No activity logged yet.</div>
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <tbody>
                        @foreach($auditLogs as $log)
                            <tr>
                                <td>
                                    <div class="td-strong">{{ $log['user'] }}</div>
                                    <div class="td-muted">{{ $log['time'] }}</div>
                                </td>
                                <td>
                                    <div class="td-strong" style="font-size:12.5px;">{{ $log['action'] }}</div>
                                    <div class="td-muted">{{ $log['target'] }}</div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection

@push('modals')
<div class="modal-backdrop" id="addAddonModal">
    <div class="modal-card" style="max-width:440px;">
        <div class="modal-header">
            <div class="card-title">Add Finishing / Rush Add-on</div>
            <button class="btn-icon" onclick="closeModal('addAddonModal')"><x-icon name="close" :size="16" /></button>
        </div>
        <form method="POST" action="{{ route('settings.addons.store') }}">
            @csrf
            <div class="modal-body">
                <div class="field">
                    <label class="field-label">Add-on Name<span class="field-req">*</span></label>
                    <input type="text" name="name" class="input" placeholder="e.g., Eyelets, Lamination, Binding, Same-Day Rush" required>
                </div>
                <div class="grid-2">
                    <div class="field">
                        <label class="field-label">Price (₱)<span class="field-req">*</span></label>
                        <input type="number" step="0.01" min="0" name="price" class="input" placeholder="50.00" required>
                    </div>
                    <div class="field">
                        <label class="field-label">Charge Type<span class="field-req">*</span></label>
                        <select name="charge_type" class="select">
                            <option value="flat">Flat Fee (per item)</option>
                            <option value="per_unit">Per Unit / Copy</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('addAddonModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Add-on</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-backdrop" id="addAccountModal">
    <div class="modal-card">
        <div class="modal-header">
            <div class="card-title">Add Employee Account</div>
            <button class="btn-icon" onclick="closeModal('addAccountModal')"><x-icon name="close" :size="16" /></button>
        </div>
        <form method="POST" action="{{ route('settings.users.store') }}">
            @csrf
            <div class="modal-body">
                <div class="field">
                    <label class="field-label">Full Name<span class="field-req">*</span></label>
                    <input type="text" name="name" class="input" required>
                </div>
                <div class="grid-2">
                    <div class="field">
                        <label class="field-label">Email<span class="field-req">*</span></label>
                        <input type="email" name="email" class="input" required>
                    </div>
                    <div class="field">
                        <label class="field-label">Role<span class="field-req">*</span></label>
                        <select name="role" class="select" required>
                            <option value="cashier">Cashier / Manager</option>
                            <option value="staff">Staff</option>
                            <option value="inventory">Inventory Personnel</option>
                            <option value="owner">Admin / Owner</option>
                        </select>
                    </div>
                </div>
                <div class="grid-2">
                    <div class="field">
                        <label class="field-label">Contact Number</label>
                        <input type="text" name="contact_number" class="input">
                    </div>
                    <div class="field">
                        <label class="field-label">Password<span class="field-req">*</span></label>
                        <input type="password" name="password" class="input" minlength="6" required>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('addAccountModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Create</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-backdrop" id="addServiceModal">
    <div class="modal-card">
        <div class="modal-header">
            <div class="card-title">Add Printing Service</div>
            <button class="btn-icon" onclick="closeModal('addServiceModal')"><x-icon name="close" :size="16" /></button>
        </div>
        <form method="POST" action="{{ route('settings.services.store') }}">
            @csrf
            <div class="modal-body">
                <div class="field">
                    <label class="field-label">Service Name<span class="field-req">*</span></label>
                    <input type="text" name="name" class="input" placeholder="e.g., Tarpaulin Printing 10oz" required>
                </div>
                <div class="grid-2">
                    <div class="field">
                        <label class="field-label">Category<span class="field-req">*</span></label>
                        <input type="text" name="category" class="input" placeholder="Large Format, Digital, Offset" required>
                    </div>
                    <div class="field">
                        <label class="field-label">Unit<span class="field-req">*</span></label>
                        <input type="text" name="unit" class="input" placeholder="sq.ft, 100 pcs, pad" required>
                    </div>
                </div>
                <div class="grid-2">
                    <div class="field">
                        <label class="field-label">B&amp;W Base Price (₱)<span class="field-req">*</span></label>
                        <input type="number" step="0.01" min="0" name="base_price" class="input" required>
                    </div>
                    <div class="field">
                        <label class="field-label">Colored Price (₱)<span class="field-req">*</span></label>
                        <input type="number" step="0.01" min="0" name="colored_price" class="input" required>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('addServiceModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-backdrop" id="editServiceModal">
    <div class="modal-card" style="max-width:420px;">
        <div class="modal-header">
            <div class="card-title" id="editSvcTitle">Edit Service</div>
            <button class="btn-icon" onclick="closeModal('editServiceModal')"><x-icon name="close" :size="16" /></button>
        </div>
        <form method="POST" id="editSvcForm">
            @csrf
            <div class="modal-body">
                <div class="field">
                    <label class="field-label">Unit<span class="field-req">*</span></label>
                    <input type="text" name="unit" id="editSvcUnit" class="input" required>
                </div>
                <div class="grid-2">
                    <div class="field">
                        <label class="field-label">B&amp;W Price (₱)<span class="field-req">*</span></label>
                        <input type="number" step="0.01" min="0" name="base_price" id="editSvcPrice" class="input" required>
                    </div>
                    <div class="field">
                        <label class="field-label">Colored Price (₱)<span class="field-req">*</span></label>
                        <input type="number" step="0.01" min="0" name="colored_price" id="editSvcColorPrice" class="input" required>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('editServiceModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Update</button>
            </div>
        </form>
    </div>
</div>
<div class="modal-backdrop" id="editMaterialPriceModal">
    <div class="modal-card" style="max-width:420px;">
        <div class="modal-header">
            <div class="card-title" id="editMatTitle">Set Material Price</div>
            <button type="button" class="btn-icon" onclick="closeModal('editMaterialPriceModal')"><x-icon name="close" :size="16" /></button>
        </div>
        <form method="POST" id="editMatForm">
            @csrf
            <div class="modal-body">
                <div class="field">
                    <label class="field-label">Price per <span id="editMatUnit">unit</span> (₱)<span class="field-req">*</span></label>
                    <input type="number" step="0.01" min="0" name="unit_cost" id="editMatPrice" class="input" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('editMaterialPriceModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Price</button>
            </div>
        </form>
    </div>
</div>
@endpush

@push('scripts')
<script>
    function openEditService(id, name, price, colorPrice, unit) {
        document.getElementById('editSvcTitle').textContent = 'Edit · ' + name;
        document.getElementById('editSvcForm').action = '/settings/services/' + id + '/update';
        document.getElementById('editSvcPrice').value = price;
        document.getElementById('editSvcColorPrice').value = colorPrice;
        document.getElementById('editSvcUnit').value = unit;
        openModal('editServiceModal');
    }

    function openEditMaterialPrice(id, name, price, unit) {
        document.getElementById('editMatTitle').textContent = 'Set Price · ' + name;
        document.getElementById('editMatForm').action = '/settings/materials/' + id + '/price';
        document.getElementById('editMatUnit').textContent = unit || 'unit';
        document.getElementById('editMatPrice').value = price;
        openModal('editMaterialPriceModal');
    }
</script>
@endpush
