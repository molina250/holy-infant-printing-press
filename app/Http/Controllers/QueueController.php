<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

class QueueController extends Controller
{
    /**
     * Public privacy-safe Live Order Status Queue.
     * Exposes ONLY Order ID, Job Status, and Created Date — NEVER customer names, phones, or amounts.
     */
    public function index(Request $request): View
    {
        $lookup = strtoupper(trim((string) $request->query('id', '')));
        $activeOrders = Order::active();

        // Strip ALL personal/sensitive fields before passing to the public view
        $publicQueue = array_map(fn ($o) => [
            'id' => $o['id'],
            'job_status' => $o['job_status'],
            'updated' => $o['completed_at'] ?? $o['created_at'],
        ], $activeOrders);

        $matchedOrder = null;
        if ($lookup !== '') {
            foreach ($publicQueue as $q) {
                if (strtoupper($q['id']) === $lookup) {
                    $matchedOrder = $q;
                    break;
                }
            }
        }

        return view('pages.queue', [
            'pending' => array_values(array_filter($publicQueue, fn ($o) => $o['job_status'] === 'Pending')),
            'inProduction' => array_values(array_filter($publicQueue, fn ($o) => $o['job_status'] === 'In Production')),
            'ready' => array_values(array_filter($publicQueue, fn ($o) => $o['job_status'] === 'Ready for Pickup')),
            'lookup' => $lookup,
            'matchedOrder' => $matchedOrder,
            'isLoggedIn' => auth()->check(),
        ]);
    }
}
