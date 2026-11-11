<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BrandController extends Controller
{
    /**
     * GET /brands
     * Daftar brand aktif. Admin (superadmin/developer) mendapat semua brand.
     * Dipakai untuk form profil customer & opsi brand dinamis.
     */
    public function index(Request $request)
    {
        $query = Brand::query();

        $isAdmin = in_array($request->user()?->role, ['superadmin', 'developer']);
        if (!$isAdmin) {
            $query->where('is_active', true);
        }

        return response()->json([
            'data' => $query->orderBy('name')->get(),
        ]);
    }

    /**
     * GET /brands/manage
     * Daftar brand untuk halaman manajemen (termasuk non-aktif)
     * lengkap dengan jumlah customer, produk, dan target bulanan.
     */
    public function manage()
    {
        $brands = Brand::withCount('customerProfiles')->orderBy('name')->get();

        $productCounts = DB::table('products')
            ->selectRaw('brand, COUNT(*) as c')
            ->whereNotNull('brand')
            ->groupBy('brand')
            ->pluck('c', 'brand');

        $targetCounts = DB::table('customer_monthly_targets')
            ->selectRaw('brand, COUNT(*) as c')
            ->groupBy('brand')
            ->pluck('c', 'brand');

        $brands = $brands->map(function (Brand $brand) use ($productCounts, $targetCounts) {
            $brand->product_count = (int) ($productCounts[$brand->name] ?? 0);
            $brand->target_count  = (int) ($targetCounts[$brand->name] ?? 0);
            return $brand;
        });

        return response()->json(['data' => $brands]);
    }

    /**
     * POST /brands
     * Tambah brand baru (slug otomatis & unik).
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'      => ['required', 'string', 'max:255'],
            'is_active' => 'nullable|boolean',
        ]);

        $name = trim($validated['name']);
        $this->assertNameAvailable($name);

        $brand = new Brand(['name' => $name]);
        $brand->slug = $this->makeUniqueSlug($validated['name']);
        $brand->is_active = (bool) ($validated['is_active'] ?? true);
        $brand->save();

        $brand->product_count = 0;
        $brand->target_count  = 0;

        return response()->json(['data' => $brand, 'message' => 'Brand berhasil ditambahkan.'], 201);
    }

    /**
     * PUT /brands/{brand}
     * Ubah nama/status brand. Rename di-cascade ke products.brand &
     * customer_monthly_targets.brand. Diblokir jika rename menabrak unique
     * constraint (customer_id, year, brand) di target bulanan.
     */
    public function update(Request $request, Brand $brand)
    {
        $validated = $request->validate([
            'name'      => ['required', 'string', 'max:255'],
            'is_active' => 'nullable|boolean',
        ]);

        $oldName = $brand->name;
        $newName = trim($validated['name']);

        $this->assertNameAvailable($newName, $brand->id);

        DB::beginTransaction();
        try {
            if ($oldName !== $newName) {
                $conflicts = $this->renameTargetConflicts($oldName, $newName);
                if ($conflicts > 0) {
                    DB::rollBack();
                    return response()->json([
                        'message' => "Rename diblokir: ada {$conflicts} target bulanan yang berbentrokan dengan brand \"{$newName}\" (pembeda unik customer+year+brand). Ubah nama lain atau nonaktifkan brand ini saja.",
                    ], 422);
                }

                $brand->name = $newName;
                $brand->slug = $this->makeUniqueSlug($newName, $brand->id);

                if (!empty($oldName)) {
                    DB::table('products')->where('brand', $oldName)->update(['brand' => $newName]);
                    DB::table('customer_monthly_targets')->where('brand', $oldName)->update(['brand' => $newName]);
                }
            } else {
                $brand->slug = $this->makeUniqueSlug($newName, $brand->id);
            }

            $brand->is_active = (bool) ($validated['is_active'] ?? $brand->is_active);
            $brand->save();
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['message' => 'Gagal menyimpan brand: ' . $e->getMessage()], 422);
        }

        return response()->json(['data' => $brand, 'message' => 'Brand berhasil diperbarui.']);
    }

    /**
     * DELETE /brands/{brand}
     * Hapus brand + lepas pivot seluruh customer profile.
     * Produk lama tetap tersimpan dengan string brand-nya.
     */
    public function destroy(Brand $brand)
    {
        DB::transaction(function () use ($brand) {
            $brand->customerProfiles()->detach();
            $brand->delete();
        });

        return response()->json(['message' => 'Brand berhasil dihapus.']);
    }

    private function assertNameAvailable(string $name, ?int $ignoreId = null): void
    {
        $query = \App\Models\Brand::whereRaw('LOWER(name) = LOWER(?)', [$name]);
        if ($ignoreId !== null) {
            $query->where('id', '!=', $ignoreId);
        }
        if ($query->exists()) {
            throw ValidationException::withMessages(['name' => 'Nama brand sudah dipakai.']);
        }
    }

    private function makeUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'brand';
        $slug = $base;
        $i = 2;
        $query = \App\Models\Brand::where('slug', $slug);
        if ($ignoreId !== null) {
            $query->where('id', '!=', $ignoreId);
        }
        while ($query->exists()) {
            $slug = $base . '-' . $i++;
            $query = \App\Models\Brand::where('slug', $slug);
            if ($ignoreId !== null) {
                $query->where('id', '!=', $ignoreId);
            }
        }
        return $slug;
    }

    private function renameTargetConflicts(string $oldName, string $newName): int
    {
        return DB::table('customer_monthly_targets as a')
            ->join('customer_monthly_targets as b', function ($join) {
                $join->on('a.customer_id', '=', 'b.customer_id')
                     ->on('a.year', '=', 'b.year');
            })
            ->where('a.brand', $oldName)
            ->where('b.brand', $newName)
            ->count();
    }
}