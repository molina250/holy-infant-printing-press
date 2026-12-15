<?php

namespace App\Models;

use App\Services\ShopStore;
use Illuminate\Support\Carbon;

class AuditLog
{
    public static function latest(int $limit = 30): array
    {
        $state = app(ShopStore::class)->read();
        return array_slice($state['audit_logs'], 0, $limit);
    }

    public static function record(array &$state, string $userName, string $role, string $action, string $target): void
    {
        app(ShopStore::class)->logAudit($state, $userName, $role, $action, $target);
    }
}
