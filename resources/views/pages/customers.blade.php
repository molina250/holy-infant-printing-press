@extends('layouts.app')

@section('title', 'Customers')
@section('page_title', 'Customers')

@section('header_actions')
    @if($user->hasRole('cashier'))
        <button class="btn btn-primary" onclick="openModal('addCustomerModal')">
            <x-icon name="plus" :size="16" />
            <span>Add Customer</span>
        </button>
    @endif
@endsection

@section('content')
@if(empty($customers) && $search === '')
    <div class="card">
        <div class="card-body" style="text-align:center;padding:56px 20px;color:var(--ink-500);">
            <p style="margin-bottom:14px;">No customers yet.</p>
            @if($user->hasRole('cashier'))
                <button class="btn btn-sm btn-primary" onclick="openModal('addCustomerModal')">+ Add First Customer</button>
            @endif
        </div>
    </div>
@else
    <div class="grid-crm">
        <div class="card">
            <div class="card-body" style="padding:14px;display:flex;flex-direction:column;gap:10px;">
                <form method="GET" action="{{ route('customers') }}" class="search-box" style="width:100%;">
                    <x-icon name="search" :size="15" />
                    <input type="text" name="q" value="{{ $search }}" placeholder="Search customers...">
                </form>

                <div style="display:flex;flex-direction:column;gap:6px;">
                    @forelse($customers as $c)
                        <a href="{{ route('customers', ['selected' => $c['id'], 'q' => $search]) }}"
                           class="crm-item {{ $activeCustomer && $activeCustomer['id'] === $c['id'] ? 'active' : '' }}">
                            <div style="min-width:0;">
                                <div class="td-strong" style="font-size:13.5px;">{{ $c['name'] }}</div>
                                <div class="td-muted">{{ $c['phone'] ?: ($c['email'] ?: $c['channel']) }}</div>
                            </div>
                            <div style="text-align:right;flex-shrink:0;">
                                <x-status-chip :status="$c['channel']" :dot="false" />
                                <div class="td-muted" style="margin-top:3px;">{{ $c['order_count'] }} orders</div>
                            </div>
                        </a>
                    @empty
                        <div style="padding:24px;text-align:center;font-size:12.5px;color:var(--ink-400);">No matches found.</div>
                    @endforelse
                </div>
            </div>
        </div>

        @if($activeCustomer)
            @php
                $parts = preg_split('/\s+/', trim($activeCustomer['name'])) ?: [];
                $initials = strtoupper(substr($parts[0] ?? 'C', 0, 1) . (count($parts) > 1 ? substr($parts[count($parts)-1], 0, 1) : ''));
            @endphp
            <div class="card">
                <div class="card-body" style="display:flex;flex-direction:column;gap:18px;">
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;">
                        <div style="display:flex;align-items:center;gap:14px;">
                            <div style="width:46px;height:46px;border-radius:50%;background:var(--holy-orange);color:var(--white);font-family:var(--font-display);font-weight:700;font-size:16px;display:flex;align-items:center;justify-content:center;">
                                {{ $initials }}
                            </div>
                            <div>
                                <div style="font-family:var(--font-display);font-size:18px;font-weight:700;">{{ $activeCustomer['name'] }}</div>
                                <div class="td-muted">{{ $activeCustomer['id'] }} &middot; Added {{ $activeCustomer['created_at'] }}</div>
                            </div>
                        </div>
                        @if($user->hasRole('cashier'))
                            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                                <button type="button" class="btn btn-sm btn-secondary" onclick="openModal('editCustomerModal')">Edit</button>
                                <a href="{{ route('pos', ['customer' => $activeCustomer['id']]) }}" class="btn btn-sm btn-primary">+ New Order</a>
                                <form method="POST" action="{{ route('customers.delete', $activeCustomer['id']) }}" onsubmit="return confirm('Delete this customer?')">
                                    @csrf
                                    <button type="submit" class="btn-icon btn-icon-danger" title="Delete Customer">
                                        <x-icon name="trash" :size="15" />
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>

                    <div class="crm-info-grid">
                        <div style="padding:12px 14px;border-radius:10px;background:var(--ink-50);border:1px solid var(--ink-100);">
                            <div class="td-muted">Phone</div>
                            <div class="td-strong" style="margin-top:3px;">{{ $activeCustomer['phone'] ?: '—' }}</div>
                        </div>
                        <div style="padding:12px 14px;border-radius:10px;background:var(--ink-50);border:1px solid var(--ink-100);">
                            <div class="td-muted">Facebook / Email</div>
                            <div class="td-strong" style="margin-top:3px;word-break:break-word;">
                                {{ $activeCustomer['facebook_name'] ?: ($activeCustomer['email'] ?: '—') }}
                            </div>
                        </div>
                        <div style="padding:12px 14px;border-radius:10px;background:var(--ink-50);border:1px solid var(--ink-100);">
                            <div class="td-muted">Notes</div>
                            <div class="td-strong" style="margin-top:3px;">{{ $activeCustomer['notes'] ?: '—' }}</div>
                        </div>
                    </div>

                    <div>
                        <div style="font-family:var(--font-display);font-size:14px;font-weight:700;margin-bottom:10px;">
                            Order History ({{ $activeCustomer['order_count'] }} &middot; Total: ₱{{ number_format($activeCustomer['total_spent'], 2) }})
                        </div>
                        @if(empty($activeCustomer['history']))
                            <div style="padding:24px;text-align:center;color:var(--ink-400);border:1px solid var(--ink-100);border-radius:10px;">No orders yet.</div>
                        @else
                            <div class="table-wrap" style="border:1px solid var(--ink-100);border-radius:10px;">
                                <table class="data-table">
                                    <tbody>
                                        @foreach($activeCustomer['history'] as $h)
                                            <tr>
                                                <td class="td-id">{{ $h['id'] }}</td>
                                                <td class="td-muted">{{ $h['created_at'] }}</td>
                                                <td class="td-strong">{{ $h['service_name'] }} · {{ $h['size_specs'] }}</td>
                                                <td><x-status-chip :status="$h['job_status']" /></td>
                                                <td class="td-strong" style="text-align:right;">₱{{ number_format($h['total_amount'], 2) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @endif
    </div>
@endif
@endsection

@push('modals')
@if($user->hasRole('cashier'))
<div class="modal-backdrop" id="addCustomerModal">
    <div class="modal-card">
        <div class="modal-header">
            <div class="card-title">Add Customer</div>
            <button class="btn-icon" onclick="closeModal('addCustomerModal')"><x-icon name="close" :size="16" /></button>
        </div>
        <form method="POST" action="{{ route('customers.store') }}">
            @csrf
            <div class="modal-body">
                <div class="field">
                    <label class="field-label">Full Name / Organization<span class="field-req">*</span></label>
                    <input type="text" name="name" class="input" required>
                </div>
                <div class="grid-2">
                    <div class="field">
                        <label class="field-label">Phone</label>
                        <input type="text" name="phone" class="input">
                    </div>
                    <div class="field">
                        <label class="field-label">Channel<span class="field-req">*</span></label>
                        <select name="channel" class="select">
                            <option value="Walk-in">Walk-in</option>
                            <option value="Facebook">Facebook</option>
                            <option value="Phone">Phone</option>
                            <option value="Email">Email</option>
                        </select>
                    </div>
                </div>
                <div class="grid-2">
                    <div class="field">
                        <label class="field-label">Facebook Name</label>
                        <input type="text" name="facebook_name" class="input">
                    </div>
                    <div class="field">
                        <label class="field-label">Email</label>
                        <input type="email" name="email" class="input">
                    </div>
                </div>
                <div class="field">
                    <label class="field-label">Notes</label>
                    <textarea name="notes" class="textarea"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('addCustomerModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save</button>
            </div>
        </form>
    </div>
</div>

@if($activeCustomer)
<div class="modal-backdrop" id="editCustomerModal">
    <div class="modal-card">
        <div class="modal-header">
            <div class="card-title">Edit Customer</div>
            <button class="btn-icon" onclick="closeModal('editCustomerModal')"><x-icon name="close" :size="16" /></button>
        </div>
        <form method="POST" action="{{ route('customers.update', $activeCustomer['id']) }}">
            @csrf
            <div class="modal-body">
                <div class="field">
                    <label class="field-label">Full Name / Organization<span class="field-req">*</span></label>
                    <input type="text" name="name" value="{{ $activeCustomer['name'] }}" class="input" required>
                </div>
                <div class="grid-2">
                    <div class="field">
                        <label class="field-label">Phone</label>
                        <input type="text" name="phone" value="{{ $activeCustomer['phone'] }}" class="input">
                    </div>
                    <div class="field">
                        <label class="field-label">Channel<span class="field-req">*</span></label>
                        <select name="channel" class="select">
                            @foreach(['Walk-in', 'Facebook', 'Phone', 'Email'] as $ch)
                                <option value="{{ $ch }}" {{ $activeCustomer['channel'] === $ch ? 'selected' : '' }}>{{ $ch }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="grid-2">
                    <div class="field">
                        <label class="field-label">Facebook Name</label>
                        <input type="text" name="facebook_name" value="{{ $activeCustomer['facebook_name'] }}" class="input">
                    </div>
                    <div class="field">
                        <label class="field-label">Email</label>
                        <input type="email" name="email" value="{{ $activeCustomer['email'] }}" class="input">
                    </div>
                </div>
                <div class="field">
                    <label class="field-label">Notes</label>
                    <textarea name="notes" class="textarea">{{ $activeCustomer['notes'] }}</textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('editCustomerModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Update</button>
            </div>
        </form>
    </div>
</div>
@endif
@endif
@endpush
