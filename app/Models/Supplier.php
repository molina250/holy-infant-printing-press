<?php

namespace App\Models;

use App\Services\ShopStore;

class Supplier
{
    public static function all(): array
    {
        return app(ShopStore::class)->read()['suppliers'];
    }

    public static function create(array $data, User $actor): array
    {
        $store = app(ShopStore::class);
        $state = $store->read();
        $id = $store->nextCode($state, 'supplier', 'SUP-', 3);

        $supplier = [
            'id' => $id,
            'name' => trim($data['name']),
            'contact_person' => trim($data['contact_person']),
            'phone' => trim($data['phone']),
            'address' => trim($data['address']),
            'materials' => trim((string) ($data['materials'] ?? '')),
        ];

        array_unshift($state['suppliers'], $supplier);
        AuditLog::record($state, $actor->name, $actor->roleShort(), 'Added Supplier', "{$id} · {$supplier['name']}");
        $store->write($state);

        return $supplier;
    }

    public static function deleteById(string $id, User $actor): void
    {
        $store = app(ShopStore::class);
        $state = $store->read();
        $state['suppliers'] = array_values(array_filter($state['suppliers'], fn ($s) => $s['id'] !== $id));
        AuditLog::record($state, $actor->name, $actor->roleShort(), 'Deleted Supplier', $id);
        $store->write($state);
    }
}
