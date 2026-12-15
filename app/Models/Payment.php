<?php

namespace App\Models;

use App\Services\ShopStore;

class Payment
{
    public static function all(): array
    {
        return app(ShopStore::class)->read()['payments'];
    }

    public static function find(string $id): ?array
    {
        foreach (self::all() as $p) {
            if ($p['id'] === $id) {
                return $p;
            }
        }
        return null;
    }

    public static function groupedByOrder(): array
    {
        return collect(self::all())->groupBy('order_id')->toArray();
    }
}
