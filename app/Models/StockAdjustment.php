<?php

namespace App\Models;

use App\Services\ShopStore;
use Illuminate\Support\Carbon;

class StockAdjustment
{
    public static function pending(): array
    {
        $all = app(ShopStore::class)->read()['stock_adjustments'];
        return array_values(array_filter($all, fn ($a) => $a['status'] === 'Pending'));
    }

    public static function submit(array $data, User $actor): array
    {
        $store = app(ShopStore::class);
        $state = $store->read();
        $delta = round((float) $data['delta'], 2);

        $matIndex = null;
        foreach ($state['inventory'] as $idx => $mat) {
            if ($mat['id'] === $data['material_id']) {
                $matIndex = $idx;
                break;
            }
        }
        if ($matIndex === null) {
            return ['error' => 'Material not found.'];
        }

        $matName = $state['inventory'][$matIndex]['name'];
        $matUnit = $state['inventory'][$matIndex]['unit'];

        if ($actor->hasRole(User::ROLE_OWNER)) {
            $newQty = max(0, round($state['inventory'][$matIndex]['current_stock'] + $delta, 2));
            $state['inventory'][$matIndex]['current_stock'] = $newQty;
            $state['inventory'][$matIndex]['status'] = ShopStore::stockStatus($newQty, $state['inventory'][$matIndex]['min_stock']);

            $txId = $store->nextCode($state, 'transaction', 'TXN-', 4);
            $sign = $delta > 0 ? '+' : '';
            array_unshift($state['inventory_transactions'], [
                'id' => $txId,
                'date' => Carbon::now()->format('M d, Y · g:i A'),
                'item' => $matName,
                'type' => 'Adjustment',
                'qty' => "{$sign}{$delta} {$matUnit}",
                'ref' => $data['reason'],
                'by' => $actor->name,
            ]);

            AuditLog::record($state, $actor->name, $actor->roleShort(), 'Adjusted Stock', "{$matName} ({$sign}{$delta} {$matUnit})");
            $store->write($state);
            return ['message' => "Stock adjusted for {$matName}."];
        }

        $adjId = $store->nextCode($state, 'adjustment', 'ADJ-', 4);
        array_unshift($state['stock_adjustments'], [
            'id' => $adjId,
            'material_id' => $data['material_id'],
            'material_name' => $matName,
            'unit' => $matUnit,
            'delta' => $delta,
            'reason' => trim($data['reason']),
            'requested_by' => $actor->name,
            'status' => 'Pending',
            'created_at' => Carbon::now()->format('M d, Y · g:i A'),
        ]);

        AuditLog::record($state, $actor->name, $actor->roleShort(), 'Requested Stock Adjustment', "{$adjId} · {$matName} ({$delta} {$matUnit})");
        $store->write($state);

        return ['message' => "Adjustment request {$adjId} sent to Owner for approval."];
    }

    public static function decide(string $id, string $decision, User $actor): ?string
    {
        $store = app(ShopStore::class);
        $state = $store->read();

        foreach ($state['stock_adjustments'] as &$adj) {
            if ($adj['id'] !== $id || $adj['status'] !== 'Pending') {
                continue;
            }
            if ($decision === 'approve') {
                $adj['status'] = 'Approved';
                foreach ($state['inventory'] as &$mat) {
                    if ($mat['id'] === $adj['material_id']) {
                        $mat['current_stock'] = max(0, round($mat['current_stock'] + $adj['delta'], 2));
                        $mat['status'] = ShopStore::stockStatus($mat['current_stock'], $mat['min_stock']);
                        break;
                    }
                }
                unset($mat);

                $txId = $store->nextCode($state, 'transaction', 'TXN-', 4);
                $sign = $adj['delta'] > 0 ? '+' : '';
                array_unshift($state['inventory_transactions'], [
                    'id' => $txId,
                    'date' => Carbon::now()->format('M d, Y · g:i A'),
                    'item' => $adj['material_name'],
                    'type' => 'Adjustment',
                    'qty' => "{$sign}{$adj['delta']} {$adj['unit']}",
                    'ref' => $adj['reason'] . ' (Approved)',
                    'by' => $actor->name,
                ]);
                AuditLog::record($state, $actor->name, $actor->roleShort(), 'Approved Stock Adjustment', "{$id} · {$adj['material_name']}");
                $msg = "Stock adjustment {$id} approved.";
            } else {
                $adj['status'] = 'Declined';
                AuditLog::record($state, $actor->name, $actor->roleShort(), 'Declined Stock Adjustment', $id);
                $msg = "Stock adjustment {$id} declined.";
            }
            $store->write($state);
            return $msg;
        }

        return null;
    }
}
