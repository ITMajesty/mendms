<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DeveloperSeeder extends Seeder
{
    public function run(): void
    {
        // Gunakan plain text, cast 'hashed' pada model akan otomatis menghash
        $user = User::firstOrNew(['email' => 'dev@majesty.com']);
        $user->name = 'Developer Monitoring';
        $user->password = 'dev@majesty2026!';
        $user->role = 'developer';
        $user->area_id = 1;
        $user->is_active = true;
        $user->save();
    }
}
