<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

use App\Traits\HasLocalDates;

class AuditLog extends Model
{
    use HasLocalDates;
    // Audit log tidak boleh diupdate, hanya insert & read
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'user_name',
        'user_role',
        'action',
        'auditable_type',
        'auditable_id',
        'module',
        'old_values',
        'new_values',
        'description',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'created_at' => 'datetime',
    ];

    // ─── Relationships ───────────────────────────────────────────────

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // ─── Scopes ──────────────────────────────────────────────────────

    public function scopeForModule($query, string $module)
    {
        return $query->where('module', $module);
    }

    public function scopeForAction($query, string $action)
    {
        return $query->where('action', $action);
    }

    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeInPeriod($query, ?string $from, ?string $to)
    {
        if ($from) $query->where('created_at', '>=', $from . ' 00:00:00');
        if ($to)   $query->where('created_at', '<=', $to   . ' 23:59:59');
        return $query;
    }

    // ─── Static Helper ───────────────────────────────────────────────

    /**
     * Rekam log secara manual (untuk aksi non-model, e.g. login, export)
     */
    public static function record(
        string $action,
        string $module,
        string $description,
        array  $oldValues = [],
        array  $newValues = [],
        ?int   $auditableId = null
    ): void {
        $user = auth()->user();
        $finalDescription = $description;
        
        // If it's an update and a reason is provided in the request, append it
        if ($action === 'updated' && request()->has('edit_reason')) {
            $reason = request()->input('edit_reason');
            $finalDescription .= " | Alasan: " . $reason;
        }

        static::create([
            'user_id'        => $user?->id,
            'user_name'      => $user?->name ?? 'System',
            'user_role'      => $user?->role ?? 'system',
            'action'         => $action,
            'auditable_type' => $module,
            'auditable_id'   => $auditableId ?? 0,
            'module'         => $module,
            'old_values'     => $oldValues ?: null,
            'new_values'     => $newValues ?: null,
            'description'    => $finalDescription,
            'ip_address'     => request()->ip(),
            'user_agent'     => request()->userAgent(),
            'created_at'     => now(),
        ]);
    }
}
