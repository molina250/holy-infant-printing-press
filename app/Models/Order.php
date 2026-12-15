<?php

namespace App\Models;

use App\Services\ShopStore;
use Illuminate\Support\Carbon;

class Order
{
    public static function all(): array
    {
        return app(ShopStore::class)->read()['orders'];
    }

    public static function active(): array
    {
        return array_values(array_filter(self::all(), fn ($o) => $o['job_status'] !== 'Voided'));
    }

    public static function createWithOptionalPayment(array $data, User $actor): array
    {
        $store = app(ShopStore::class);
        $state = $store->read();

        // Resolve or auto-create customer (name is optional; only save to CRM if name or phone provided)
        $customerId = $data['customer_id'] ?? '';
        $customerName = trim((string) ($data['customer_name'] ?? ''));
        $customerPhone = trim((string) ($data['customer_phone'] ?? ''));
        $customerEmail = trim((string) ($data['customer_email'] ?? ''));
        $isKeypad = ! empty($data['keypad_phone']);

        if ($customerId !== '') {
            $found = collect($state['customers'])->firstWhere('id', $customerId);
            if ($found) {
                $customerName = $found['name'];
                if ($customerPhone === '') {
                    $customerPhone = $found['phone'] ?? '';
                }
                if ($customerEmail === '') {
                    $customerEmail = $found['email'] ?? '';
                }
            } else {
                $customerId = '';
            }
        }

        if ($customerId === '' && ($customerName !== '' || $customerPhone !== '' || $customerEmail !== '')) {
            $existing = $customerName !== ''
                ? collect($state['customers'])->first(fn ($c) => strtolower($c['name']) === strtolower($customerName))
                : null;

            if ($existing) {
                $customerId = $existing['id'];
            } else {
                $customerId = $store->nextCode($state, 'customer', 'CUST-', 4);
                $storedName = $customerName !== '' ? $customerName : ($customerPhone !== '' ? 'Walk-in (' . $customerPhone . ')' : $customerEmail);
                array_unshift($state['customers'], [
                    'id' => $customerId,
                    'name' => $storedName,
                    'channel' => $data['channel'],
                    'phone' => $customerPhone,
                    'email' => $customerEmail,
                    'facebook_name' => '',
                    'address' => '',
                    'notes' => $isKeypad ? 'Keypad phone (Call/SMS updates)' : '',
                    'created_by' => $actor->name,
                    'created_at' => Carbon::now()->format('M d, Y'),
                ]);
                $customerName = $storedName;
            }
        }

        // Build normalized line items (supports Multi-Item POS Cart OR single-item submission)
        $rawItems = [];
        if (! empty($data['cart_items'])) {
            $decoded = json_decode((string) $data['cart_items'], true);
            if (is_array($decoded) && count($decoded) > 0) {
                $rawItems = $decoded;
            }
        }
        if (empty($rawItems)) {
            $rawItems = [[
                'service_id' => $data['service_id'] ?? null,
                'service_name' => $data['service_name'] ?? '',
                'color_mode' => $data['color_mode'] ?? 'bw',
                'size_specs' => $data['size_specs'] ?? '',
                'custom_size' => $data['custom_size'] ?? '',
                'quantity' => $data['quantity'] ?? 1,
                'unit_price' => $data['unit_price'] ?? 0,
                'material_id' => $data['material_id'] ?? '',
                'material_qty' => $data['material_qty'] ?? 0,
                'addon_id' => $data['addon_id'] ?? '',
                'design_notes' => $data['design_notes'] ?? '',
                'file_name' => $data['file_name'] ?? '',
                'file_source' => $data['file_source'] ?? '',
            ]];
        }

        $resolvedItems = [];
        $materialDemand = []; // material_id => total requested qty across all cart lines

        foreach ($rawItems as $raw) {
            $colorMode = (($raw['color_mode'] ?? 'bw') === 'colored') ? 'colored' : 'bw';
            $colorLabel = $colorMode === 'colored' ? 'Colored' : 'Black & White';
            $itemQty = max(1, (float) ($raw['quantity'] ?? 1));
            $itemServiceId = ! empty($raw['service_id']) ? (string) $raw['service_id'] : null;
            $itemServiceName = trim((string) ($raw['service_name'] ?? ''));
            $itemUnitPrice = round((float) ($raw['unit_price'] ?? 0), 2);

            if ($itemServiceId !== null) {
                $svc = collect($state['services'])->firstWhere('id', $itemServiceId);
                if (! $svc) {
                    return ['error_field' => 'service_id', 'error' => 'Selected service was not found in the Service Catalog.'];
                }
                $itemServiceName = $svc['name'];
                $itemUnitPrice = $colorMode === 'colored'
                    ? round((float) ($svc['colored_price'] ?? $svc['base_price']), 2)
                    : round((float) $svc['base_price'], 2);
            }

            if ($itemServiceName === '') {
                return ['error_field' => 'service_id', 'error' => 'Please select a printing service.'];
            }

            $itemMatId = ! empty($raw['material_id']) ? (string) $raw['material_id'] : '';
            $itemMatName = null;
            $itemMatQty = round((float) ($raw['material_qty'] ?? 0), 2);
            $itemMatUnitCost = 0.0;
            $itemMatCost = 0.0;

            if ($itemMatId !== '') {
                $mat = collect($state['inventory'])->firstWhere('id', $itemMatId);
                if (! $mat) {
                    return ['error_field' => 'material_id', 'error' => 'Selected material was not found in inventory.'];
                }
                if ($itemMatQty <= 0) {
                    $itemMatQty = $itemQty;
                }
                $materialDemand[$itemMatId] = round(($materialDemand[$itemMatId] ?? 0) + $itemMatQty, 2);
                $itemMatName = $mat['name'];
                $itemMatUnitCost = round((float) ($mat['unit_cost'] ?? 0), 2);
                $itemMatCost = round($itemMatUnitCost * $itemMatQty, 2);
            }

            $itemAddonId = ! empty($raw['addon_id']) ? (string) $raw['addon_id'] : '';
            $itemAddonName = null;
            $itemAddonCost = 0.0;
            if ($itemAddonId !== '') {
                $addon = collect($state['addons'] ?? [])->firstWhere('id', $itemAddonId);
                if ($addon) {
                    $itemAddonName = $addon['name'];
                    $itemAddonCost = ($addon['charge_type'] ?? 'flat') === 'per_unit'
                        ? round((float) $addon['price'] * $itemQty, 2)
                        : round((float) $addon['price'], 2);
                }
            }

            $itemSize = trim((string) ($raw['size_specs'] ?? ''));
            if ($itemSize === 'Custom' && trim((string) ($raw['custom_size'] ?? '')) !== '') {
                $itemSize = trim((string) $raw['custom_size']);
            }
            $itemSizeDisplay = $itemSize . ' · ' . $colorLabel
                . ($itemMatName ? ' · ' . $itemMatName : '')
                . ($itemAddonName ? ' · +' . $itemAddonName : '');
            $itemSvcSub = round($itemQty * $itemUnitPrice, 2);
            $itemLineTotal = round($itemSvcSub + $itemMatCost + $itemAddonCost, 2);

            $resolvedItems[] = [
                'service_id' => $itemServiceId,
                'service_name' => $itemServiceName,
                'color_mode' => $colorMode,
                'color_label' => $colorLabel,
                'size_specs' => $itemSizeDisplay,
                'quantity' => $itemQty,
                'unit_price' => $itemUnitPrice,
                'service_subtotal' => $itemSvcSub,
                'material_id' => $itemMatId ?: null,
                'material_name' => $itemMatName,
                'material_qty' => $itemMatQty,
                'material_unit_cost' => $itemMatUnitCost,
                'material_cost' => $itemMatCost,
                'addon_id' => $itemAddonId ?: null,
                'addon_name' => $itemAddonName,
                'addon_cost' => $itemAddonCost,
                'line_total' => $itemLineTotal,
                'design_notes' => trim((string) ($raw['design_notes'] ?? '')),
                'file_name' => trim((string) ($raw['file_name'] ?? '')),
                'file_source' => trim((string) ($raw['file_source'] ?? '')),
            ];
        }

        // Validate combined stock across all items in the cart
        foreach ($materialDemand as $mId => $neededQty) {
            $mat = collect($state['inventory'])->firstWhere('id', $mId);
            if (! $mat) {
                continue;
            }
            if ((float) $mat['current_stock'] <= 0) {
                return ['error_field' => 'material_qty', 'error' => "Order cannot be processed: {$mat['name']} is out of stock (0 {$mat['unit']} available)."];
            }
            if ($neededQty > (float) $mat['current_stock']) {
                return ['error_field' => 'material_qty', 'error' => "Order cannot be processed: {$mat['name']} stock is too low (Requested: {$neededQty}, Available: {$mat['current_stock']} {$mat['unit']})."];
            }
        }

        $serviceSubtotal = round(array_sum(array_column($resolvedItems, 'service_subtotal')), 2);
        $materialCost = round(array_sum(array_column($resolvedItems, 'material_cost')), 2);
        $addonCost = round(array_sum(array_column($resolvedItems, 'addon_cost')), 2);
        $subtotal = round($serviceSubtotal + $materialCost + $addonCost, 2);
        $discountType = $data['discount_type'] ?? 'none';
        $cardPercent = (float) ($state['settings']['discount_card_percent'] ?? 10);

        $appliedDiscount = 0.0;
        $discountStatus = 'none';
        if ($discountType === 'discount_card' && $cardPercent > 0) {
            $appliedDiscount = round($subtotal * ($cardPercent / 100), 2);
            $discountStatus = 'approved';
        }

        $total = max(0, round($subtotal - $appliedDiscount, 2));
        $amountPaid = round((float) ($data['amount_paid'] ?? 0), 2);
        $method = $data['payment_method'] ?? 'Cash';

        if ($amountPaid > $total && $total > 0) {
            return ['error_field' => 'amount_paid', 'error' => 'Amount paid cannot exceed the total due (₱' . number_format($total, 2) . ').'];
        }
        if ($amountPaid > 0 && $method !== 'Cash' && trim((string) ($data['reference_number'] ?? '')) === '') {
            return ['error_field' => 'reference_number', 'error' => 'Reference number is required for ' . $method . ' payments.'];
        }

        $first = $resolvedItems[0];
        $itemCount = count($resolvedItems);
        $summaryServiceName = $itemCount === 1
            ? $first['service_name']
            : $first['service_name'] . ' + ' . ($itemCount - 1) . ' more';
        $summarySpecs = $itemCount === 1
            ? $first['size_specs']
            : implode('; ', array_map(fn ($it) => "{$it['service_name']} × {$it['quantity']}", $resolvedItems));
        $totalQty = round(array_sum(array_column($resolvedItems, 'quantity')), 2);
        $totalMatQty = round(array_sum(array_column($resolvedItems, 'material_qty')), 2);
        $matNames = array_values(array_unique(array_filter(array_column($resolvedItems, 'material_name'))));
        $notesList = array_values(array_filter(array_merge(
            array_column($resolvedItems, 'design_notes'),
            [trim((string) ($data['design_notes'] ?? ''))]
        )));

        $orderId = $store->nextCode($state, 'order', 'HIP-', 4);
        $displayCustomer = $customerName !== '' ? $customerName : "Customer #{$orderId}";
        $order = [
            'id' => $orderId,
            'customer_id' => $customerId ?: null,
            'customer_name' => $displayCustomer,
            'customer_phone' => $customerPhone,
            'customer_email' => $customerEmail,
            'keypad_phone' => $isKeypad,
            'channel' => $data['channel'],
            'service_id' => $first['service_id'],
            'service_name' => $summaryServiceName,
            'color_mode' => $first['color_mode'],
            'color_label' => $first['color_label'],
            'material_name' => ! empty($matNames) ? implode(', ', $matNames) : null,
            'material_qty' => $totalMatQty,
            'material_cost' => $materialCost,
            'addon_cost' => $addonCost,
            'size_specs' => $summarySpecs,
            'quantity' => $totalQty,
            'unit_price' => $first['unit_price'],
            'service_subtotal' => $serviceSubtotal,
            'subtotal' => $subtotal,
            'discount_type' => $discountType,
            'discount_percent' => $discountType === 'discount_card' ? $cardPercent : 0,
            'discount_amount' => $appliedDiscount,
            'requested_discount' => 0.0,
            'discount_status' => $discountStatus,
            'total_amount' => $total,
            'amount_paid' => $amountPaid,
            'payment_status' => ShopStore::paymentStatus($total, $amountPaid),
            'job_status' => 'Pending',
            'design_notes' => implode(' | ', array_unique($notesList)),
            'file_name' => implode(', ', array_values(array_unique(array_filter(array_column($resolvedItems, 'file_name'))))),
            'file_source' => implode(', ', array_values(array_unique(array_filter(array_column($resolvedItems, 'file_source'))))),
            'pickup_date' => trim((string) ($data['pickup_date'] ?? '')),
            'void_requested' => false,
            'notified_at' => null,
            'assigned_staff_id' => null,
            'assigned_staff_name' => null,
            'claimed_at' => null,
            'created_by' => $actor->name,
            'created_at' => Carbon::now()->format('M d, Y · g:i A'),
            'created_date' => Carbon::today()->toDateString(),
            'items' => $resolvedItems,
        ];

        array_unshift($state['orders'], $order);

        $receiptId = null;
        if ($amountPaid > 0) {
            $receiptId = $store->nextCode($state, 'payment', 'RCP-', 4);
            $receiptSummary = $itemCount === 1
                ? $first['service_name'] . ' (' . $first['size_specs'] . ' × ' . $first['quantity'] . ')'
                : $itemCount . ' items: ' . implode(', ', array_map(fn ($it) => "{$it['service_name']} × {$it['quantity']}", $resolvedItems));

            array_unshift($state['payments'], [
                'id' => $receiptId,
                'order_id' => $orderId,
                'customer_name' => $displayCustomer,
                'item_summary' => $receiptSummary,
                'method' => $method,
                'amount' => $amountPaid,
                'order_total' => $total,
                'balance_after' => max(0, round($total - $amountPaid, 2)),
                'reference_number' => trim((string) ($data['reference_number'] ?? '')),
                'recorded_by' => $actor->name,
                'paid_at' => Carbon::now()->format('M d, Y · g:i A'),
                'paid_date' => Carbon::today()->toDateString(),
            ]);
        }

        // Deduct combined material usage per material_id
        foreach ($materialDemand as $mId => $usedQty) {
            if ($usedQty <= 0) {
                continue;
            }
            foreach ($state['inventory'] as &$mat) {
                if ($mat['id'] === $mId) {
                    $mat['current_stock'] = max(0, round($mat['current_stock'] - $usedQty, 2));
                    $mat['status'] = ShopStore::stockStatus($mat['current_stock'], $mat['min_stock']);
                    $txId = $store->nextCode($state, 'transaction', 'TXN-', 4);
                    array_unshift($state['inventory_transactions'], [
                        'id' => $txId,
                        'date' => Carbon::now()->format('M d, Y · g:i A'),
                        'item' => $mat['name'],
                        'type' => 'Usage',
                        'qty' => '-' . $usedQty . ' ' . $mat['unit'],
                        'ref' => 'Order #' . $orderId,
                        'by' => $actor->name,
                    ]);
                    break;
                }
            }
            unset($mat);
        }

        AuditLog::record($state, $actor->name, $actor->roleShort(), 'Created Print Order', "{$orderId} ({$displayCustomer} · ₱" . number_format($total, 2) . ')');
        $store->write($state);

        return ['order' => $order, 'receipt_id' => $receiptId];
    }

    public static function find(string $id): ?array
    {
        foreach (self::all() as $o) {
            if ($o['id'] === $id) {
                return $o;
            }
        }
        return null;
    }

    public static function recordPayment(string $id, array $data, User $actor): array
    {
        $store = app(ShopStore::class);
        $state = $store->read();

        foreach ($state['orders'] as &$order) {
            if ($order['id'] !== $id) {
                continue;
            }
            if ($order['job_status'] === 'Voided') {
                return ['error' => 'Cannot record payment for a voided order.'];
            }
            $balance = max(0, round($order['total_amount'] - $order['amount_paid'], 2));
            $pay = round((float) $data['amount'], 2);
            if ($pay > $balance) {
                return ['error' => 'Payment exceeds remaining balance of ₱' . number_format($balance, 2) . '.'];
            }

            $order['amount_paid'] = round($order['amount_paid'] + $pay, 2);
            $order['payment_status'] = ShopStore::paymentStatus($order['total_amount'], $order['amount_paid']);

            $receiptId = $store->nextCode($state, 'payment', 'RCP-', 4);
            array_unshift($state['payments'], [
                'id' => $receiptId,
                'order_id' => $order['id'],
                'customer_name' => $order['customer_name'],
                'item_summary' => $order['service_name'] . ' (' . $order['size_specs'] . ' × ' . $order['quantity'] . ')',
                'method' => $data['payment_method'],
                'amount' => $pay,
                'order_total' => $order['total_amount'],
                'balance_after' => max(0, round($order['total_amount'] - $order['amount_paid'], 2)),
                'reference_number' => trim((string) ($data['reference_number'] ?? '')),
                'recorded_by' => $actor->name,
                'paid_at' => Carbon::now()->format('M d, Y · g:i A'),
                'paid_date' => Carbon::today()->toDateString(),
            ]);

            AuditLog::record($state, $actor->name, $actor->roleShort(), 'Recorded Payment', "{$receiptId} · {$order['id']} ({$data['payment_method']} ₱" . number_format($pay, 2) . ')');
            $store->write($state);

            return ['receipt_id' => $receiptId];
        }

        return ['error' => 'Order not found.'];
    }

    public static function requestOrVoid(string $id, User $actor): array
    {
        $store = app(ShopStore::class);
        $state = $store->read();

        foreach ($state['orders'] as &$order) {
            if ($order['id'] !== $id) {
                continue;
            }
            if ($order['job_status'] === 'Voided') {
                return ['error' => "Order {$id} is already voided."];
            }

            // Late-notice cutoff: once claimed by Production Staff or past Pending, it can no longer be voided
            if (! empty($order['assigned_staff_id']) || $order['job_status'] !== 'Pending') {
                $holder = ! empty($order['assigned_staff_name'])
                    ? $order['assigned_staff_name'] . ' (' . $order['job_status'] . ')'
                    : $order['job_status'];

                return ['error' => "Cannot void {$id} — late cancellation notice. This order is already with Production Staff: {$holder}."];
            }

            $refundedAmount = (float) ($order['amount_paid'] ?? 0);
            $order['job_status'] = 'Voided';
            $order['void_requested'] = false;
            $order['amount_paid'] = 0.0;
            $order['payment_status'] = 'Voided';

            // Remove any payments tied to this voided order so revenue, reports & Cash Balancing stay accurate
            if ($refundedAmount > 0) {
                $state['payments'] = array_values(array_filter(
                    $state['payments'] ?? [],
                    fn ($p) => ($p['order_id'] ?? '') !== $id
                ));
            }

            // Automatically return deducted material stock back to Inventory
            $returnedNotes = [];
            $toReturn = [];
            foreach ($order['items'] ?? [] as $it) {
                $mId = $it['material_id'] ?? null;
                $mQty = (float) ($it['material_qty'] ?? 0);
                if ($mId && $mQty > 0) {
                    $toReturn[$mId] = round(($toReturn[$mId] ?? 0) + $mQty, 2);
                }
            }

            foreach ($toReturn as $mId => $retQty) {
                foreach ($state['inventory'] as &$mat) {
                    if ($mat['id'] === $mId) {
                        $mat['current_stock'] = round($mat['current_stock'] + $retQty, 2);
                        $mat['status'] = ShopStore::stockStatus($mat['current_stock'], $mat['min_stock']);
                        $txId = $store->nextCode($state, 'transaction', 'TXN-', 4);
                        array_unshift($state['inventory_transactions'], [
                            'id' => $txId,
                            'date' => Carbon::now()->format('M d, Y · g:i A'),
                            'item' => $mat['name'],
                            'type' => 'Restock',
                            'qty' => '+' . $retQty . ' ' . $mat['unit'],
                            'ref' => 'Voided Order #' . $id,
                            'by' => $actor->name,
                        ]);
                        $returnedNotes[] = "+{$retQty} {$mat['unit']} {$mat['name']}";
                        break;
                    }
                }
                unset($mat);
            }

            $stockNote = ! empty($returnedNotes)
                ? ' Material returned to inventory: ' . implode(', ', $returnedNotes) . '.'
                : '';

            $refundNote = $refundedAmount > 0
                ? ' Refunded ₱' . number_format($refundedAmount, 2) . ' removed from collections.'
                : '';

            AuditLog::record($state, $actor->name, $actor->roleShort(), 'Voided Order', "{$id} · {$order['customer_name']}" . ($refundedAmount > 0 ? ' (Refunded ₱' . number_format($refundedAmount, 2) . ')' : '') . ($stockNote ? ' (Stock returned)' : ''));
            $store->write($state);

            return ['message' => "Order {$id} marked as Voided.{$refundNote}{$stockNote}"];
        }

        return ['error' => 'Order not found.'];
    }

    public static function decideDiscount(string $id, string $decision, User $actor): ?string
    {
        $store = app(ShopStore::class);
        $state = $store->read();

        foreach ($state['orders'] as &$order) {
            if ($order['id'] !== $id) {
                continue;
            }
            if ($decision === 'approve') {
                $order['discount_amount'] = $order['requested_discount'];
                $order['discount_status'] = 'approved';
                $order['total_amount'] = max(0, round($order['subtotal'] - $order['discount_amount'], 2));
                $order['payment_status'] = ShopStore::paymentStatus($order['total_amount'], $order['amount_paid']);
                AuditLog::record($state, $actor->name, $actor->roleShort(), 'Approved Discount', "{$id} (−₱" . number_format($order['discount_amount'], 2) . ')');
                $msg = "Discount approved for {$id}.";
            } else {
                $order['discount_status'] = 'declined';
                $order['requested_discount'] = 0;
                AuditLog::record($state, $actor->name, $actor->roleShort(), 'Declined Discount', $id);
                $msg = "Discount declined for {$id}.";
            }
            $store->write($state);
            return $msg;
        }

        return null;
    }

    public static function decideVoid(string $id, string $decision, User $actor): ?string
    {
        $store = app(ShopStore::class);
        $state = $store->read();

        foreach ($state['orders'] as &$order) {
            if ($order['id'] !== $id) {
                continue;
            }
            $order['void_requested'] = false;
            if ($decision === 'approve') {
                $order['job_status'] = 'Voided';
                AuditLog::record($state, $actor->name, $actor->roleShort(), 'Approved Void', $id);
                $msg = "Order {$id} voided.";
            } else {
                AuditLog::record($state, $actor->name, $actor->roleShort(), 'Declined Void', $id);
                $msg = "Void request declined for {$id}.";
            }
            $store->write($state);
            return $msg;
        }

        return null;
    }

    public static function claimTask(string $id, User $actor): array
    {
        $store = app(ShopStore::class);
        $state = $store->read();

        foreach ($state['orders'] as &$order) {
            if ($order['id'] !== $id) {
                continue;
            }
            if ($order['job_status'] === 'Completed' || $order['job_status'] === 'Voided') {
                return ['error' => "Order {$id} is already {$order['job_status']}."];
            }
            if (! empty($order['assigned_staff_id']) && (int) $order['assigned_staff_id'] !== $actor->id) {
                return ['error' => "{$id} is already claimed by {$order['assigned_staff_name']}."];
            }

            $order['assigned_staff_id'] = $actor->id;
            $order['assigned_staff_name'] = $actor->name;
            $order['claimed_at'] = Carbon::now()->format('M d · g:i A');

            AuditLog::record($state, $actor->name, $actor->roleShort(), 'Claimed Print Task', $id);
            $store->write($state);

            return ['message' => "You claimed {$id}. Other staff are now locked from duplicating this job."];
        }

        return ['error' => 'Order not found.'];
    }

    public static function releaseTask(string $id, User $actor): array
    {
        $store = app(ShopStore::class);
        $state = $store->read();

        foreach ($state['orders'] as &$order) {
            if ($order['id'] !== $id) {
                continue;
            }
            if ((int) ($order['assigned_staff_id'] ?? 0) !== $actor->id) {
                return ['error' => 'Only the assigned staff member can release this task.'];
            }
            if ($order['job_status'] === 'Completed') {
                return ['error' => 'Completed orders cannot be released.'];
            }

            $order['assigned_staff_id'] = null;
            $order['assigned_staff_name'] = null;
            $order['claimed_at'] = null;
            if ($order['job_status'] === 'In Production') {
                $order['job_status'] = 'Pending';
            }

            AuditLog::record($state, $actor->name, $actor->roleShort(), 'Released Print Task', $id);
            $store->write($state);

            return ['message' => "Released {$id} back to the unassigned queue."];
        }

        return ['error' => 'Order not found.'];
    }

    public static function updateJobStatus(string $id, string $status, User $actor): array
    {
        $store = app(ShopStore::class);
        $state = $store->read();

        foreach ($state['orders'] as &$order) {
            if ($order['id'] !== $id) {
                continue;
            }

            $assignedId = $order['assigned_staff_id'] ?? null;
            if (empty($assignedId)) {
                return ['error' => "Claim {$id} first before updating its print status."];
            }
            if ((int) $assignedId !== $actor->id) {
                return ['error' => "{$id} is locked by {$order['assigned_staff_name']}."];
            }

            $order['job_status'] = $status;
            if ($status === 'Completed') {
                $order['completed_at'] = Carbon::now()->format('M d, Y · g:i A');
                $order['completed_date'] = Carbon::today()->toDateString();
            }
            AuditLog::record($state, $actor->name, $actor->roleShort(), 'Updated Job Status', "{$id} → {$status}");
            $store->write($state);
            return ['message' => "{$id} moved to {$status}."];
        }

        return ['error' => 'Order not found.'];
    }

    public static function markNotified(string $id, User $actor): ?string
    {
        $store = app(ShopStore::class);
        $state = $store->read();

        foreach ($state['orders'] as &$order) {
            if ($order['id'] !== $id) {
                continue;
            }
            $order['notified_at'] = Carbon::now()->format('M d · g:i A');
            AuditLog::record($state, $actor->name, $actor->roleShort(), 'Marked Customer Notified', $id);
            $store->write($state);
            return "Marked {$order['customer_name']} notified for {$id}.";
        }

        return null;
    }
}
