<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\CustomerProfile;

class PopulateProfileSnapshotsSeeder extends Seeder
{
    public function run(): void
    {
        $profiles = CustomerProfile::where('status', 'APPROVED')
            ->orWhereHas('user', function($q) {
                $q->where('approval_status', 'ACTIVE');
            })->get();

        foreach ($profiles as $p) {
            $snapshot = $p->toArray();
            $snapshot['area_ids'] = $p->user->areas()->pluck('areas.id')->toArray();
            unset($snapshot['last_approved_data']);
            $p->update(['last_approved_data' => $snapshot]);
        }
    }
}
