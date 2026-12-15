<?php

namespace App\Http\Controllers;

use App\Models\InventoryItem;
use App\Models\Order;
use App\Models\PurchaseOrder;
use App\Models\StockAdjustment;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function index(Request $request): View
    {
        $items = InventoryItem::all();

        return view('pages.inventory', [
            'user' => $request->user(),
            'items' => $items,
            'suppliers' => Supplier::all(),
            'orders' => Order::active(),
            'approvedPos' => PurchaseOrder::approved(),
            'movements' => InventoryItem::movements(25),
            'pendingAdjustments' => StockAdjustment::pending(),
            'stats' => [
                'total' => count($items),
                'healthy' => count(array_filter($items, fn ($i) => $i['status'] === 'In Stock')),
                'low' => count(array_filter($items, fn ($i) => $i['status'] === 'Low Stock')),
                'out' => count(array_filter($items, fn ($i) => $i['status'] === 'Out of Stock')),
            ],
        ]);
    }

    public function storeMaterial(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'category' => ['required', 'string', 'max:60'],
            'unit' => ['required', 'string', 'max:30'],
            'current_stock' => ['required', 'numeric', 'min:0'],
            'min_stock' => ['required', 'numeric', 'min:0'],
            'unit_cost' => ['required', 'numeric', 'min:0'],
        ]);

        $item = InventoryItem::create($data, $request->user());

        return back()->with('success', "Material {$item['name']} added.");
    }

    public function logUsage(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'material_id' => ['required', 'string'],
            'quantity' => ['required', 'numeric', 'min:0.01'],
            'order_id' => ['nullable', 'string'],
            'remarks' => ['nullable', 'string', 'max:200'],
        ]);

        $result = InventoryItem::logUsage($data, $request->user());

        return isset($result['error'])
            ? back()->withErrors(['quantity' => $result['error']])
            : back()->with('success', $result['message']);
    }

    public function recordDelivery(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'material_id' => ['required', 'string'],
            'quantity' => ['required', 'numeric', 'min:0.01'],
            'po_id' => ['nullable', 'string'],
            'remarks' => ['nullable', 'string', 'max:200'],
        ]);

        $result = InventoryItem::recordDelivery($data, $request->user());

        return isset($result['error'])
            ? back()->withErrors(['material_id' => $result['error']])
            : back()->with('success', $result['message']);
    }

    public function adjustStock(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'material_id' => ['required', 'string'],
            'delta' => ['required', 'numeric', 'not_in:0'],
            'reason' => ['required', 'string', 'max:200'],
        ]);

        $result = StockAdjustment::submit($data, $request->user());

        return isset($result['error'])
            ? back()->withErrors(['material_id' => $result['error']])
            : back()->with('success', $result['message']);
    }

    public function decideAdjustment(Request $request, string $id): RedirectResponse
    {
        $decision = $request->validate(['decision' => ['required', 'in:approve,decline']])['decision'];
        $msg = StockAdjustment::decide($id, $decision, $request->user());

        return $msg ? back()->with('success', $msg) : back();
    }
}
