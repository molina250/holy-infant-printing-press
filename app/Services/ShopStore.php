<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ShopStore
{
    private const CACHE_KEY = 'holy_infant_shop_state_v1';
    private ?array $cache = null;

    public function defaultState(): array
    {
        return [
            'counters' => [
                'order' => 0,
                'customer' => 0,
                'payment' => 0,
                'material' => 0,
                'supplier' => 0,
                'po' => 0,
                'service' => 0,
                'addon' => 0,
                'adjustment' => 0,
                'transaction' => 0,
                'closing' => 0,
                'audit' => 0,
            ],
            'settings' => [
                'discount_card_percent' => 10,
            ],
            'services' => [],
            'addons' => [],
            'customers' => [],
            'orders' => [],
            'payments' => [],
            'inventory' => [],
            'inventory_transactions' => [],
            'suppliers' => [],
            'purchase_orders' => [],
            'stock_adjustments' => [],
            'cash_closings' => [],
            'audit_logs' => [],
        ];
    }

    public function read(): array
    {
        if ($this->cache !== null) {
            return $this->cache;
        }

        $cached = Cache::get(self::CACHE_KEY);
        if (is_array($cached)) {
            return $this->cache = $cached;
        }

        $state = $this->defaultState();

        if (! Schema::hasTable('shop_settings')) {
            return $this->cache = $state;
        }

        // 1. Settings & Counters
        $settingsRows = DB::table('shop_settings')->pluck('value', 'key');
        if (isset($settingsRows['counters'])) {
            $decoded = json_decode((string) $settingsRows['counters'], true);
            if (is_array($decoded)) {
                $state['counters'] = array_merge($state['counters'], $decoded);
            }
        }
        if (isset($settingsRows['discount_card_percent'])) {
            $state['settings']['discount_card_percent'] = (float) $settingsRows['discount_card_percent'];
        }

        // 2. Services & Add-ons
        $state['services'] = DB::table('product_services')->orderBy('sort_order')->get()->map(fn ($r) => [
            'id' => $r->id,
            'name' => $r->name,
            'category' => $r->category,
            'unit' => $r->unit,
            'base_price' => (float) $r->base_price,
            'colored_price' => (float) $r->colored_price,
            'is_active' => (bool) $r->is_active,
        ])->all();

        if (Schema::hasTable('order_addons')) {
            $state['addons'] = DB::table('order_addons')->orderBy('sort_order')->get()->map(fn ($r) => [
                'id' => $r->id,
                'name' => $r->name,
                'price' => (float) $r->price,
                'charge_type' => $r->charge_type,
                'is_active' => (bool) $r->is_active,
            ])->all();
        }

        // 3. Customers
        $state['customers'] = DB::table('customers')->orderBy('sort_order')->get()->map(fn ($r) => [
            'id' => $r->id,
            'name' => $r->name,
            'channel' => $r->channel,
            'phone' => (string) $r->phone,
            'email' => (string) $r->email,
            'facebook_name' => (string) $r->facebook_name,
            'address' => (string) $r->address,
            'notes' => (string) ($r->notes ?? ''),
            'created_by' => (string) $r->created_by,
            'created_at' => (string) $r->created_at_label,
        ])->all();

        // 4. Inventory Items
        $state['inventory'] = DB::table('inventory_items')->orderBy('sort_order')->get()->map(fn ($r) => [
            'id' => $r->id,
            'name' => $r->name,
            'category' => $r->category,
            'unit' => $r->unit,
            'current_stock' => (float) $r->current_stock,
            'min_stock' => (float) $r->min_stock,
            'unit_cost' => (float) $r->unit_cost,
            'status' => $r->status,
        ])->all();

        // 5. Suppliers
        $state['suppliers'] = DB::table('suppliers')->orderBy('sort_order')->get()->map(fn ($r) => [
            'id' => $r->id,
            'name' => $r->name,
            'contact_person' => (string) $r->contact_person,
            'phone' => (string) $r->phone,
            'address' => (string) $r->address,
            'materials' => (string) ($r->materials ?? ''),
        ])->all();

        // 6. Orders (+ itemized order_items)
        $itemsByOrder = [];
        if (Schema::hasTable('order_items')) {
            foreach (DB::table('order_items')->orderBy('sort_order')->get() as $it) {
                $itemsByOrder[$it->order_id][] = [
                    'service_id' => $it->service_id,
                    'service_name' => $it->service_name,
                    'color_mode' => $it->color_mode,
                    'color_label' => $it->color_label,
                    'size_specs' => $it->size_specs,
                    'quantity' => (float) $it->quantity,
                    'unit_price' => (float) $it->unit_price,
                    'service_subtotal' => (float) $it->service_subtotal,
                    'material_id' => $it->material_id,
                    'material_name' => $it->material_name,
                    'material_qty' => (float) $it->material_qty,
                    'material_unit_cost' => (float) $it->material_unit_cost,
                    'material_cost' => (float) $it->material_cost,
                    'addon_id' => $it->addon_id ?? null,
                    'addon_name' => $it->addon_name ?? null,
                    'addon_cost' => (float) ($it->addon_cost ?? 0),
                    'line_total' => (float) $it->line_total,
                    'design_notes' => (string) ($it->design_notes ?? ''),
                    'file_name' => (string) ($it->file_name ?? ''),
                    'file_source' => (string) ($it->file_source ?? ''),
                ];
            }
        }

        $state['orders'] = DB::table('orders')->orderBy('sort_order')->get()->map(fn ($r) => [
            'id' => $r->id,
            'customer_id' => $r->customer_id,
            'customer_name' => $r->customer_name,
            'customer_phone' => (string) $r->customer_phone,
            'customer_email' => (string) $r->customer_email,
            'keypad_phone' => (bool) $r->keypad_phone,
            'channel' => $r->channel,
            'service_id' => $r->service_id,
            'service_name' => $r->service_name,
            'color_mode' => $r->color_mode,
            'color_label' => $r->color_label,
            'material_name' => $r->material_name,
            'material_qty' => (float) $r->material_qty,
            'material_cost' => (float) $r->material_cost,
            'addon_cost' => (float) ($r->addon_cost ?? 0),
            'size_specs' => $r->size_specs,
            'quantity' => (float) $r->quantity,
            'unit_price' => (float) $r->unit_price,
            'service_subtotal' => (float) $r->service_subtotal,
            'subtotal' => (float) $r->subtotal,
            'discount_type' => $r->discount_type,
            'discount_percent' => (float) $r->discount_percent,
            'discount_amount' => (float) $r->discount_amount,
            'requested_discount' => (float) $r->requested_discount,
            'discount_status' => $r->discount_status,
            'total_amount' => (float) $r->total_amount,
            'amount_paid' => (float) $r->amount_paid,
            'payment_status' => $r->payment_status,
            'job_status' => $r->job_status,
            'design_notes' => (string) ($r->design_notes ?? ''),
            'file_name' => (string) ($r->file_name ?? ''),
            'file_source' => (string) ($r->file_source ?? ''),
            'pickup_date' => (string) $r->pickup_date,
            'void_requested' => (bool) $r->void_requested,
            'notified_at' => $r->notified_at,
            'assigned_staff_id' => $r->assigned_staff_id ? (int) $r->assigned_staff_id : null,
            'assigned_staff_name' => $r->assigned_staff_name,
            'claimed_at' => $r->claimed_at,
            'completed_by_id' => $r->completed_by_id ? (int) $r->completed_by_id : null,
            'completed_by_name' => $r->completed_by_name,
            'completed_at' => $r->completed_at,
            'completed_date' => $r->completed_date,
            'created_by' => (string) $r->created_by,
            'created_at' => (string) $r->created_at_label,
            'created_date' => (string) $r->created_date,
            'items' => $itemsByOrder[$r->id] ?? [],
        ])->all();

        // 7. Payments
        $state['payments'] = DB::table('payments')->orderBy('sort_order')->get()->map(fn ($r) => [
            'id' => $r->id,
            'order_id' => $r->order_id,
            'customer_name' => $r->customer_name,
            'item_summary' => $r->item_summary,
            'method' => $r->method,
            'amount' => (float) $r->amount,
            'order_total' => (float) $r->order_total,
            'balance_after' => (float) $r->balance_after,
            'reference_number' => (string) $r->reference_number,
            'recorded_by' => (string) $r->recorded_by,
            'paid_at' => (string) $r->paid_at,
            'paid_date' => (string) $r->paid_date,
        ])->all();

        // 8. Inventory Transactions
        $state['inventory_transactions'] = DB::table('inventory_transactions')->orderBy('sort_order')->get()->map(fn ($r) => [
            'id' => $r->id,
            'date' => (string) $r->date_label,
            'item' => $r->item,
            'type' => $r->type,
            'qty' => $r->qty,
            'ref' => (string) $r->ref,
            'by' => (string) $r->by_user,
        ])->all();

        // 9. Purchase Orders
        $state['purchase_orders'] = DB::table('purchase_orders')->orderBy('sort_order')->get()->map(fn ($r) => [
            'id' => $r->id,
            'supplier_id' => $r->supplier_id,
            'supplier_name' => $r->supplier_name,
            'material_id' => $r->material_id,
            'material_name' => $r->material_name,
            'material_unit' => $r->material_unit,
            'quantity' => (float) $r->quantity,
            'items_summary' => $r->items_summary,
            'notes' => (string) ($r->notes ?? ''),
            'total_cost' => (float) $r->total_cost,
            'status' => $r->status,
            'requested_by' => (string) $r->requested_by,
            'created_at' => (string) $r->created_at_label,
            'completed_at' => $r->completed_at,
            'received_at' => $r->received_at,
            'auto_restocked' => (bool) $r->auto_restocked,
        ])->all();

        // 10. Stock Adjustments
        $state['stock_adjustments'] = DB::table('stock_adjustments')->orderBy('sort_order')->get()->map(fn ($r) => [
            'id' => $r->id,
            'material_id' => $r->material_id,
            'material_name' => $r->material_name,
            'unit' => $r->unit,
            'delta' => (float) $r->delta,
            'reason' => $r->reason,
            'requested_by' => (string) $r->requested_by,
            'status' => $r->status,
            'created_at' => (string) $r->created_at_label,
        ])->all();

        // 10b. Cash Closings
        if (Schema::hasTable('cash_closings')) {
            $state['cash_closings'] = DB::table('cash_closings')->orderBy('sort_order')->get()->map(fn ($r) => [
                'id' => $r->id,
                'closing_date' => (string) $r->closing_date,
                'submitted_by' => (string) $r->submitted_by,
                'expected_cash' => (float) $r->expected_cash,
                'actual_cash' => (float) $r->actual_cash,
                'variance' => (float) $r->variance,
                'status' => (string) $r->status,
                'ewallet_total' => (float) $r->ewallet_total,
                'grand_total' => (float) $r->grand_total,
                'remarks' => (string) ($r->remarks ?? ''),
                'submitted_at' => (string) $r->submitted_at_label,
            ])->all();
        }

        // 11. Audit Logs
        $state['audit_logs'] = DB::table('audit_logs')->orderBy('sort_order')->get()->map(fn ($r) => [
            'id' => $r->id,
            'time' => (string) $r->time_label,
            'user' => (string) $r->user_name,
            'role' => (string) $r->role,
            'action' => $r->action,
            'target' => (string) ($r->target ?? ''),
        ])->all();

        Cache::put(self::CACHE_KEY, $state, 180);

        return $this->cache = $state;
    }

    public function write(array $state, bool $forceAll = false): void
    {
        $prev = $forceAll ? null : ($this->cache ?? Cache::get(self::CACHE_KEY));
        $now = Carbon::now();

        $changed = fn (string $key): bool => $forceAll
            || ! is_array($prev)
            || ($prev[$key] ?? null) !== ($state[$key] ?? null);

        DB::transaction(function () use ($state, $now, $changed) {
            // Settings & counters
            if ($changed('counters') || $changed('settings')) {
                $actorId = auth()->id();
                DB::table('shop_settings')->upsert([
                    ['key' => 'counters', 'value' => json_encode($state['counters'] ?? []), 'updated_by_id' => $actorId, 'created_at' => $now, 'updated_at' => $now],
                    ['key' => 'discount_card_percent', 'value' => (string) ($state['settings']['discount_card_percent'] ?? 10), 'updated_by_id' => $actorId, 'created_at' => $now, 'updated_at' => $now],
                ], ['key'], ['value', 'updated_by_id', 'updated_at']);
            }

            if ($changed('services')) {
                $this->syncTable('product_services', array_map(fn ($r, $i) => [
                    'id' => $r['id'],
                    'sort_order' => $i,
                    'name' => $r['name'],
                    'category' => $r['category'],
                    'unit' => $r['unit'],
                    'base_price' => (float) ($r['base_price'] ?? 0),
                    'colored_price' => (float) ($r['colored_price'] ?? $r['base_price'] ?? 0),
                    'is_active' => (bool) ($r['is_active'] ?? true),
                    'created_at' => $now,
                    'updated_at' => $now,
                ], $state['services'] ?? [], array_keys($state['services'] ?? [])));
            }

            if ($changed('addons')) {
                $this->syncTable('order_addons', array_map(fn ($r, $i) => [
                    'id' => $r['id'],
                    'sort_order' => $i,
                    'name' => $r['name'],
                    'price' => (float) ($r['price'] ?? 0),
                    'charge_type' => $r['charge_type'] ?? 'flat',
                    'is_active' => (bool) ($r['is_active'] ?? true),
                    'created_at' => $now,
                    'updated_at' => $now,
                ], $state['addons'] ?? [], array_keys($state['addons'] ?? [])));
            }

            if ($changed('customers')) {
                $this->syncTable('customers', array_map(fn ($r, $i) => [
                    'id' => $r['id'],
                    'sort_order' => $i,
                    'name' => $r['name'],
                    'channel' => $r['channel'] ?? 'Walk-in',
                    'phone' => (string) ($r['phone'] ?? ''),
                    'email' => (string) ($r['email'] ?? ''),
                    'facebook_name' => (string) ($r['facebook_name'] ?? ''),
                    'address' => (string) ($r['address'] ?? ''),
                    'notes' => (string) ($r['notes'] ?? ''),
                    'created_by' => (string) ($r['created_by'] ?? ''),
                    'created_at_label' => (string) ($r['created_at'] ?? ''),
                    'created_at' => $now,
                    'updated_at' => $now,
                ], $state['customers'] ?? [], array_keys($state['customers'] ?? [])));
            }

            if ($changed('inventory')) {
                $this->syncTable('inventory_items', array_map(fn ($r, $i) => [
                    'id' => $r['id'],
                    'sort_order' => $i,
                    'name' => $r['name'],
                    'category' => $r['category'],
                    'unit' => $r['unit'],
                    'current_stock' => (float) ($r['current_stock'] ?? 0),
                    'min_stock' => (float) ($r['min_stock'] ?? 0),
                    'unit_cost' => (float) ($r['unit_cost'] ?? 0),
                    'status' => $r['status'] ?? 'In Stock',
                    'created_at' => $now,
                    'updated_at' => $now,
                ], $state['inventory'] ?? [], array_keys($state['inventory'] ?? [])));
            }

            if ($changed('suppliers')) {
                $this->syncTable('suppliers', array_map(fn ($r, $i) => [
                    'id' => $r['id'],
                    'sort_order' => $i,
                    'name' => $r['name'],
                    'contact_person' => (string) ($r['contact_person'] ?? ''),
                    'phone' => (string) ($r['phone'] ?? ''),
                    'address' => (string) ($r['address'] ?? ''),
                    'materials' => (string) ($r['materials'] ?? ''),
                    'created_at' => $now,
                    'updated_at' => $now,
                ], $state['suppliers'] ?? [], array_keys($state['suppliers'] ?? [])));
            }

            if ($changed('orders')) {
                $this->syncTable('orders', array_map(fn ($r, $i) => [
                    'id' => $r['id'],
                    'sort_order' => $i,
                    'customer_id' => $r['customer_id'] ?? null,
                    'customer_name' => $r['customer_name'],
                    'customer_phone' => (string) ($r['customer_phone'] ?? ''),
                    'customer_email' => (string) ($r['customer_email'] ?? ''),
                    'keypad_phone' => (bool) ($r['keypad_phone'] ?? false),
                    'channel' => $r['channel'] ?? 'Walk-in',
                    'service_id' => $r['service_id'] ?? null,
                    'service_name' => $r['service_name'],
                    'color_mode' => $r['color_mode'] ?? 'bw',
                    'color_label' => $r['color_label'] ?? 'Black & White',
                    'material_name' => $r['material_name'] ?? null,
                    'material_qty' => (float) ($r['material_qty'] ?? 0),
                    'material_cost' => (float) ($r['material_cost'] ?? 0),
                    'addon_cost' => (float) ($r['addon_cost'] ?? 0),
                    'size_specs' => (string) ($r['size_specs'] ?? ''),
                    'quantity' => (float) ($r['quantity'] ?? 1),
                    'unit_price' => (float) ($r['unit_price'] ?? 0),
                    'service_subtotal' => (float) ($r['service_subtotal'] ?? 0),
                    'subtotal' => (float) ($r['subtotal'] ?? 0),
                    'discount_type' => $r['discount_type'] ?? 'none',
                    'discount_percent' => (float) ($r['discount_percent'] ?? 0),
                    'discount_amount' => (float) ($r['discount_amount'] ?? 0),
                    'requested_discount' => (float) ($r['requested_discount'] ?? 0),
                    'discount_status' => $r['discount_status'] ?? 'none',
                    'total_amount' => (float) ($r['total_amount'] ?? 0),
                    'amount_paid' => (float) ($r['amount_paid'] ?? 0),
                    'payment_status' => $r['payment_status'] ?? 'Unpaid',
                    'job_status' => $r['job_status'] ?? 'Pending',
                    'design_notes' => (string) ($r['design_notes'] ?? ''),
                    'file_name' => (string) ($r['file_name'] ?? ''),
                    'file_source' => (string) ($r['file_source'] ?? ''),
                    'pickup_date' => (string) ($r['pickup_date'] ?? ''),
                    'void_requested' => (bool) ($r['void_requested'] ?? false),
                    'notified_at' => $r['notified_at'] ?? null,
                    'assigned_staff_id' => $r['assigned_staff_id'] ?? null,
                    'assigned_staff_name' => $r['assigned_staff_name'] ?? null,
                    'claimed_at' => $r['claimed_at'] ?? null,
                    'completed_by_id' => $r['completed_by_id'] ?? null,
                    'completed_by_name' => $r['completed_by_name'] ?? null,
                    'completed_at' => $r['completed_at'] ?? null,
                    'completed_date' => $r['completed_date'] ?? null,
                    'created_by' => (string) ($r['created_by'] ?? ''),
                    'created_at_label' => (string) ($r['created_at'] ?? ''),
                    'created_date' => (string) ($r['created_date'] ?? ''),
                    'created_at' => $now,
                    'updated_at' => $now,
                ], $state['orders'] ?? [], array_keys($state['orders'] ?? [])));

                $itemRows = [];
                foreach ($state['orders'] ?? [] as $ord) {
                    foreach ($ord['items'] ?? [] as $idx => $it) {
                        $itemRows[] = [
                            'order_id' => $ord['id'],
                            'sort_order' => $idx,
                            'service_id' => $it['service_id'] ?? null,
                            'service_name' => $it['service_name'] ?? '',
                            'color_mode' => $it['color_mode'] ?? 'bw',
                            'color_label' => $it['color_label'] ?? 'Black & White',
                            'size_specs' => (string) ($it['size_specs'] ?? ''),
                            'quantity' => (float) ($it['quantity'] ?? 1),
                            'unit_price' => (float) ($it['unit_price'] ?? 0),
                            'service_subtotal' => (float) ($it['service_subtotal'] ?? 0),
                            'material_id' => $it['material_id'] ?? null,
                            'material_name' => $it['material_name'] ?? null,
                            'material_qty' => (float) ($it['material_qty'] ?? 0),
                            'material_unit_cost' => (float) ($it['material_unit_cost'] ?? 0),
                            'material_cost' => (float) ($it['material_cost'] ?? 0),
                            'addon_id' => $it['addon_id'] ?? null,
                            'addon_name' => $it['addon_name'] ?? null,
                            'addon_cost' => (float) ($it['addon_cost'] ?? 0),
                            'line_total' => (float) ($it['line_total'] ?? 0),
                            'design_notes' => (string) ($it['design_notes'] ?? ''),
                            'file_name' => (string) ($it['file_name'] ?? ''),
                            'file_source' => (string) ($it['file_source'] ?? ''),
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                }
                $this->replaceTable('order_items', $itemRows);
            }

            if ($changed('payments')) {
                $this->syncTable('payments', array_map(fn ($r, $i) => [
                    'id' => $r['id'],
                    'sort_order' => $i,
                    'order_id' => $r['order_id'],
                    'customer_name' => $r['customer_name'],
                    'item_summary' => $r['item_summary'],
                    'method' => $r['method'] ?? 'Cash',
                    'amount' => (float) ($r['amount'] ?? 0),
                    'order_total' => (float) ($r['order_total'] ?? 0),
                    'balance_after' => (float) ($r['balance_after'] ?? 0),
                    'reference_number' => (string) ($r['reference_number'] ?? ''),
                    'recorded_by' => (string) ($r['recorded_by'] ?? ''),
                    'paid_at' => (string) ($r['paid_at'] ?? ''),
                    'paid_date' => (string) ($r['paid_date'] ?? ''),
                    'created_at' => $now,
                    'updated_at' => $now,
                ], $state['payments'] ?? [], array_keys($state['payments'] ?? [])));
            }

            if ($changed('inventory_transactions')) {
                $matIdByName = [];
                foreach ($state['inventory'] ?? [] as $m) {
                    $matIdByName[$m['name']] = $m['id'];
                }
                $this->syncTable('inventory_transactions', array_map(fn ($r, $i) => [
                    'id' => $r['id'],
                    'material_id' => $r['material_id'] ?? ($matIdByName[$r['item'] ?? ''] ?? null),
                    'sort_order' => $i,
                    'date_label' => (string) ($r['date'] ?? ''),
                    'item' => $r['item'],
                    'type' => $r['type'],
                    'qty' => (string) $r['qty'],
                    'ref' => (string) ($r['ref'] ?? ''),
                    'by_user' => (string) ($r['by'] ?? ''),
                    'created_at' => $now,
                    'updated_at' => $now,
                ], $state['inventory_transactions'] ?? [], array_keys($state['inventory_transactions'] ?? [])));
            }

            if ($changed('purchase_orders')) {
                $this->syncTable('purchase_orders', array_map(fn ($r, $i) => [
                    'id' => $r['id'],
                    'sort_order' => $i,
                    'supplier_id' => $r['supplier_id'] ?? null,
                    'supplier_name' => $r['supplier_name'],
                    'material_id' => $r['material_id'] ?? null,
                    'material_name' => $r['material_name'] ?? null,
                    'material_unit' => $r['material_unit'] ?? null,
                    'quantity' => (float) ($r['quantity'] ?? 0),
                    'items_summary' => $r['items_summary'],
                    'notes' => (string) ($r['notes'] ?? ''),
                    'total_cost' => (float) ($r['total_cost'] ?? 0),
                    'status' => $r['status'] ?? 'Pending',
                    'requested_by' => (string) ($r['requested_by'] ?? ''),
                    'created_at_label' => (string) ($r['created_at'] ?? ''),
                    'completed_at' => $r['completed_at'] ?? null,
                    'received_at' => $r['received_at'] ?? null,
                    'auto_restocked' => (bool) ($r['auto_restocked'] ?? false),
                    'created_at' => $now,
                    'updated_at' => $now,
                ], $state['purchase_orders'] ?? [], array_keys($state['purchase_orders'] ?? [])));
            }

            if ($changed('stock_adjustments')) {
                $this->syncTable('stock_adjustments', array_map(fn ($r, $i) => [
                    'id' => $r['id'],
                    'sort_order' => $i,
                    'material_id' => $r['material_id'],
                    'material_name' => $r['material_name'],
                    'unit' => $r['unit'],
                    'delta' => (float) ($r['delta'] ?? 0),
                    'reason' => $r['reason'],
                    'requested_by' => (string) ($r['requested_by'] ?? ''),
                    'status' => $r['status'] ?? 'Pending',
                    'created_at_label' => (string) ($r['created_at'] ?? ''),
                    'created_at' => $now,
                    'updated_at' => $now,
                ], $state['stock_adjustments'] ?? [], array_keys($state['stock_adjustments'] ?? [])));
            }

            if ($changed('cash_closings') && Schema::hasTable('cash_closings')) {
                $this->syncTable('cash_closings', array_map(fn ($r, $i) => [
                    'id' => $r['id'],
                    'user_id' => $r['user_id'] ?? auth()->id(),
                    'sort_order' => $i,
                    'closing_date' => (string) ($r['closing_date'] ?? ''),
                    'submitted_by' => (string) ($r['submitted_by'] ?? ''),
                    'expected_cash' => (float) ($r['expected_cash'] ?? 0),
                    'actual_cash' => (float) ($r['actual_cash'] ?? 0),
                    'variance' => (float) ($r['variance'] ?? 0),
                    'status' => (string) ($r['status'] ?? 'Balanced'),
                    'ewallet_total' => (float) ($r['ewallet_total'] ?? 0),
                    'grand_total' => (float) ($r['grand_total'] ?? 0),
                    'remarks' => (string) ($r['remarks'] ?? ''),
                    'submitted_at_label' => (string) ($r['submitted_at'] ?? ''),
                    'created_at' => $now,
                    'updated_at' => $now,
                ], $state['cash_closings'] ?? [], array_keys($state['cash_closings'] ?? [])));
            }

            if ($changed('audit_logs')) {
                $this->syncTable('audit_logs', array_map(fn ($r, $i) => [
                    'id' => $r['id'],
                    'user_id' => $r['user_id'] ?? auth()->id(),
                    'sort_order' => $i,
                    'time_label' => (string) ($r['time'] ?? ''),
                    'user_name' => (string) ($r['user'] ?? ''),
                    'role' => (string) ($r['role'] ?? ''),
                    'action' => $r['action'],
                    'target' => (string) ($r['target'] ?? ''),
                    'created_at' => $now,
                    'updated_at' => $now,
                ], $state['audit_logs'] ?? [], array_keys($state['audit_logs'] ?? [])));
            }
        });

        Cache::put(self::CACHE_KEY, $state, 180);
        $this->cache = $state;
    }

    private function syncTable(string $table, array $rows): void
    {
        if (empty($rows)) {
            DB::table($table)->delete();
            return;
        }

        $ids = array_column($rows, 'id');
        $updateCols = array_values(array_diff(array_keys($rows[0]), ['id', 'created_at']));

        foreach (array_chunk($rows, 100) as $chunk) {
            DB::table($table)->upsert($chunk, ['id'], $updateCols);
        }

        DB::table($table)->whereNotIn('id', $ids)->delete();
    }

    private function replaceTable(string $table, array $rows): void
    {
        DB::table($table)->delete();
        if (! empty($rows)) {
            foreach (array_chunk($rows, 100) as $chunk) {
                DB::table($table)->insert($chunk);
            }
        }
    }

    public function reset(): void
    {
        $this->cache = null;
        Cache::forget(self::CACHE_KEY);
        if (Schema::hasTable('shop_settings')) {
            // Delete child tables before parent tables so FK constraints stay happy
            DB::transaction(function () {
                foreach ([
                    'payments',
                    'order_items',
                    'orders',
                    'stock_adjustments',
                    'purchase_orders',
                    'inventory_transactions',
                    'inventory_items',
                    'suppliers',
                    'customers',
                    'product_services',
                    'order_addons',
                    'cash_closings',
                    'audit_logs',
                ] as $tbl) {
                    if (Schema::hasTable($tbl)) {
                        DB::table($tbl)->delete();
                    }
                }
            });
            $this->write($this->defaultState(), true);
        }
    }

    public function exportSqlBackup(): string
    {
        $tables = [
            'users',
            'shop_settings',
            'product_services',
            'order_addons',
            'customers',
            'inventory_items',
            'suppliers',
            'orders',
            'order_items',
            'payments',
            'inventory_transactions',
            'purchase_orders',
            'stock_adjustments',
            'cash_closings',
            'audit_logs',
        ];

        $pdo = DB::connection()->getPdo();
        $driver = DB::getDriverName();
        $lines = [
            '-- Holy Infant Printing Press Co. — Local Database Backup',
            '-- Generated: ' . Carbon::now()->format('Y-m-d H:i:s T'),
            '-- Database Driver: ' . strtoupper($driver),
            'BEGIN;',
            '',
        ];

        foreach ($tables as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            $rows = DB::table($table)->get();
            $lines[] = "-- Table: {$table} (" . $rows->count() . ' rows)';
            foreach ($rows as $row) {
                $arr = (array) $row;
                $cols = implode(', ', array_map(fn ($c) => '"' . $c . '"', array_keys($arr)));
                $vals = implode(', ', array_map(function ($v) use ($pdo) {
                    if ($v === null) {
                        return 'NULL';
                    }
                    if (is_bool($v)) {
                        return $v ? 'TRUE' : 'FALSE';
                    }
                    if (is_int($v) || is_float($v)) {
                        return (string) $v;
                    }
                    return $pdo->quote((string) $v);
                }, array_values($arr)));
                $lines[] = "INSERT INTO \"{$table}\" ({$cols}) VALUES ({$vals});";
            }
            $lines[] = '';
        }

        $lines[] = 'COMMIT;';
        return implode("\n", $lines) . "\n";
    }

    public function nextCode(array &$state, string $counterKey, string $prefix, int $pad = 4): string
    {
        $state['counters'][$counterKey] = ($state['counters'][$counterKey] ?? 0) + 1;
        return $prefix . str_pad((string) $state['counters'][$counterKey], $pad, '0', STR_PAD_LEFT);
    }

    public function logAudit(array &$state, string $userName, string $role, string $action, string $target): void
    {
        $id = $this->nextCode($state, 'audit', 'AUD-', 4);
        array_unshift($state['audit_logs'], [
            'id' => $id,
            'time' => Carbon::now()->format('M d, Y · g:i A'),
            'user' => $userName,
            'role' => $role,
            'action' => $action,
            'target' => $target,
        ]);
        $state['audit_logs'] = array_slice($state['audit_logs'], 0, 100);
    }

    public static function stockStatus(float $current, float $min): string
    {
        if ($current <= 0) {
            return 'Out of Stock';
        }
        if ($current <= $min) {
            return 'Low Stock';
        }
        return 'In Stock';
    }

    public static function paymentStatus(float $total, float $paid): string
    {
        if ($total <= 0 || $paid >= $total) {
            return 'Paid';
        }
        if ($paid > 0) {
            return 'Partially Paid';
        }
        return 'Unpaid';
    }
}
