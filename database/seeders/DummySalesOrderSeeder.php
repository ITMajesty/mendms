<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\SalesOrder;
use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;

class DummySalesOrderSeeder extends Seeder
{
    public function run(): void
    {
        $distribusi = User::whereIn('role', ['customer', 'distribusi'])->first();
        $distId = $distribusi ? $distribusi->id : 1;
        $products = Product::all();

        // Clear existing dummy SOs if any
        SalesOrder::where('so_number', 'like', 'SO-DMY-%')->delete();

        foreach ($products as $p) {
            for ($monthOffset = 0; $monthOffset <= 6; $monthOffset++) {
                $targetMonth = Carbon::now()->startOfMonth()->subMonths($monthOffset);
                $daysInMonth = $targetMonth->daysInMonth;
                
                $numOrders = rand(10, 20);
                for ($i = 0; $i < $numOrders; $i++) {
                    $randomDay = rand(1, $daysInMonth);
                    $createdAt = $targetMonth->copy()->addDays($randomDay - 1)->addHours(rand(8, 17))->addMinutes(rand(0, 59));
                    
                    SalesOrder::create([
                        'so_number' => 'SO-DMY-' . $p->id . '-' . $createdAt->format('YmdHis') . rand(100, 999),
                        'product_id' => $p->id,
                        'qty' => rand(5, 40),
                        'status' => 'APPROVED',
                        'requester_id' => $distId,
                        'created_at' => $createdAt,
                        'updated_at' => $createdAt,
                    ]);
                }
            }
        }
    }
}
