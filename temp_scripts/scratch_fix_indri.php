<?php

use App\Models\User;
use App\Models\CustomerProfile;
use App\Models\Menu;
use App\Models\UserMenuPermission;
use Illuminate\Support\Facades\DB;

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// 1. Link Reka to Indri
$indri = User::where('username', 'indri')->first();
$reka = User::where('username', 'reka')->first();

if ($indri && $reka) {
    $profile = CustomerProfile::firstOrCreate(['user_id' => $reka->id]);
    $profile->drm_id = $indri->id;
    $profile->save();
    echo "Linked Reka (ID: {$reka->id}) to DRM Indri (ID: {$indri->id})\n";
} else {
    echo "Indri or Reka not found.\n";
}

// 2. Sync DRM permissions to Indri's UserMenuPermission
$drmRolePerms = DB::table('role_menu_permissions')->where('role', 'DRM')->get();

foreach ($drmRolePerms as $rp) {
    UserMenuPermission::updateOrCreate(
        ['user_id' => $indri->id, 'menu_id' => $rp->menu_id],
        [
            'can_read' => $rp->can_read,
            'can_create' => $rp->can_create,
            'can_update' => $rp->can_update,
            'can_delete' => $rp->can_delete,
            'can_approve' => $rp->can_approve,
            'can_reject' => $rp->can_reject,
            'can_print' => $rp->can_print,
            'can_import' => $rp->can_import,
            'can_export' => $rp->can_export,
            'can_upload' => $rp->can_upload,
            'can_edit_locked' => $rp->can_edit_locked,
        ]
    );
}

echo "Synced menu permissions for Indri from DRM role template.\n";
