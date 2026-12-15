<?php

namespace App\Models;

use App\Services\ShopStore;
use Illuminate\Support\Carbon;

class Customer
{
    public static function all(string $search = ''): array
    {
        $state = app(ShopStore::class)->read();
        $customers = array_values(array_filter($state['customers'], function ($c) use ($search) {
            if ($search === '') {
                return true;
            }
            $hay = strtolower($c['name'] . ' ' . ($c['phone'] ?? '') . ' ' . ($c['facebook_name'] ?? '') . ' ' . ($c['email'] ?? ''));
            return str_contains($hay, strtolower($search));
        }));

        foreach ($customers as &$c) {
            $history = array_values(array_filter($state['orders'], fn ($o) => ($o['customer_id'] ?? '') === $c['id']));
            $c['history'] = $history;
            $c['order_count'] = count($history);
            $c['total_spent'] = array_sum(array_map(fn ($o) => $o['job_status'] === 'Voided' ? 0 : $o['total_amount'], $history));
        }
        unset($c);

        return $customers;
    }

    public static function create(array $data, User $actor): array
    {
        $store = app(ShopStore::class);
        $state = $store->read();
        $id = $store->nextCode($state, 'customer', 'CUST-', 4);

        $customer = [
            'id' => $id,
            'name' => trim($data['name']),
            'channel' => $data['channel'],
            'phone' => trim((string) ($data['phone'] ?? '')),
            'email' => trim((string) ($data['email'] ?? '')),
            'facebook_name' => trim((string) ($data['facebook_name'] ?? '')),
            'address' => trim((string) ($data['address'] ?? '')),
            'notes' => trim((string) ($data['notes'] ?? '')),
            'created_by' => $actor->name,
            'created_at' => Carbon::now()->format('M d, Y'),
        ];

        array_unshift($state['customers'], $customer);
        AuditLog::record($state, $actor->name, $actor->roleShort(), 'Added Customer', "{$id} · {$customer['name']}");
        $store->write($state);

        return $customer;
    }

    public static function updateById(string $id, array $data, User $actor): ?array
    {
        $store = app(ShopStore::class);
        $state = $store->read();

        foreach ($state['customers'] as &$c) {
            if ($c['id'] !== $id) {
                continue;
            }
            $c['name'] = trim($data['name']);
            $c['channel'] = $data['channel'];
            $c['phone'] = trim((string) ($data['phone'] ?? ''));
            $c['email'] = trim((string) ($data['email'] ?? ''));
            $c['facebook_name'] = trim((string) ($data['facebook_name'] ?? ''));
            $c['address'] = trim((string) ($data['address'] ?? ''));
            $c['notes'] = trim((string) ($data['notes'] ?? ''));
            AuditLog::record($state, $actor->name, $actor->roleShort(), 'Updated Customer', "{$id} · {$c['name']}");
            $store->write($state);
            return $c;
        }

        return null;
    }

    public static function deleteById(string $id, User $actor): void
    {
        $store = app(ShopStore::class);
        $state = $store->read();
        $state['customers'] = array_values(array_filter($state['customers'], fn ($c) => $c['id'] !== $id));
        AuditLog::record($state, $actor->name, $actor->roleShort(), 'Deleted Customer', $id);
        $store->write($state);
    }
}
