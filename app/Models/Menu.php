<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Menu extends Model
{
    protected $fillable = ['name', 'icon', 'route', 'parent_id', 'order'];
    public function parent()
    {
        return $this->belongsTo(Menu::class, 'parent_id');
    }
    public function children()
    {
        return $this->hasMany(Menu::class, 'parent_id')->orderBy('order');
    }
    public function roles()
    {
        return $this->query()
            ->join('role_menu_permissions', 'menus.id', '=', 'role_menu_permissions.menu_id')
            ->where('menus.id', $this->id);
    }
}
