@extends('layouts.app')

@section('title', 'POS & Quotation')
@section('page_title', 'POS & Quotation')

@section('content')
<form method="POST" action="{{ route('orders.store') }}" id="posForm">
    @csrf
    <input type="hidden" name="print_receipt" id="printReceiptInput" value="1">
    <input type="hidden" name="cart_items" id="cartItemsInput" value="">
    <div class="grid-pos">
        {{-- Left: Order & Service Entry --}}
        <div class="card">
            <div class="card-body" style="display:flex;flex-direction:column;gap:20px;">
                <div>
                    <h2 style="font-family:var(--font-display);font-size:14.5px;font-weight:700;margin-bottom:12px;">1. Customer (Optional)</h2>
                    @php
                        $preCust = $preselectCustomer ? collect($customers)->firstWhere('id', $preselectCustomer) : null;
                    @endphp
                    <input type="hidden" name="customer_id" value="{{ $preCust['id'] ?? '' }}">
                    <div class="grid-2">
                        <div class="field">
                            <label class="field-label">Customer Name</label>
                            <input type="text" name="customer_name" id="custName" value="{{ old('customer_name', $preCust['name'] ?? '') }}" class="input" placeholder="Optional">
                        </div>
                        <div class="field">
                            <label class="field-label">Channel<span class="field-req">*</span></label>
                            <select name="channel" id="custChannel" class="select">
                                @foreach(['Walk-in', 'Facebook', 'Phone', 'Email'] as $ch)
                                    <option value="{{ $ch }}" {{ old('channel', $preCust['channel'] ?? 'Walk-in') === $ch ? 'selected' : '' }}>{{ $ch }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="grid-2" style="margin-top:12px;">
                        <div class="field">
                            <label class="field-label">Contact Number<span class="field-req" id="phoneReqStar" style="display:{{ old('keypad_phone') ? 'inline' : 'none' }};">*</span></label>
                            <input type="text" name="customer_phone" id="custPhone" value="{{ old('customer_phone', $preCust['phone'] ?? '') }}" class="input" placeholder="09XX-XXX-XXXX" {{ old('keypad_phone') ? 'required' : '' }}>
                        </div>
                        <div class="field">
                            <label class="field-label">Email</label>
                            <input type="email" name="customer_email" id="custEmail" value="{{ old('customer_email', $preCust['email'] ?? '') }}" class="input" placeholder="Optional">
                        </div>
                    </div>
                    <label style="display:inline-flex;align-items:center;gap:8px;margin-top:10px;font-size:13px;color:var(--ink-700);cursor:pointer;">
                        <input type="checkbox" name="keypad_phone" value="1" id="keypadCheck" onchange="toggleKeypadReq()" {{ old('keypad_phone') ? 'checked' : '' }} style="width:16px;height:16px;accent-color:var(--holy-orange);">
                        <span>Customer uses a keypad phone (Contact number required)</span>
                    </label>
                </div>

                <div style="border-top:1px solid var(--ink-100);padding-top:18px;">
                    <h2 style="font-family:var(--font-display);font-size:14.5px;font-weight:700;margin-bottom:12px;">2. Print Item &amp; Quotation</h2>

                    @if(empty($services))
                        <div class="alert-strip alert-warning" style="margin-bottom:12px;">
                            <div class="alert-strip-left">
                                <span class="alert-icon"><x-icon name="alert" :size="17" /></span>
                                <span>No printing services configured yet. Ask the Admin / Owner to add services in Settings.</span>
                            </div>
                        </div>
                    @endif

                    <div class="grid-2" style="margin-bottom:12px;">
                        <div class="field">
                            <label class="field-label">Printing Service<span class="field-req">*</span></label>
                            <select name="service_id" id="svcSelect" class="select" onchange="onServiceChange()" required>
                                <option value="">— Select Service —</option>
                                @foreach($services as $s)
                                    <option value="{{ $s['id'] }}"
                                            data-name="{{ $s['name'] }}"
                                            data-category="{{ $s['category'] ?? '' }}"
                                            data-bw="{{ $s['base_price'] }}"
                                            data-colored="{{ $s['colored_price'] ?? $s['base_price'] }}"
                                            data-unit="{{ $s['unit'] }}"
                                            {{ old('service_id') === $s['id'] ? 'selected' : '' }}>
                                        {{ $s['name'] }} (B&amp;W ₱{{ number_format($s['base_price'], 2) }} / Color ₱{{ number_format($s['colored_price'] ?? $s['base_price'], 2) }} per {{ $s['unit'] }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="field">
                            <label class="field-label">Color Mode<span class="field-req">*</span></label>
                            <select name="color_mode" id="colorSelect" class="select" onchange="recalcPos()">
                                <option value="bw" {{ old('color_mode', 'bw') === 'bw' ? 'selected' : '' }}>Black &amp; White</option>
                                <option value="colored" {{ old('color_mode') === 'colored' ? 'selected' : '' }}>Colored</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid-2" style="margin-bottom:12px;">
                        <div class="field">
                            <label class="field-label">Material Type</label>
                            <select name="material_id" id="matSelect" class="select" onchange="onMaterialChange()">
                                <option value="" data-cost="0" data-unit="">— None (Included in Service Rate) —</option>
                                @foreach($inventory as $mat)
                                    <option value="{{ $mat['id'] }}"
                                            data-name="{{ $mat['name'] }}"
                                            data-cost="{{ $mat['unit_cost'] }}"
                                            data-unit="{{ $mat['unit'] }}"
                                            data-stock="{{ $mat['current_stock'] }}"
                                            {{ old('material_id') === $mat['id'] ? 'selected' : '' }}>
                                        {{ $mat['name'] }} — ₱{{ number_format($mat['unit_cost'], 2) }}/{{ $mat['unit'] }} ({{ $mat['current_stock'] <= 0 ? 'Out of Stock' : 'Stock: ' . $mat['current_stock'] }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="field">
                            <label class="field-label">Size / Format<span class="field-req">*</span></label>
                            <select name="size_specs" id="sizeSelect" class="select" onchange="toggleCustomSize()" required>
                                @foreach(['A4', 'Short / Letter (8.5×11)', 'Long / Legal (8.5×13)', 'A3', 'A5', '2×3 ft', '3×5 ft', '4×8 ft', '3.5×2 in (Calling Card)', '5×7 in (Invitation)', 'Custom'] as $sz)
                                    <option value="{{ $sz }}" {{ old('size_specs', 'A4') === $sz ? 'selected' : '' }}>{{ $sz }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="field" id="customSizeWrap" style="display:none;margin-bottom:12px;">
                        <label class="field-label">Custom Size<span class="field-req">*</span></label>
                        <input type="text" name="custom_size" id="customSizeInput" value="{{ old('custom_size') }}" class="input" placeholder="e.g., 6×10 ft">
                    </div>

                    {{-- Large-Format Width × Height Auto-Calculator (auto-shows for sq.ft / Large Format services) --}}
                    <div id="areaCalcWrap" style="display:none;margin-bottom:12px;padding:12px;border-radius:10px;background:var(--holy-orange-50);border:1px solid var(--holy-orange-200);">
                        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                            <span style="font-size:12px;font-weight:700;color:var(--holy-orange-700);">Tarpaulin / Area Auto-Calculator</span>
                            <span id="areaCalcResult" style="font-size:12px;font-weight:700;color:var(--ink-900);">0 sq.ft</span>
                        </div>
                        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px;">
                            <div class="field">
                                <label class="field-label" style="font-size:11.5px;">Width (ft)</label>
                                <input type="number" step="0.1" min="0" id="areaWidth" class="input" placeholder="3" oninput="calcAreaQty()">
                            </div>
                            <div class="field">
                                <label class="field-label" style="font-size:11.5px;">Height (ft)</label>
                                <input type="number" step="0.1" min="0" id="areaHeight" class="input" placeholder="5" oninput="calcAreaQty()">
                            </div>
                            <div class="field">
                                <label class="field-label" style="font-size:11.5px;">Copies</label>
                                <input type="number" step="1" min="1" id="areaCopies" value="1" class="input" oninput="calcAreaQty()">
                            </div>
                        </div>
                    </div>

                    <div class="grid-2" style="margin-bottom:12px;">
                        <div class="field">
                            <label class="field-label">Print Quantity<span class="field-req">*</span></label>
                            <input type="number" step="0.01" min="1" name="quantity" id="qtyInput" value="{{ old('quantity', 1) }}" class="input" oninput="onQtyChange()" required>
                        </div>
                        <div class="field">
                            <label class="field-label">Material Qty Used <span id="matUnitLabel" style="color:var(--ink-400);font-weight:500;"></span></label>
                            <input type="number" step="0.01" min="0" name="material_qty" id="matQtyInput" value="{{ old('material_qty', 0) }}" class="input" oninput="recalcPos()">
                            <span id="matStockWarn" style="display:none;font-size:12px;font-weight:600;color:var(--danger-700);margin-top:4px;"></span>
                        </div>
                    </div>

                    <div class="field" style="margin-bottom:12px;">
                        <label class="field-label">Finishing / Rush Add-on</label>
                        <select name="addon_id" id="addonSelect" class="select" onchange="recalcPos()">
                            <option value="" data-name="" data-price="0" data-type="flat">— None —</option>
                            @foreach($addons as $ad)
                                <option value="{{ $ad['id'] }}"
                                        data-name="{{ $ad['name'] }}"
                                        data-price="{{ $ad['price'] }}"
                                        data-type="{{ $ad['charge_type'] }}"
                                        {{ old('addon_id') === $ad['id'] ? 'selected' : '' }}>
                                    {{ $ad['name'] }} — ₱{{ number_format($ad['price'], 2) }} ({{ $ad['charge_type'] === 'per_unit' ? 'per unit' : 'flat fee' }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid-2" style="margin-bottom:12px;">
                        <div class="field">
                            <label class="field-label">File Name (for Production Staff)</label>
                            <input type="text" name="file_name" id="fileNameInput" value="{{ old('file_name') }}" class="input" placeholder="e.g., birthday_tarp_final.pdf">
                        </div>
                        <div class="field">
                            <label class="field-label">File Sent Via</label>
                            <select name="file_source" id="fileSourceSelect" class="select">
                                <option value="">— Select Source —</option>
                                @foreach(['Facebook Messenger', 'Email', 'Bluetooth', 'USB / Flash Drive'] as $src)
                                    <option value="{{ $src }}" {{ old('file_source') === $src ? 'selected' : '' }}>{{ $src }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid-2">
                        <div class="field">
                            <label class="field-label">Finishing / Design Notes</label>
                            <input type="text" name="design_notes" id="designNotesInput" value="{{ old('design_notes') }}" class="input" placeholder="Eyelets, lamination, cutting...">
                        </div>
                        <div class="field">
                            <label class="field-label">Target Pickup Date</label>
                            <input type="date" name="pickup_date" value="{{ old('pickup_date') }}" class="input">
                        </div>
                    </div>

                    <div style="display:flex;justify-content:flex-end;margin-top:12px;">
                        <button type="button" class="btn btn-secondary btn-sm" onclick="addCurrentItemToCart()">
                            <x-icon name="plus" :size="15" />
                            <span>Add Item to Cart</span>
                        </button>
                    </div>

                    {{-- Multi-Item Order Cart --}}
                    <div id="cartSection" style="display:none;margin-top:14px;border:1px solid var(--ink-200);border-radius:10px;overflow:hidden;">
                        <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 12px;background:var(--ink-50);border-bottom:1px solid var(--ink-200);">
                            <strong style="font-size:12.5px;color:var(--ink-800);">Order Cart (<span id="cartCount">0</span> items)</strong>
                            <button type="button" class="btn btn-sm btn-ghost" style="color:var(--danger-700);padding:2px 8px;" onclick="clearCart()">Clear</button>
                        </div>
                        <div id="cartList" style="display:flex;flex-direction:column;"></div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Right: Bill & Payment --}}
        <div class="card">
            <div class="card-header">
                <div style="display:flex;align-items:center;gap:8px;">
                    <span style="color:var(--holy-orange);"><x-icon name="pos-receipt" :size="18" /></span>
                    <span class="card-title">Bill &amp; Payment</span>
                </div>
            </div>
            <div class="card-body" style="display:flex;flex-direction:column;gap:14px;">
                <div style="display:flex;flex-direction:column;gap:6px;font-size:13px;">
                    <div style="display:flex;justify-content:space-between;">
                        <span style="color:var(--ink-500);" id="posServiceLabel">Service Cost (<span id="posRateText">₱0.00</span> × <span id="posQtyText">1</span>)</span>
                        <strong id="posServiceCost">₱0.00</strong>
                    </div>
                    <div style="display:flex;justify-content:space-between;">
                        <span style="color:var(--ink-500);">Material Cost</span>
                        <strong id="posMaterialCost">₱0.00</strong>
                    </div>
                    <div id="posAddonRow" style="display:none;justify-content:space-between;">
                        <span style="color:var(--ink-500);">Finishing / Rush Add-on</span>
                        <strong id="posAddonCost">₱0.00</strong>
                    </div>
                    <div style="display:flex;justify-content:space-between;padding-top:4px;border-top:1px dashed var(--ink-100);">
                        <span style="color:var(--ink-600);font-weight:600;">Subtotal</span>
                        <strong id="posSubtotal">₱0.00</strong>
                    </div>
                </div>

                <div class="field">
                    <label class="field-label">Discount</label>
                    <select name="discount_type" id="discountSelect" class="select" onchange="recalcPos()">
                        <option value="none" {{ old('discount_type', 'none') === 'none' ? 'selected' : '' }}>None</option>
                        <option value="discount_card" {{ old('discount_type') === 'discount_card' ? 'selected' : '' }}>Discount Card ({{ $discountCardPercent }}% off)</option>
                    </select>
                </div>

                <div id="posDiscountRow" style="display:none;justify-content:space-between;font-size:13px;color:var(--success-800);">
                    <span>Discount Card ({{ $discountCardPercent }}%)</span>
                    <strong id="posDiscountAmt">−₱0.00</strong>
                </div>

                <div style="display:flex;justify-content:space-between;align-items:center;padding:12px 0;border-top:1px solid var(--ink-100);border-bottom:1px solid var(--ink-100);">
                    <span style="font-weight:700;">Total Due</span>
                    <span id="posTotal" style="font-family:var(--font-display);font-size:22px;font-weight:800;color:var(--holy-orange);">₱0.00</span>
                </div>

                <div class="field">
                    <label class="field-label">Payment Method</label>
                    <input type="hidden" name="payment_method" id="payMethodInput" value="{{ old('payment_method', 'Cash') }}">
                    <div class="pay-methods" id="payMethods">
                        @foreach(['Cash', 'GCash', 'Maya', 'MariBank', 'GoTyme'] as $pm)
                            <button type="button" class="pay-pill {{ old('payment_method', 'Cash') === $pm ? 'active' : '' }}" onclick="selectPayMethod(this, '{{ $pm }}')">{{ $pm }}</button>
                        @endforeach
                    </div>
                </div>

                <div class="field" id="refField" style="display:{{ old('payment_method', 'Cash') === 'Cash' ? 'none' : 'flex' }};">
                    <label class="field-label">Reference No.<span class="field-req">*</span></label>
                    <input type="text" name="reference_number" id="refInput" value="{{ old('reference_number') }}" class="input" placeholder="E-wallet reference number">
                </div>

                <div class="field">
                    <label class="field-label">Amount Paid (₱)</label>
                    <input type="number" step="0.01" min="0" name="amount_paid" id="paidInput" value="{{ old('amount_paid', 0) }}" class="input" oninput="recalcPos()">
                    <span class="field-helper" id="posBalanceText">Balance: ₱0.00</span>
                </div>

                <button type="button" class="btn btn-primary btn-lg" style="width:100%;" onclick="askPrintReceipt()">
                    <span>Confirm Order</span>
                </button>
            </div>
        </div>
    </div>
</form>

@if(! empty($recentPayments))
    <div class="card">
        <div class="card-header">
            <div class="card-title">Recent Receipts</div>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr><th>Receipt</th><th>Order</th><th>Customer</th><th>Method</th><th>Ref No.</th><th style="text-align:right;">Amount</th><th style="text-align:right;">Print</th></tr>
                </thead>
                <tbody>
                    @foreach($recentPayments as $p)
                        <tr>
                            <td class="td-id">{{ $p['id'] }}</td>
                            <td class="td-id">{{ $p['order_id'] }}</td>
                            <td class="td-strong">{{ $p['customer_name'] }}</td>
                            <td>{{ $p['method'] }}</td>
                            <td class="td-muted">{{ $p['reference_number'] ?: '—' }}</td>
                            <td class="td-strong" style="text-align:right;">₱{{ number_format($p['amount'], 2) }}</td>
                            <td style="text-align:right;">
                                <a href="{{ route('pos', ['receipt' => $p['id']]) }}" class="btn btn-sm btn-secondary">Receipt</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection

@push('modals')
{{-- Material Out of Stock / Insufficient Stock Alert Modal --}}
@php $stockErr = $errors->first('material_qty') ?: $errors->first('material_id'); @endphp
<div class="modal-backdrop {{ $stockErr ? 'open' : '' }}" id="stockAlertModal">
    <div class="modal-card" style="max-width:430px;">
        <div class="modal-header">
            <div style="display:flex;align-items:center;gap:8px;color:var(--danger-700);">
                <x-icon name="alert" :size="18" />
                <div class="card-title" id="stockAlertTitle" style="color:var(--danger-700);">Cannot Process Order</div>
            </div>
            <button type="button" class="btn-icon" onclick="closeModal('stockAlertModal')"><x-icon name="close" :size="16" /></button>
        </div>
        <div class="modal-body" style="gap:12px;">
            <p id="stockAlertMessage" style="font-size:13.5px;color:var(--ink-800);line-height:1.5;">
                {{ $stockErr ?: 'Selected material is out of stock or insufficient for this print order.' }}
            </p>
            <div id="stockAlertStats" style="display:none;padding:10px 12px;border-radius:10px;background:var(--danger-50);border:1px solid var(--danger-200);font-size:13px;color:var(--danger-800);flex-direction:column;gap:4px;">
                <div style="display:flex;justify-content:space-between;"><span>Material:</span><strong id="stockAlertMatName">—</strong></div>
                <div style="display:flex;justify-content:space-between;"><span>Requested Qty:</span><strong id="stockAlertReq">—</strong></div>
                <div style="display:flex;justify-content:space-between;"><span>Available Stock:</span><strong id="stockAlertAvail">—</strong></div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-primary" onclick="closeModal('stockAlertModal')">Understood</button>
        </div>
    </div>
</div>

{{-- Ask Cashier: Print Receipt or Not? --}}
<div class="modal-backdrop" id="askReceiptModal">
    <div class="modal-card" style="max-width:420px;">
        <div class="modal-header">
            <div class="card-title">Confirm Order</div>
            <button class="btn-icon" onclick="closeModal('askReceiptModal')"><x-icon name="close" :size="16" /></button>
        </div>
        <div class="modal-body" style="gap:10px;">
            <p style="font-size:13.5px;color:var(--ink-700);">Would you like to print a receipt with the Order ID &amp; Live Queue link?</p>
        </div>
        <div class="modal-footer" style="justify-content:space-between;">
            <button type="button" class="btn btn-secondary" onclick="submitOrderWithReceipt(0)">Save Without Receipt</button>
            <button type="button" class="btn btn-primary" onclick="submitOrderWithReceipt(1)">
                <x-icon name="printer" :size="15" />
                <span>Save &amp; Print Receipt</span>
            </button>
        </div>
    </div>
</div>

@if($selectedReceipt)
<div class="modal-backdrop open" id="receiptModal">
    <div class="modal-card" style="max-width:420px;">
        <div class="modal-header">
            <div class="card-title">Receipt {{ $selectedReceipt['id'] }}</div>
            <a href="{{ route('pos') }}" class="btn-icon"><x-icon name="close" :size="16" /></a>
        </div>
        <div class="modal-body" style="font-size:13px;">
            <div style="text-align:center;border-bottom:1px dashed var(--ink-200);padding-bottom:14px;">
                <img src="{{ asset('images/holy-infant-logo.png') }}" alt="Logo" style="width:50px;height:50px;margin:0 auto 8px;display:block;">
                <div style="font-family:var(--font-display);font-weight:800;font-size:14px;">HOLY INFANT PRINTING PRESS CO.</div>
                <div style="font-size:11.5px;color:var(--ink-500);">G/F Paper Tree, Bolton Street, Davao City</div>
                <div style="font-size:11.5px;color:var(--ink-400);margin-top:4px;">{{ $selectedReceipt['id'] }} &middot; {{ $selectedReceipt['paid_at'] }}</div>
            </div>

            <div style="padding:10px 12px;border-radius:10px;background:var(--holy-orange-50);border:1px solid var(--holy-orange-200);text-align:center;">
                <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:var(--holy-orange-700);">Your Order ID</div>
                <div style="font-family:var(--font-display);font-size:22px;font-weight:800;color:var(--ink-900);margin-top:2px;">{{ $selectedReceipt['order_id'] }}</div>
            </div>

            @if(count($selectedReceipt['items'] ?? []) > 1)
                <div style="border-top:1px dashed var(--ink-200);padding-top:8px;display:flex;flex-direction:column;gap:6px;">
                    <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:var(--ink-500);">Items ({{ count($selectedReceipt['items']) }})</div>
                    @foreach($selectedReceipt['items'] as $idx => $it)
                        <div style="display:flex;justify-content:space-between;gap:10px;font-size:12.5px;">
                            <span style="color:var(--ink-700);">{{ $idx + 1 }}. {{ $it['service_name'] }} <span style="color:var(--ink-400);">({{ $it['size_specs'] }} &times; {{ $it['quantity'] }})</span></span>
                            <strong style="white-space:nowrap;">₱{{ number_format((float) $it['line_total'], 2) }}</strong>
                        </div>
                    @endforeach
                </div>
            @else
                <div style="display:flex;justify-content:space-between;gap:12px;"><span style="color:var(--ink-500);">Item:</span><strong style="text-align:right;">{{ $selectedReceipt['item_summary'] }}</strong></div>
            @endif
            <div style="display:flex;justify-content:space-between;"><span style="color:var(--ink-500);">Method:</span><strong>{{ $selectedReceipt['method'] }}{{ $selectedReceipt['reference_number'] ? ' (' . $selectedReceipt['reference_number'] . ')' : '' }}</strong></div>
            <div style="display:flex;justify-content:space-between;border-top:1px dashed var(--ink-200);padding-top:10px;">
                <span style="color:var(--ink-500);">Order Total:</span>
                <strong>₱{{ number_format($selectedReceipt['order_total'], 2) }}</strong>
            </div>
            <div style="display:flex;justify-content:space-between;">
                <span style="color:var(--ink-500);">Amount Paid:</span>
                <strong style="color:var(--success-600);font-family:var(--font-display);font-size:15px;">₱{{ number_format($selectedReceipt['amount'], 2) }}</strong>
            </div>
            <div style="display:flex;justify-content:space-between;">
                <span style="color:var(--ink-500);">Remaining Balance:</span>
                <strong>₱{{ number_format($selectedReceipt['balance_after'], 2) }}</strong>
            </div>

            @php
                $queueTrackUrl = request()->getSchemeAndHttpHost() . '/queue?id=' . urlencode($selectedReceipt['order_id']);
            @endphp
            <div style="padding:12px;border-radius:10px;background:var(--ink-50);border:1px solid var(--ink-200);text-align:center;display:flex;flex-direction:column;align-items:center;gap:6px;">
                <div style="font-size:11px;font-weight:700;color:var(--ink-700);text-transform:uppercase;letter-spacing:0.05em;">Scan to Track Order Status</div>
                <div id="receiptQrBox" data-qr-url="{{ $queueTrackUrl }}" style="background:#fff;padding:8px;border-radius:8px;border:1px solid var(--ink-200);display:inline-flex;align-items:center;justify-content:center;min-width:124px;min-height:124px;"></div>
                <div style="font-family:var(--font-display);font-size:11px;font-weight:700;color:var(--holy-orange);word-break:break-all;">{{ $queueTrackUrl }}</div>
            </div>

            <div style="font-size:11px;color:var(--ink-400);text-align:center;padding-top:6px;">
                Non-BIR Internal Order Receipt
            </div>
        </div>
        <div class="modal-footer">
            <a href="{{ route('pos') }}" class="btn btn-secondary">Close</a>
            <button type="button" class="btn btn-primary" onclick="window.print()">
                <x-icon name="printer" :size="15" />
                <span>Print</span>
            </button>
        </div>
    </div>
</div>
@endif
@endpush

@push('scripts')
@if($selectedReceipt)
<script src="https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.min.js"></script>
<style>
    @media print {
        body * { visibility: hidden !important; }
        #receiptModal, #receiptModal * { visibility: visible !important; }
        #receiptModal {
            position: fixed !important;
            inset: 0 !important;
            background: #fff !important;
            padding: 0 !important;
            display: flex !important;
            align-items: flex-start !important;
            justify-content: center !important;
        }
        #receiptModal .modal-card {
            box-shadow: none !important;
            border: none !important;
            max-width: 340px !important;
            width: 100% !important;
        }
        #receiptModal .modal-header, #receiptModal .modal-footer { display: none !important; }
    }
</style>
@endif
<script>
    (function renderReceiptQr() {
        const box = document.getElementById('receiptQrBox');
        if (!box || typeof qrcode === 'undefined') return;
        try {
            const qr = qrcode(0, 'M');
            qr.addData(box.dataset.qrUrl || '');
            qr.make();
            box.innerHTML = qr.createSvgTag({ cellSize: 4, margin: 0, scalable: true });
            const svg = box.querySelector('svg');
            if (svg) {
                svg.style.width = '112px';
                svg.style.height = '112px';
                svg.style.display = 'block';
            }
        } catch (e) {
            box.style.display = 'none';
        }
    })();

    @php
        $inventoryStockMap = [];
        foreach ($inventory as $m) {
            $inventoryStockMap[$m['id']] = [
                'name' => $m['name'],
                'unit' => $m['unit'],
                'stock' => (float) $m['current_stock'],
                'cost' => (float) $m['unit_cost'],
            ];
        }
    @endphp
    const discountCardPercent = @json($discountCardPercent);
    const inventoryStockMap = @json($inventoryStockMap);
    let orderCart = [];

    function readCurrentItemDraft() {
        const svcSel = document.getElementById('svcSelect');
        if (!svcSel.value) return null;
        const svcOpt = svcSel.options[svcSel.selectedIndex];
        const colorMode = document.getElementById('colorSelect').value;
        const colorLabel = colorMode === 'colored' ? 'Colored' : 'Black & White';
        const qty = Math.max(1, parseFloat(document.getElementById('qtyInput').value) || 1);
        const rate = parseFloat(colorMode === 'colored' ? svcOpt.dataset.colored : svcOpt.dataset.bw) || 0;

        const matSel = document.getElementById('matSelect');
        const matOpt = matSel.options[matSel.selectedIndex];
        const matId = matSel.value || '';
        const matName = matId && matOpt ? (matOpt.dataset.name || '') : '';
        const matUnit = matId && matOpt ? (matOpt.dataset.unit || '') : '';
        const matCostUnit = matId && matOpt ? (parseFloat(matOpt.dataset.cost) || 0) : 0;
        const matQty = matId ? Math.max(0, parseFloat(document.getElementById('matQtyInput').value) || 0) : 0;

        const addonSel = document.getElementById('addonSelect');
        const addonOpt = addonSel ? addonSel.options[addonSel.selectedIndex] : null;
        const addonId = addonSel ? (addonSel.value || '') : '';
        const addonName = addonId && addonOpt ? (addonOpt.dataset.name || '') : '';
        const addonPrice = addonId && addonOpt ? (parseFloat(addonOpt.dataset.price) || 0) : 0;
        const addonType = addonId && addonOpt ? (addonOpt.dataset.type || 'flat') : 'flat';
        const addonCost = addonId
            ? Math.round((addonType === 'per_unit' ? addonPrice * qty : addonPrice) * 100) / 100
            : 0;

        const sizeSel = document.getElementById('sizeSelect').value;
        const customSize = document.getElementById('customSizeInput').value.trim();
        const sizeSpecs = (sizeSel === 'Custom' && customSize) ? customSize : sizeSel;
        const notes = document.getElementById('designNotesInput').value.trim();
        const fileName = document.getElementById('fileNameInput').value.trim();
        const fileSource = document.getElementById('fileSourceSelect').value;

        const svcSub = Math.round(qty * rate * 100) / 100;
        const matSub = Math.round(matQty * matCostUnit * 100) / 100;

        return {
            service_id: svcSel.value,
            service_name: svcOpt.dataset.name || svcOpt.textContent.trim(),
            color_mode: colorMode,
            color_label: colorLabel,
            size_specs: sizeSpecs,
            custom_size: customSize,
            quantity: qty,
            unit_price: rate,
            service_subtotal: svcSub,
            material_id: matId,
            material_name: matName,
            material_unit: matUnit,
            material_qty: matQty,
            material_cost: matSub,
            addon_id: addonId,
            addon_name: addonName,
            addon_cost: addonCost,
            line_total: Math.round((svcSub + matSub + addonCost) * 100) / 100,
            design_notes: notes,
            file_name: fileName,
            file_source: fileSource,
        };
    }

    function onServiceChange() {
        const svcSel = document.getElementById('svcSelect');
        const opt = svcSel.options[svcSel.selectedIndex];
        const unit = (opt && opt.dataset.unit ? opt.dataset.unit : '').toLowerCase();
        const cat = (opt && opt.dataset.category ? opt.dataset.category : '').toLowerCase();
        const isArea = svcSel.value && (unit.includes('sq') || unit.includes('ft') || cat.includes('large'));

        document.getElementById('areaCalcWrap').style.display = isArea ? 'block' : 'none';
        if (!isArea) {
            document.getElementById('areaWidth').value = '';
            document.getElementById('areaHeight').value = '';
            document.getElementById('areaCopies').value = 1;
            document.getElementById('areaCalcResult').textContent = '0 sq.ft';
        }
        recalcPos();
    }

    function calcAreaQty() {
        const w = parseFloat(document.getElementById('areaWidth').value) || 0;
        const h = parseFloat(document.getElementById('areaHeight').value) || 0;
        const copies = Math.max(1, parseInt(document.getElementById('areaCopies').value, 10) || 1);
        const area = Math.round(w * h * 100) / 100;
        const totalArea = Math.round(area * copies * 100) / 100;

        document.getElementById('areaCalcResult').textContent = totalArea + ' sq.ft' + (copies > 1 ? ' (' + area + ' × ' + copies + ')' : '');

        if (totalArea > 0) {
            document.getElementById('qtyInput').value = totalArea;
            document.getElementById('sizeSelect').value = 'Custom';
            toggleCustomSize();
            document.getElementById('customSizeInput').value = w + '×' + h + ' ft' + (copies > 1 ? ' (' + copies + ' pcs)' : '');
            onQtyChange();
        }
    }

    function addCurrentItemToCart() {
        const svcSel = document.getElementById('svcSelect');
        if (!svcSel.value) {
            svcSel.reportValidity();
            svcSel.focus();
            return;
        }
        const draft = readCurrentItemDraft();
        if (!draft) return;

        // Check combined material stock including this new item
        const stockCheck = checkCombinedStock([...orderCart, draft]);
        if (!stockCheck.ok) {
            showStockAlertModal(stockCheck);
            return;
        }

        orderCart.push(draft);
        // Reset Section 2 for quick next item entry
        svcSel.value = '';
        document.getElementById('colorSelect').value = 'bw';
        document.getElementById('matSelect').value = '';
        document.getElementById('matUnitLabel').textContent = '';
        document.getElementById('qtyInput').value = 1;
        document.getElementById('matQtyInput').value = 0;
        document.getElementById('addonSelect').value = '';
        document.getElementById('fileNameInput').value = '';
        document.getElementById('fileSourceSelect').value = '';
        document.getElementById('designNotesInput').value = '';
        document.getElementById('sizeSelect').value = 'A4';
        document.getElementById('areaCalcWrap').style.display = 'none';
        document.getElementById('areaWidth').value = '';
        document.getElementById('areaHeight').value = '';
        document.getElementById('areaCopies').value = 1;
        toggleCustomSize();

        renderCart();
        recalcPos();
    }

    function removeCartItem(index) {
        orderCart.splice(index, 1);
        renderCart();
        recalcPos();
    }

    function clearCart() {
        orderCart = [];
        renderCart();
        recalcPos();
    }

    function renderCart() {
        const section = document.getElementById('cartSection');
        const list = document.getElementById('cartList');
        const countEl = document.getElementById('cartCount');
        const svcSel = document.getElementById('svcSelect');

        countEl.textContent = orderCart.length;
        section.style.display = orderCart.length > 0 ? 'block' : 'none';
        svcSel.required = orderCart.length === 0;

        list.innerHTML = orderCart.map((it, idx) => `
            <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;padding:9px 12px;border-bottom:1px solid var(--ink-100);font-size:12.5px;">
                <div>
                    <div style="font-weight:700;color:var(--ink-900);">${idx + 1}. ${it.service_name} <span style="font-weight:500;color:var(--ink-500);">× ${it.quantity}</span></div>
                    <div style="font-size:11.5px;color:var(--ink-500);">${it.size_specs} · ${it.color_label}${it.material_name ? ' · ' + it.material_name + ' (' + it.material_qty + ' ' + it.material_unit + ')' : ''}${it.addon_name ? ' · +' + it.addon_name : ''}${it.file_name ? ' · File: ' + it.file_name + (it.file_source ? ' (' + it.file_source + ')' : '') : ''}</div>
                </div>
                <div style="display:flex;align-items:center;gap:10px;">
                    <strong style="white-space:nowrap;">${fmtPhp(it.line_total)}</strong>
                    <button type="button" class="btn-icon" onclick="removeCartItem(${idx})" title="Remove item" style="color:var(--danger-700);">&times;</button>
                </div>
            </div>
        `).join('');
    }

    function checkCombinedStock(items) {
        const demand = {};
        for (const it of items) {
            if (!it.material_id) continue;
            const q = parseFloat(it.material_qty) || 0;
            demand[it.material_id] = (demand[it.material_id] || 0) + q;
        }
        for (const [mId, req] of Object.entries(demand)) {
            const info = inventoryStockMap[mId];
            if (!info) continue;
            if (info.stock <= 0) {
                return { ok: false, outOfStock: true, name: info.name, unit: info.unit, avail: info.stock, req };
            }
            if (req > info.stock) {
                return { ok: false, outOfStock: false, name: info.name, unit: info.unit, avail: info.stock, req };
            }
        }
        return { ok: true };
    }

    function getActiveItemsForBilling() {
        const draft = readCurrentItemDraft();
        if (orderCart.length > 0) {
            return draft ? [...orderCart, draft] : [...orderCart];
        }
        return draft ? [draft] : [];
    }

    function syncCustomer() {
        const sel = document.getElementById('custSelect');
        const opt = sel.options[sel.selectedIndex];
        if (sel.value) {
            document.getElementById('custName').value = opt.dataset.name || '';
            document.getElementById('custPhone').value = opt.dataset.phone || '';
            document.getElementById('custEmail').value = opt.dataset.email || '';
            if (opt.dataset.channel) document.getElementById('custChannel').value = opt.dataset.channel;
        }
    }

    function checkMaterialStock() {
        const matSel = document.getElementById('matSelect');
        const matOpt = matSel.options[matSel.selectedIndex];
        const warnEl = document.getElementById('matStockWarn');

        if (!matSel.value || !matOpt) {
            warnEl.style.display = 'none';
            return { ok: true };
        }

        const name = matOpt.dataset.name || matOpt.textContent.trim();
        const unit = matOpt.dataset.unit || '';
        const avail = parseFloat(matOpt.dataset.stock) || 0;
        const req = parseFloat(document.getElementById('matQtyInput').value) || 0;

        if (avail <= 0) {
            warnEl.textContent = name + ' is out of stock (0 ' + unit + ' available).';
            warnEl.style.display = 'block';
            return { ok: false, outOfStock: true, name, unit, avail, req };
        }

        if (req > avail) {
            warnEl.textContent = 'Not enough stock: only ' + avail + ' ' + unit + ' available.';
            warnEl.style.display = 'block';
            return { ok: false, outOfStock: false, name, unit, avail, req };
        }

        warnEl.style.display = 'none';
        return { ok: true, name, unit, avail, req };
    }

    function showStockAlertModal(check) {
        const titleEl = document.getElementById('stockAlertTitle');
        const msgEl = document.getElementById('stockAlertMessage');
        const statsEl = document.getElementById('stockAlertStats');

        if (check.outOfStock) {
            titleEl.textContent = 'Material Out of Stock';
            msgEl.textContent = 'Order cannot be processed because "' + check.name + '" is currently out of stock. Please notify Inventory Personnel to restock.';
        } else {
            titleEl.textContent = 'Insufficient Material Stock';
            msgEl.textContent = 'Order cannot be processed because "' + check.name + '" does not have enough stock for this service request.';
        }

        document.getElementById('stockAlertMatName').textContent = check.name;
        document.getElementById('stockAlertReq').textContent = check.req + (check.unit ? ' ' + check.unit : '');
        document.getElementById('stockAlertAvail').textContent = check.avail + (check.unit ? ' ' + check.unit : '');
        statsEl.style.display = 'flex';

        openModal('stockAlertModal');
    }

    function onMaterialChange() {
        const matSel = document.getElementById('matSelect');
        const opt = matSel.options[matSel.selectedIndex];
        const qtyInput = document.getElementById('qtyInput');
        const matQty = document.getElementById('matQtyInput');
        const unitLbl = document.getElementById('matUnitLabel');

        if (matSel.value) {
            unitLbl.textContent = opt.dataset.unit ? '(' + opt.dataset.unit + ')' : '';
            if ((parseFloat(matQty.value) || 0) <= 0) {
                matQty.value = qtyInput.value || 1;
            }
        } else {
            unitLbl.textContent = '';
            matQty.value = 0;
        }
        recalcPos();

        const stockCheck = checkMaterialStock();
        if (!stockCheck.ok) {
            showStockAlertModal(stockCheck);
        }
    }

    function onQtyChange() {
        const matSel = document.getElementById('matSelect');
        if (matSel && matSel.value) {
            document.getElementById('matQtyInput').value = document.getElementById('qtyInput').value || 1;
        }
        recalcPos();
    }

    function toggleCustomSize() {
        const isCustom = document.getElementById('sizeSelect').value === 'Custom';
        document.getElementById('customSizeWrap').style.display = isCustom ? 'flex' : 'none';
        document.getElementById('customSizeInput').required = isCustom;
    }

    function selectPayMethod(btn, method) {
        document.querySelectorAll('#payMethods .pay-pill').forEach(p => p.classList.remove('active'));
        btn.classList.add('active');
        document.getElementById('payMethodInput').value = method;
        document.getElementById('refField').style.display = (method === 'Cash') ? 'none' : 'flex';
    }

    function fmtPhp(val) {
        return '₱' + val.toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    }

    function recalcPos() {
        const items = getActiveItemsForBilling();
        const svcSub = items.reduce((sum, it) => sum + it.service_subtotal, 0);
        const matSub = items.reduce((sum, it) => sum + it.material_cost, 0);
        const addonSub = items.reduce((sum, it) => sum + (it.addon_cost || 0), 0);
        const sub = svcSub + matSub + addonSub;

        const discType = document.getElementById('discountSelect').value;
        const appliedDisc = (discType === 'discount_card') ? Math.round(sub * (discountCardPercent / 100) * 100) / 100 : 0;
        const total = Math.max(0, sub - appliedDisc);
        const paid = parseFloat(document.getElementById('paidInput').value) || 0;
        const bal = Math.max(0, total - paid);

        const lbl = document.getElementById('posServiceLabel');
        if (items.length > 1) {
            lbl.textContent = 'Service Cost (' + items.length + ' items)';
        } else if (items.length === 1) {
            lbl.innerHTML = 'Service Cost (<span id="posRateText">' + fmtPhp(items[0].unit_price) + '</span> × <span id="posQtyText">' + items[0].quantity + '</span>)';
        } else {
            lbl.innerHTML = 'Service Cost (<span id="posRateText">₱0.00</span> × <span id="posQtyText">0</span>)';
        }

        document.getElementById('posServiceCost').textContent = fmtPhp(svcSub);
        document.getElementById('posMaterialCost').textContent = fmtPhp(matSub);
        document.getElementById('posAddonRow').style.display = addonSub > 0 ? 'flex' : 'none';
        document.getElementById('posAddonCost').textContent = fmtPhp(addonSub);
        document.getElementById('posSubtotal').textContent = fmtPhp(sub);

        const discRow = document.getElementById('posDiscountRow');
        discRow.style.display = appliedDisc > 0 ? 'flex' : 'none';
        document.getElementById('posDiscountAmt').textContent = '−' + fmtPhp(appliedDisc);
        document.getElementById('posTotal').textContent = fmtPhp(total);
        document.getElementById('posBalanceText').textContent = 'Balance: ' + fmtPhp(bal);
        checkMaterialStock();
    }

    function toggleKeypadReq() {
        const checked = document.getElementById('keypadCheck').checked;
        document.getElementById('custPhone').required = checked;
        document.getElementById('phoneReqStar').style.display = checked ? 'inline' : 'none';
    }

    function askPrintReceipt() {
        const form = document.getElementById('posForm');
        const items = getActiveItemsForBilling();

        if (items.length === 0) {
            document.getElementById('svcSelect').required = true;
            form.reportValidity();
            return;
        }
        if (!form.reportValidity()) return;

        const stockCheck = checkCombinedStock(items);
        if (!stockCheck.ok) {
            showStockAlertModal(stockCheck);
            return;
        }

        // Validate e-wallet reference number & overpayment client-side so Multi-Item Cart is never lost
        const payMethod = document.getElementById('payMethodInput').value;
        const paid = parseFloat(document.getElementById('paidInput').value) || 0;
        const refInput = document.getElementById('refInput');
        if (paid > 0 && payMethod !== 'Cash' && (!refInput || refInput.value.trim() === '')) {
            refInput.required = true;
            refInput.reportValidity();
            refInput.focus();
            return;
        }
        if (refInput) refInput.required = false;

        document.getElementById('cartItemsInput').value = orderCart.length > 0 ? JSON.stringify(items) : '';
        openModal('askReceiptModal');
    }

    function submitOrderWithReceipt(wantReceipt) {
        document.getElementById('printReceiptInput').value = wantReceipt ? '1' : '0';
        closeModal('askReceiptModal');
        document.getElementById('posForm').submit();
    }

    toggleKeypadReq();
    toggleCustomSize();
    recalcPos();
</script>
@endpush
