<?php

namespace App\Models;

use App\Services\ShopStore;
use Illuminate\Support\Carbon;

class PurchaseOrder
{
    public const STATUS_PENDING = 'Pending';
    public const STATUS_CONFIRMED = 'Confirmed';
    public const STATUS_READY_TO_SHIP = 'Ready to Ship';
    public const STATUS_COMPLETED = 'Completed';
    public const STATUS_DECLINED = 'Declined';

    public static function all(): array
    {
        return app(ShopStore::class)->read()['purchase_orders'];
    }

    public static function approved(): array
    {
        return array_values(array_filter(
            self::all(),
            fn ($po) => in_array($po['status'], [self::STATUS_CONFIRMED, self::STATUS_READY_TO_SHIP], true)
        ));
    }

    public static function create(array $data, User $actor): array
    {
        $store = app(ShopStore::class);
        $state = $store->read();

        $supplier = collect($state['suppliers'])->firstWhere('id', $data['supplier_id']);
        if (! $supplier) {
            return ['error' => 'Please add and select a supplier first.'];
        }

        $material = null;
        if (! empty($data['material_id'])) {
            $material = collect($state['inventory'])->firstWhere('id', $data['material_id']);
            if (! $material) {
                return ['error' => 'Selected material was not found in inventory.'];
            }
        }

        $qty = round((float) ($data['quantity'] ?? 0), 2);
        $summary = $material
            ? "{$material['name']} ({$qty} {$material['unit']})"
            : trim((string) ($data['items_summary'] ?? ''));

        if ($summary === '') {
            return ['error' => 'Please select a material and quantity.'];
        }

        $id = $store->nextCode($state, 'po', 'PO-', 4);
        $status = $actor->hasRole(User::ROLE_OWNER) ? self::STATUS_CONFIRMED : self::STATUS_PENDING;

        $po = [
            'id' => $id,
            'supplier_id' => $supplier['id'],
            'supplier_name' => $supplier['name'],
            'material_id' => $material ? $material['id'] : null,
            'material_name' => $material ? $material['name'] : null,
            'material_unit' => $material ? $material['unit'] : null,
            'quantity' => $qty,
            'items_summary' => $summary,
            'notes' => trim((string) ($data['notes'] ?? '')),
            'total_cost' => round((float) $data['total_cost'], 2),
            'status' => $status,
            'requested_by' => $actor->name,
            'created_at' => Carbon::now()->format('M d, Y · g:i A'),
            'completed_at' => null,
            'auto_restocked' => false,
        ];

        array_unshift($state['purchase_orders'], $po);
        AuditLog::record($state, $actor->name, $actor->roleShort(), 'Requested Re-Supply', "{$id} · {$summary} ({$status})");
        $store->write($state);

        return ['po' => $po];
    }

    public static function transition(string $id, string $nextStatus, User $actor): array
    {
        $allowedTransitions = [
            self::STATUS_PENDING => [self::STATUS_CONFIRMED, self::STATUS_DECLINED],
            self::STATUS_CONFIRMED => [self::STATUS_READY_TO_SHIP, self::STATUS_COMPLETED],
            self::STATUS_READY_TO_SHIP => [self::STATUS_COMPLETED],
        ];

        $store = app(ShopStore::class);
        $state = $store->read();

        foreach ($state['purchase_orders'] as &$po) {
            if ($po['id'] !== $id) {
                continue;
            }

            $current = $po['status'];
            if (! in_array($nextStatus, $allowedTransitions[$current] ?? [], true)) {
                return ['error' => "Cannot move {$id} from {$current} to {$nextStatus}."];
            }

            $po['status'] = $nextStatus;
            $restockNote = '';

            // When Completed by Admin/Owner -> automatically refill the linked inventory material!
            if ($nextStatus === self::STATUS_COMPLETED) {
                $po['completed_at'] = Carbon::now()->format('M d, Y · g:i A');

                if (! empty($po['material_id']) && ($po['quantity'] ?? 0) > 0 && empty($po['auto_restocked'])) {
                    foreach ($state['inventory'] as &$mat) {
                        if ($mat['id'] === $po['material_id']) {
                            $qty = (float) $po['quantity'];
                            $mat['current_stock'] = round($mat['current_stock'] + $qty, 2);
                            $mat['status'] = ShopStore::stockStatus($mat['current_stock'], $mat['min_stock']);

                            $txId = $store->nextCode($state, 'transaction', 'TXN-', 4);
                            array_unshift($state['inventory_transactions'], [
                                'id' => $txId,
                                'date' => Carbon::now()->format('M d, Y · g:i A'),
                                'item' => $mat['name'],
                                'type' => 'Restock',
                                'qty' => "+{$qty} {$mat['unit']}",
                                'ref' => "Auto-Restock ({$id})",
                                'by' => $actor->name,
                            ]);

                            $po['auto_restocked'] = true;
                            $restockNote = " Inventory auto-refilled (+{$qty} {$mat['unit']} {$mat['name']}).";
                            break;
                        }
                    }
                    unset($mat);
                }
            }

            AuditLog::record($state, $actor->name, $actor->roleShort(), "Re-Supply {$nextStatus}", "{$id} · {$po['items_summary']}");
            $store->write($state);

            return ['message' => "{$id} marked {$nextStatus}.{$restockNote}"];
        }

        return ['error' => 'Re-supply order not found.'];
    }
}
