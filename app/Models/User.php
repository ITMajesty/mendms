<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasApiTokens;

    const ROLES = [
        'developer',
        'superadmin',
        'direktur',
        'admin_accounting',
        'warehouse',
        'DDM',
        'DRM',
        'operasional',
        'customer',
    ];

    const GOD_ROLES = ['developer', 'superadmin'];

    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'role',
        'area_id',
        'is_active',
        'phone',
        'customer_code',
        'approval_status',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'is_active'         => 'boolean',
        ];
    }

    // ─── Auto-generate Customer Code ─────────────────────────────────

    public static function generateCustomerCode(): string
    {
        $last = self::whereNotNull('customer_code')
            ->orderByDesc('id')
            ->value('customer_code');

        if ($last) {
            $num = (int) substr($last, -3);
            return 'CUST-' . str_pad($num + 1, 3, '0', STR_PAD_LEFT);
        }

        return 'CUST-001';
    }

    // ─── Relationships ───────────────────────────────────────────────

    public function area()
    {
        return $this->belongsTo(Area::class);
    }

    public function areas()
    {
        return $this->belongsToMany(Area::class, 'user_areas');
    }

    public function claims()
    {
        return $this->hasMany(Claim::class, 'claimant_id');
    }

    public function salesOrders()
    {
        return $this->hasMany(SalesOrder::class, 'requester_id');
    }

    public function inventoryItems()
    {
        return $this->hasMany(InventoryItem::class, 'buyer_id');
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }

    public function customerProfile()
    {
        return $this->hasOne(CustomerProfile::class);
    }

    public function menuPermissions()
    {
        return $this->hasMany(UserMenuPermission::class);
    }

    // ─── Role Helpers ────────────────────────────────────────────────

    public function isRole(string $role): bool
    {
        return $this->role === $role;
    }

    public function hasAnyRole(array $roles): bool
    {
        return in_array($this->role, $roles);
    }

    public function isGod(): bool
    {
        return in_array($this->role, self::GOD_ROLES);
    }

    public function isDeveloper(): bool
    {
        return $this->role === 'developer';
    }

    public function isSuperadmin(): bool
    {
        return $this->role === 'superadmin';
    }

    public function isDirektur(): bool
    {
        return $this->role === 'direktur';
    }

    public function isAccounting(): bool
    {
        return $this->role === 'admin_accounting';
    }

    public function isWarehouse(): bool
    {
        return $this->role === 'warehouse';
    }

    public function isDDM(): bool
    {
        return $this->role === 'DDM';
    }

    public function isDRM(): bool
    {
        return $this->role === 'DRM';
    }

    public function isOperasional(): bool
    {
        return $this->role === 'operasional';
    }

    public function isCustomer(): bool
    {
        return $this->role === 'customer';
    }

    /**
     * Check if user has a specific permission action on a module.
     * Falls back to role_menu_permissions if no user-specific override exists.
     * Use hasPermission() instead of can() to avoid conflict with Laravel Gate.
     */
    public function hasPermission(string $permission, string $menuName = ''): bool
    {
        // God roles have all permissions
        if ($this->isGod()) return true;

        if (!$menuName) return false;

        // Check user-specific override first
        $userPerm = $this->menuPermissions()
            ->whereHas('menu', fn($q) => $q->where('name', $menuName))
            ->first();

        if ($userPerm) {
            return (bool) $userPerm->$permission;
        }

        // Fall back to role default
        return (bool) \DB::table('role_menu_permissions')
            ->join('menus', 'menus.id', '=', 'role_menu_permissions.menu_id')
            ->where('role_menu_permissions.role', $this->role)
            ->where('menus.name', $menuName)
            ->value($permission);
    }
}
