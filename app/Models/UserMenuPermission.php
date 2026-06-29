<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserMenuPermission extends Model
{
    protected $fillable = [
        'user_id',
        'menu_id',
        'can_read',
        'can_create',
        'can_update',
        'can_delete',
        'can_approve',
        'can_reject',
        'can_print',
        'can_import',
        'can_export',
        'can_upload',
        'can_edit_locked',
    ];

    protected $casts = [
        'can_read'        => 'boolean',
        'can_create'      => 'boolean',
        'can_update'      => 'boolean',
        'can_delete'      => 'boolean',
        'can_approve'     => 'boolean',
        'can_reject'      => 'boolean',
        'can_print'       => 'boolean',
        'can_import'      => 'boolean',
        'can_export'      => 'boolean',
        'can_upload'      => 'boolean',
        'can_edit_locked' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function menu()
    {
        return $this->belongsTo(Menu::class);
    }
}
