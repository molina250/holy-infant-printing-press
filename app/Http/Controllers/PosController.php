<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\InventoryItem;
use App\Models\Order;
use App\Models\OrderAddon;
use App\Models\Payment;
use App\Models\ProductService;
use App\Services\ShopStore;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PosController extends Controller
{
    public function index(Request $request): View
    {
        $unpaidOrders = array_values(array_filter(
            Order::active(),
            fn ($o) => $o['payment_status'] !== 'Paid'
        ));

        $receiptId = $request->query('receipt');
        $orderSlipId = $request->query('order_slip');
        $state = app(ShopStore::class)->read();

        $selectedReceipt = $receiptId ? Payment::find($receiptId) : null;
        if ($selectedReceipt) {
            $ord = Order::find($selectedReceipt['order_id']);
            $selectedReceipt['items'] = $ord['items'] ?? [];
        } elseif ($orderSlipId) {
            $ord = Order::find($orderSlipId);
            if ($ord) {
                $selectedReceipt = [
                    'id' => 'SLIP-' . substr($ord['id'], 4),
                    'order_id' => $ord['id'],
                    'customer_name' => $ord['customer_name'],
                    'item_summary' => $ord['service_name'] . ' (' . $ord['size_specs'] . ' × ' . $ord['quantity'] . ')',
                    'items' => $ord['items'] ?? [],
                    'method' => $ord['amount_paid'] > 0 ? 'Partial' : 'Pay on Pickup',
                    'amount' => $ord['amount_paid'],
                    'order_total' => $ord['total_amount'],
                    'balance_after' => max(0, round($ord['total_amount'] - $ord['amount_paid'], 2)),
                    'reference_number' => '',
                    'paid_at' => $ord['created_at'],
                ];
            }
        }

        // Exclude liquid ink / bottle items from per-order POS deduction (deducted manually per bottle in Inventory)
        $orderDeductibleInventory = array_values(array_filter(InventoryItem::all(), function ($m) {
            $cat = strtolower($m['category'] ?? '');
            $unit = strtolower($m['unit'] ?? '');
            return ! str_contains($cat, 'ink') && ! str_contains($unit, 'bottle') && ! str_contains($unit, 'liter') && ! str_contains($unit, 'ml');
        }));

        return view('pages.pos', [
            'user' => $request->user(),
            'services' => ProductService::all(true),
            'addons' => OrderAddon::all(true),
            'customers' => Customer::all(),
            'inventory' => $orderDeductibleInventory,
            'unpaidOrders' => $unpaidOrders,
            'recentPayments' => array_slice(Payment::all(), 0, 8),
            'selectedReceipt' => $selectedReceipt,
            'preselectCustomer' => $request->query('customer', ''),
            'discountCardPercent' => (float) ($state['settings']['discount_card_percent'] ?? 10),
        ]);
    }
}
