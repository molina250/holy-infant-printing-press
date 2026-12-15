<?php

namespace App\Http\Controllers;

use App\Models\InventoryItem;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(Request $request): View
    {
        return view('pages.suppliers', [
            'user' => $request->user(),
            'suppliers' => Supplier::all(),
            'materials' => InventoryItem::all(),
            'purchaseOrders' => PurchaseOrder::all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'contact_person' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:40'],
            'address' => ['required', 'string', 'max:200'],
            'materials' => ['nullable', 'string', 'max:200'],
        ]);

        $supplier = Supplier::create($data, $request->user());

        return back()->with('success', "Supplier {$supplier['name']} added.");
    }

    public function destroy(Request $request, string $id): RedirectResponse
    {
        Supplier::deleteById($id, $request->user());

        return back()->with('success', 'Supplier removed.');
    }

    public function storePurchaseOrder(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'supplier_id' => ['required', 'string'],
            'material_id' => ['required', 'string'],
            'quantity' => ['required', 'numeric', 'min:0.01'],
            'total_cost' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:250'],
        ]);

        $result = PurchaseOrder::create($data, $request->user());

        if (isset($result['error'])) {
            return back()->withErrors(['supplier_id' => $result['error']]);
        }

        $po = $result['po'];
        return back()->with('success', "Re-supply request {$po['id']} submitted ({$po['status']}).");
    }

    public function updatePurchaseOrderStatus(Request $request, string $id): RedirectResponse
    {
        $nextStatus = $request->validate([
            'status' => ['required', 'in:Confirmed,Ready to Ship,Completed,Declined'],
        ])['status'];

        $result = PurchaseOrder::transition($id, $nextStatus, $request->user());

        return isset($result['error'])
            ? back()->withErrors(['po' => $result['error']])
            : back()->with('success', $result['message']);
    }
}
