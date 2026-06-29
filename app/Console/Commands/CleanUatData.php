<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Models\User;

class CleanUatData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'uat:clean';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clean all transactional data for UAT while keeping the 9 core users intact';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Memulai pembersihan data untuk UAT...');

        $coreUsers = ['reka', 'edi', 'ana', 'agus', 'indri', 'adel', 'hendra', 'superadmin', 'developer'];

        // Find IDs of core users to preserve them
        $coreUserIds = User::whereIn('username', $coreUsers)->pluck('id')->toArray();
        $this->info('Ditemukan ' . count($coreUserIds) . ' user inti yang akan dipertahankan.');

        Schema::disableForeignKeyConstraints();

        // 1. Truncate Transactional Tables
        $tablesToTruncate = [
            'audit_logs',
            'notifications',
            'scrap_settlements',
            'return_orders',
            'stock_outs',
            'stock_ins',
            'delivery_orders',
            'sales_orders',
            'claims',
            'inventory_items',
            'purchase_orders'
        ];

        foreach ($tablesToTruncate as $table) {
            DB::table($table)->truncate();
            $this->info("Tabel {$table} dibersihkan.");
        }

        // 2. Delete non-core Users and their relations
        // First delete their permissions and profiles
        DB::table('user_menu_permissions')->whereNotIn('user_id', $coreUserIds)->delete();
        DB::table('customer_profiles')->whereNotIn('user_id', $coreUserIds)->delete();
        
        // Then delete the users themselves
        $deletedUsers = DB::table('users')->whereNotIn('id', $coreUserIds)->delete();
        $this->info("Menghapus {$deletedUsers} user selain 9 user inti.");

        Schema::enableForeignKeyConstraints();

        $this->info('Pembersihan data UAT selesai! Database sudah clean dan siap digunakan.');
        return Command::SUCCESS;
    }
}
