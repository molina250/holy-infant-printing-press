<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $selectedId = $request->query('selected');
        $customers = Customer::all($search);

        $activeCustomer = null;
        if (! empty($customers)) {
            $activeCustomer = $customers[0];
            if ($selectedId) {
                foreach ($customers as $c) {
                    if ($c['id'] === $selectedId) {
                        $activeCustomer = $c;
                        break;
                    }
                }
            }
        }

        return view('pages.customers', [
            'user' => $request->user(),
            'customers' => $customers,
            'activeCustomer' => $activeCustomer,
            'search' => $search,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'channel' => ['required', 'in:Walk-in,Facebook,Phone,Email'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:120'],
            'facebook_name' => ['nullable', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:200'],
            'notes' => ['nullable', 'string', 'max:300'],
        ]);

        $customer = Customer::create($data, $request->user());

        return redirect()->route('customers', ['selected' => $customer['id']])
            ->with('success', "Customer {$customer['name']} added.");
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'channel' => ['required', 'in:Walk-in,Facebook,Phone,Email'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:120'],
            'facebook_name' => ['nullable', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:200'],
            'notes' => ['nullable', 'string', 'max:300'],
        ]);

        Customer::updateById($id, $data, $request->user());

        return redirect()->route('customers', ['selected' => $id])->with('success', 'Customer updated.');
    }

    public function destroy(Request $request, string $id): RedirectResponse
    {
        Customer::deleteById($id, $request->user());

        return redirect()->route('customers')->with('success', 'Customer removed.');
    }
}
