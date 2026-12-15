<?php

namespace App\Models;

use App\Services\ShopStore;
use Illuminate\Support\Carbon;

class InventoryItem
{
    public static function all(): array
    {
        return app(ShopStore::class)->read()['inventory'];
    }

    public static function movements(int $limit = 25): array
    {
        return array_slice(app(ShopStore::class)->read()['inventory_transactions'], 0, $limit);
    }

    public static function create(array $data, User $actor): array
    {
        $store = app(ShopStore::class);
        $state = $store->read();
        $id = $store->nextCode($state, 'material', 'MAT-', 3);

        $cur = round((float) $data['current_stock'], 2);
        $min = round((float) $data['min_stock'], 2);

        $item = [
            'id' => $id,
            'name' => trim($data['name']),
            'category' => trim($data['category']),
            'unit' => trim($data['unit']),
            'current_stock' => $cur,
            'min_stock' => $min,
            'unit_cost' => round((float) $data['unit_cost'], 2),
            'status' => ShopStore::stockStatus($cur, $min),
        ];

        array_unshift($state['inventory'], $item);
        AuditLog::record($state, $actor->name, $actor->roleShort(), 'Added Material', "{$id} · {$item['name']}");
        $store->write($state);

        return $item;
    }

    public static function logUsage(array $data, User $actor): array
    {
        $store = app(ShopStore::class);
        $state = $store->read();

        foreach ($state['inventory'] as &$mat) {
            if ($mat['id'] !== $data['material_id']) {
                continue;
            }
            $qty = round((float) $data['quantity'], 2);
            if ($qty > $mat['current_stock']) {
                return ['error' => "Insufficient stock. Available: {$mat['current_stock']} {$mat['unit']}."];
            }
            $mat['current_stock'] = round($mat['current_stock'] - $qty, 2);
            $mat['status'] = ShopStore::stockStatus($mat['current_stock'], $mat['min_stock']);

            $txId = $store->nextCode($state, 'transaction', 'TXN-', 4);
            $ref = ! empty($data['order_id']) ? 'Order #' . $data['order_id'] : (trim((string) ($data['remarks'] ?? '')) ?: 'Production Usage');
            array_unshift($state['inventory_transactions'], [
                'id' => $txId,
                'date' => Carbon::now()->format('M d, Y · g:i A'),
                'item' => $mat['name'],
                'type' => 'Usage',
                'qty' => '-' . $qty . ' ' . $mat['unit'],
                'ref' => $ref,
                'by' => $actor->name,
            ]);

            AuditLog::record($state, $actor->name, $actor->roleShort(), 'Logged Material Usage', "{$mat['name']} (-{$qty} {$mat['unit']})");
            $store->write($state);
            return ['message' => "Deducted {$qty} {$mat['unit']} of {$mat['name']}."];
        }

        return ['error' => 'Material not found.'];
    }

    public static function recordDelivery(array $data, User $actor): array
    {
        $store = app(ShopStore::class);
        $state = $store->read();

        foreach ($state['inventory'] as &$mat) {
            if ($mat['id'] !== $data['material_id']) {
                continue;
            }
            $qty = round((float) $data['quantity'], 2);
            $mat['current_stock'] = round($mat['current_stock'] + $qty, 2);
            $mat['status'] = ShopStore::stockStatus($mat['current_stock'], $mat['min_stock']);

            $txId = $store->nextCode($state, 'transaction', 'TXN-', 4);
            $ref = ! empty($data['po_id']) ? $data['po_id'] : (trim((string) ($data['remarks'] ?? '')) ?: 'Supplier Delivery');
            array_unshift($state['inventory_transactions'], [
                'id' => $txId,
                'date' => Carbon::now()->format('M d, Y · g:i A'),
                'item' => $mat['name'],
                'type' => 'Restock',
                'qty' => '+' . $qty . ' ' . $mat['unit'],
                'ref' => $ref,
                'by' => $actor->name,
            ]);

            if (! empty($data['po_id'])) {
                foreach ($state['purchase_orders'] as &$po) {
                    if ($po['id'] === $data['po_id']) {
                        if (! empty($po['auto_restocked']) || $po['status'] === PurchaseOrder::STATUS_COMPLETED) {
                            return ['error' => "Purchase Order {$po['id']} was already completed and restocked."];
                        }
                        $po['status'] = PurchaseOrder::STATUS_COMPLETED;
                        $po['auto_restocked'] = true;
                        $po['completed_at'] = Carbon::now()->format('M d, Y · g:i A');
                        $po['received_at'] = Carbon::now()->format('M d, Y');
                        break;
                    }
                }
                unset($po);
            }

            AuditLog::record($state, $actor->name, $actor->roleShort(), 'Recorded Stock Delivery', "{$mat['name']} (+{$qty} {$mat['unit']})");
            $store->write($state);
            return ['message' => "Added {$qty} {$mat['unit']} to {$mat['name']}."];
        }

        return ['error' => 'Material not found.'];
    }

    public static function updatePrice(string $id, float $unitCost, User $actor): ?array
    {
        $store = app(ShopStore::class);
        $state = $store->read();

        foreach ($state['inventory'] as &$mat) {
            if ($mat['id'] !== $id) {
                continue;
            }
            $old = (float) ($mat['unit_cost'] ?? 0);
            $mat['unit_cost'] = round($unitCost, 2);
            AuditLog::record(
                $state,
                $actor->name,
                $actor->roleShort(),
                'Updated Material Price',
                "{$mat['name']} (₱" . number_format($old, 2) . ' → ₱' . number_format($mat['unit_cost'], 2) . "/{$mat['unit']})"
            );
            $store->write($state);
            return $mat;
        }

        return null;
    }
}
