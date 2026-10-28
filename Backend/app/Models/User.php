<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'username',
        'role',
        'role_id',
        'auth_correo',
        'seller_code',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    // 🔥 RELACIÓN CON ROLE
    public function roleModel()
    {
        return $this->belongsTo(\App\Models\Role::class, 'role_id');
    }
    public function role()
{
    return $this->belongsTo(\App\Models\Role::class, 'role_id');
}


    public function permissions()
    {
        return $this->belongsToMany(
            \App\Models\Permission::class,
            'user_permissions'
        );
    }



    // 🔥 MÉTODO CLAVE
    public function hasPermission($permission)
    {
        if ($this->role === 'super_admin') {
            return true;
        }
        // 1. Permisos directos
        if ($this->permissions()->where('name', $permission)->exists()) {
            return true;
        }

        // 2. Permisos por rol
        if ($this->roleModel) {
            return $this->roleModel->permissions()
                ->where('name', $permission)
                ->exists();
        }

        return false;
    }
public function getAllPermissions()
{
    if ($this->role === 'super_admin') {
        return \App\Models\Permission::query()->get();
    }
    $rolePermissions = collect();

    if ($this->roleModel) {
        $rolePermissions = $this->roleModel
            ->permissions()
            ->get();
    }

    $userPermissions = $this->permissions()->get();

    return $rolePermissions
        ->merge($userPermissions)
        ->unique('id')
        ->values();
}
}
