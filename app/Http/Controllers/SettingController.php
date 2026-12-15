<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\InventoryItem;
use App\Models\OrderAddon;
use App\Models\ProductService;
use App\Models\User;
use App\Services\ShopStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(Request $request): View
    {
        $state = app(ShopStore::class)->read();

        return view('pages.settings', [
            'user' => $request->user(),
            'users' => User::orderBy('id')->get(),
            'services' => ProductService::all(),
            'addons' => OrderAddon::all(),
            'materials' => InventoryItem::all(),
            'auditLogs' => AuditLog::latest(30),
            'discountCardPercent' => (float) ($state['settings']['discount_card_percent'] ?? 10),
        ]);
    }

    public function downloadBackup(Request $request): Response
    {
        $store = app(ShopStore::class);
        $state = $store->read();
        AuditLog::record($state, $request->user()->name, $request->user()->roleShort(), 'Downloaded Database Backup', 'Local SQL Backup');
        $store->write($state);

        $sql = $store->exportSqlBackup();
        $filename = 'holy_infant_backup_' . Carbon::now()->format('Y-m-d_His') . '.sql';

        return response($sql, 200, [
            'Content-Type' => 'application/sql; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    public function updateDiscountRate(Request $request): RedirectResponse
    {
        $rate = $request->validate([
            'discount_card_percent' => ['required', 'numeric', 'min:0', 'max:100'],
        ])['discount_card_percent'];

        $store = app(ShopStore::class);
        $state = $store->read();
        $state['settings']['discount_card_percent'] = round((float) $rate, 2);
        AuditLog::record($state, $request->user()->name, $request->user()->roleShort(), 'Updated Discount Card Rate', $state['settings']['discount_card_percent'] . '%');
        $store->write($state);

        return back()->with('success', 'Discount Card rate updated to ' . $state['settings']['discount_card_percent'] . '%.');
    }

    public function storeService(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'category' => ['required', 'string', 'max:60'],
            'unit' => ['required', 'string', 'max:40'],
            'base_price' => ['required', 'numeric', 'min:0'],
            'colored_price' => ['nullable', 'numeric', 'min:0'],
        ]);

        $service = ProductService::create($data, $request->user());

        return back()->with('success', "Service {$service['name']} added.");
    }

    public function updateService(Request $request, string $id): RedirectResponse
    {
        $data = $request->validate([
            'base_price' => ['required', 'numeric', 'min:0'],
            'colored_price' => ['nullable', 'numeric', 'min:0'],
            'unit' => ['required', 'string', 'max:40'],
        ]);

        $service = ProductService::updateById($id, $data, $request->user());

        return $service ? back()->with('success', "Updated {$service['name']}.") : back();
    }

    public function destroyService(Request $request, string $id): RedirectResponse
    {
        ProductService::deleteById($id, $request->user());

        return back()->with('success', 'Service removed.');
    }

    public function storeAddon(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'price' => ['required', 'numeric', 'min:0'],
            'charge_type' => ['required', 'in:flat,per_unit'],
        ]);

        $addon = OrderAddon::create($data, $request->user());

        return back()->with('success', "Add-on {$addon['name']} added.");
    }

    public function destroyAddon(Request $request, string $id): RedirectResponse
    {
        OrderAddon::deleteById($id, $request->user());

        return back()->with('success', 'Add-on removed.');
    }

    public function updateMaterialPrice(Request $request, string $id): RedirectResponse
    {
        $price = $request->validate([
            'unit_cost' => ['required', 'numeric', 'min:0'],
        ])['unit_cost'];

        $mat = InventoryItem::updatePrice($id, (float) $price, $request->user());

        return $mat
            ? back()->with('success', "Updated {$mat['name']} price to ₱" . number_format($mat['unit_cost'], 2) . "/{$mat['unit']}.")
            : back()->withErrors(['material' => 'Material not found.']);
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'unique:users,email'],
            'role' => ['required', 'in:owner,cashier,staff,inventory'],
            'contact_number' => ['nullable', 'string', 'max:40'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        User::create([
            'name' => trim($data['name']),
            'email' => strtolower(trim($data['email'])),
            'role' => $data['role'],
            'contact_number' => trim((string) ($data['contact_number'] ?? '')),
            'password' => Hash::make($data['password']),
            'is_active' => true,
        ]);

        $store = app(ShopStore::class);
        $state = $store->read();
        AuditLog::record($state, $request->user()->name, $request->user()->roleShort(), 'Created User Account', "{$data['name']} ({$data['role']})");
        $store->write($state);

        return back()->with('success', "Employee account for {$data['name']} created.");
    }

    public function toggleUserStatus(Request $request, int $id): RedirectResponse
    {
        if ($request->user()->id === $id) {
            return back()->withErrors(['user' => 'You cannot deactivate your own account.']);
        }

        $target = User::findOrFail($id);
        $target->is_active = ! $target->is_active;
        $target->save();

        $store = app(ShopStore::class);
        $state = $store->read();
        AuditLog::record($state, $request->user()->name, $request->user()->roleShort(), $target->is_active ? 'Activated User' : 'Deactivated User', $target->name);
        $store->write($state);

        return back()->with('success', $target->name . ($target->is_active ? ' activated.' : ' deactivated.'));
    }
}
