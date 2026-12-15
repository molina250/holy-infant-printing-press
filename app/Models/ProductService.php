<?php

namespace App\Models;

use App\Services\ShopStore;
use Illuminate\Support\Carbon;

class ProductService
{
    public static function all(bool $onlyActive = false): array
    {
        $services = app(ShopStore::class)->read()['services'];
        if ($onlyActive) {
            return array_values(array_filter($services, fn ($s) => $s['is_active'] ?? true));
        }
        return $services;
    }

    public static function create(array $data, User $actor): array
    {
        $store = app(ShopStore::class);
        $state = $store->read();
        $id = $store->nextCode($state, 'service', 'SVC-', 3);

        $base = round((float) $data['base_price'], 2);
        $colored = isset($data['colored_price']) && $data['colored_price'] !== '' && $data['colored_price'] !== null
            ? round((float) $data['colored_price'], 2)
            : $base;

        $service = [
            'id' => $id,
            'name' => trim($data['name']),
            'category' => trim($data['category']),
            'unit' => trim($data['unit']),
            'base_price' => $base,
            'colored_price' => $colored,
            'is_active' => true,
        ];

        array_unshift($state['services'], $service);
        AuditLog::record($state, $actor->name, $actor->roleShort(), 'Added Service Price', "{$service['name']} (B&W ₱" . number_format($base, 2) . ' / Colored ₱' . number_format($colored, 2) . ')');
        $store->write($state);

        return $service;
    }

    public static function updateById(string $id, array $data, User $actor): ?array
    {
        $store = app(ShopStore::class);
        $state = $store->read();

        foreach ($state['services'] as &$s) {
            if ($s['id'] !== $id) {
                continue;
            }
            $s['base_price'] = round((float) $data['base_price'], 2);
            $s['colored_price'] = isset($data['colored_price']) && $data['colored_price'] !== '' && $data['colored_price'] !== null
                ? round((float) $data['colored_price'], 2)
                : $s['base_price'];
            $s['unit'] = trim($data['unit']);
            AuditLog::record($state, $actor->name, $actor->roleShort(), 'Updated Service Price', "{$s['name']} → B&W ₱" . number_format($s['base_price'], 2) . ' / Colored ₱' . number_format($s['colored_price'], 2));
            $store->write($state);
            return $s;
        }

        return null;
    }

    public static function deleteById(string $id, User $actor): void
    {
        $store = app(ShopStore::class);
        $state = $store->read();
        $state['services'] = array_values(array_filter($state['services'], fn ($s) => $s['id'] !== $id));
        AuditLog::record($state, $actor->name, $actor->roleShort(), 'Deleted Service', $id);
        $store->write($state);
    }
}
