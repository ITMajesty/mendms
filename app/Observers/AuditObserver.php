<?php

namespace App\Observers;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

class AuditObserver
{
    /**
     * Field-field sensitif yang TIDAK boleh masuk ke log
     */
    private const HIDDEN_FIELDS = [
        'password',
        'remember_token',
        'email_verified_at',
        'token',
        'secret',
        'api_key',
    ];

    /**
     * Label modul yang lebih ramah dibaca
     */
    private const MODULE_LABELS = [
        'User'              => 'Manajemen User',
        'StockIn'           => 'Stock Masuk',
        'StockOut'          => 'Stock Keluar',
        'SalesOrder'        => 'Sales Order',
        'Claim'             => 'Klaim Garansi',
        'PurchaseOrder'     => 'Purchase Order',
        'InventoryItem'     => 'Inventori',
        'ScrapSettlement'   => 'Scrap Settlement',
        'CustomerProfile'   => 'Profil Customer',
        'ReturnOrder'       => 'Retur',
        'Product'           => 'Produk',
    ];

    // ─── Event Handlers ──────────────────────────────────────────────

    public function created(Model $model): void
    {
        $this->log('created', $model, [], $model->toArray());
    }

    public function updated(Model $model): void
    {
        // Hanya log field yang benar-benar berubah
        $dirty = $model->getDirty();
        if (empty($dirty)) return;

        $oldValues = array_intersect_key($model->getOriginal(), $dirty);
        $newValues = array_intersect_key($model->toArray(),     $dirty);

        $this->log('updated', $model, $oldValues, $newValues);
    }

    public function deleted(Model $model): void
    {
        $this->log('deleted', $model, $model->toArray(), []);
    }

    // ─── Private Helper ──────────────────────────────────────────────

    private function log(string $action, Model $model, array $oldValues, array $newValues): void
    {
        try {
            $user      = auth()->user();
            $modelName = class_basename($model);
            $module    = self::MODULE_LABELS[$modelName] ?? $modelName;

            AuditLog::create([
                'user_id'        => $user?->id,
                'user_name'      => $user?->name ?? 'System',
                'user_role'      => $user?->role ?? 'system',
                'action'         => $action,
                'auditable_type' => get_class($model),
                'auditable_id'   => $model->getKey(),
                'module'         => $module,
                'old_values'     => $this->sanitize($oldValues),
                'new_values'     => $this->sanitize($newValues),
                'description'    => $this->buildDescription($action, $modelName, $model),
                'ip_address'     => request()?->ip(),
                'user_agent'     => request()?->userAgent(),
                'created_at'     => now(),
            ]);
        } catch (\Throwable $e) {
            // Jangan pernah gagalkan operasi utama karena audit log
            \Log::warning('AuditObserver failed to log: ' . $e->getMessage());
        }
    }

    /**
     * Hapus field sensitif dari data yang akan di-log
     */
    private function sanitize(array $data): ?array
    {
        if (empty($data)) return null;

        foreach (self::HIDDEN_FIELDS as $field) {
            unset($data[$field]);
        }
        return $data;
    }

    /**
     * Buat narasi deskripsi otomatis
     */
    private function buildDescription(string $action, string $modelName, Model $model): string
    {
        $label = match($action) {
            'created' => 'Menambah',
            'updated' => 'Mengubah',
            'deleted' => 'Menghapus',
            default   => ucfirst($action),
        };

        // Coba ambil nama/identifier yang meaningful
        $identifier = $model->name
            ?? $model->title
            ?? $model->number
            ?? $model->code
            ?? ('#' . $model->getKey());

        return "{$label} {$modelName} {$identifier}";
    }
}
