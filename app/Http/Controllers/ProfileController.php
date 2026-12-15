<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Services\ShopStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        return view('pages.profile', [
            'user' => $request->user(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'contact_number' => ['nullable', 'string', 'max:40'],
            'recovery_email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('users', 'recovery_email')->ignore($user->id),
            ],
        ]);

        $user->name = trim($data['name']);
        $user->contact_number = trim((string) ($data['contact_number'] ?? ''));
        $user->recovery_email = ! empty($data['recovery_email'])
            ? strtolower(trim($data['recovery_email']))
            : null;
        $user->save();

        $store = app(ShopStore::class);
        $state = $store->read();
        AuditLog::record($state, $user->name, $user->roleShort(), 'Updated Profile', $user->recovery_email ? 'Recovery Gmail: ' . $user->recovery_email : $user->email);
        $store->write($state);

        return back()->with('success', 'Profile updated successfully.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        if (! Hash::check($data['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'Current password is incorrect.']);
        }

        $user->password = Hash::make($data['password']);
        $user->save();

        $store = app(ShopStore::class);
        $state = $store->read();
        AuditLog::record($state, $user->name, $user->roleShort(), 'Changed Password', $user->email);
        $store->write($state);

        return back()->with('success', 'Password updated successfully.');
    }
}
