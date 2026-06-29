<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$roles = ['direktur', 'admin_accounting', 'operasional', 'warehouse'];
foreach ($roles as $role) {
    echo "Role: $role\n";
    $permissions = DB::table('menu_role')
        ->join('menus', 'menus.id', '=', 'menu_role.menu_id')
        ->where('role_name', $role)
        ->select('menus.name', 'menus.route', 'menu_role.can_read')
        ->get();
    foreach ($permissions as $p) {
        echo " - {$p->name} ({$p->route}): " . ($p->can_read ? 'READ' : 'NONE') . "\n";
    }
    echo "\n";
}
