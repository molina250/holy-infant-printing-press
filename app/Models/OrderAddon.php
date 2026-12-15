<?php

namespace App\Models;

use App\Services\ShopStore;

class OrderAddon
{
    public static function all(bool $onlyActive = false): array
    {
        $addons = app(ShopStore::class)->read()['addons'] ?? [];
        if ($onlyActive) {
            return array_values(array_filter($addons, fn ($a) => $a['is_active'] ?? true));
        }
        return $addons;
    }

    public static function create(array $data, User $actor): array
    {
        $store = app(ShopStore::class);
        $state = $store->read();
        $id = $store->nextCode($state, 'addon', 'ADD-', 3);

        $addon = [
            'id' => $id,
            'name' => trim($data['name']),
            'price' => round((float) $data['price'], 2),
            'charge_type' => ($data['charge_type'] ?? 'flat') === 'per_unit' ? 'per_unit' : 'flat',
            'is_active' => true,
        ];

        array_unshift($state['addons'], $addon);
        AuditLog::record($state, $actor->name, $actor->roleShort(), 'Added Finishing/Rush Add-on', "{$addon['name']} (₱" . number_format($addon['price'], 2) . ')');
        $store->write($state);

        return $addon;
    }

    public static function deleteById(string $id, User $actor): void
    {
        $store = app(ShopStore::class);
        $state = $store->read();
        $state['addons'] = array_values(array_filter($state['addons'] ?? [], fn ($a) => $a['id'] !== $id));
        AuditLog::record($state, $actor->name, $actor->roleShort(), 'Deleted Add-on', $id);
        $store->write($state);
    }
}
