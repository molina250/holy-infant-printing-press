<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'recovery_email', 'password', 'role', 'contact_number', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_OWNER = 'owner';
    public const ROLE_CASHIER = 'cashier';
    public const ROLE_STAFF = 'staff';
    public const ROLE_INVENTORY = 'inventory';

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            self::ROLE_OWNER => 'Admin / Owner',
            self::ROLE_CASHIER => 'Cashier / Manager',
            self::ROLE_STAFF => 'Production Staff',
            self::ROLE_INVENTORY => 'Inventory Personnel',
            default => ucfirst($this->role),
        };
    }

    public function roleShort(): string
    {
        return match ($this->role) {
            self::ROLE_OWNER => 'Admin / Owner',
            self::ROLE_CASHIER => 'Cashier / Manager',
            self::ROLE_STAFF => 'Staff',
            self::ROLE_INVENTORY => 'Inventory',
            default => ucfirst($this->role),
        };
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];
        $first = strtoupper(substr($parts[0] ?? 'U', 0, 1));
        $last = count($parts) > 1 ? strtoupper(substr($parts[count($parts) - 1], 0, 1)) : '';
        return $first . $last;
    }

    /**
     * Sidebar modules permitted per role (aligned with Use Case Diagram & Scope).
     */
    public function allowedModules(): array
    {
        return match ($this->role) {
            self::ROLE_OWNER => ['dashboard', 'customers', 'inventory', 'suppliers', 'cash_balancing', 'reports', 'settings'],
            self::ROLE_CASHIER => ['dashboard', 'orders', 'pos', 'cash_balancing', 'production', 'customers'],
            self::ROLE_STAFF => ['dashboard', 'production', 'staff_records'],
            self::ROLE_INVENTORY => ['dashboard', 'inventory', 'suppliers'],
            default => ['dashboard'],
        };
    }
}
