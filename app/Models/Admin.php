<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Admin extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_PROJECT_MANAGER = 'project-manager';

    public const ROLES = [
        self::ROLE_ADMIN => 'Admin',
        self::ROLE_PROJECT_MANAGER => 'Project Manager',
    ];

    protected $fillable = ['name','email','password','username','mobile','banned','remember_token','image','role'];

    protected $hidden = ['password', 'remember_token'];

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role ?? self::ROLE_ADMIN, $roles, true);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(self::ROLE_ADMIN);
    }

    public function isProjectManager(): bool
    {
        return $this->hasRole(self::ROLE_PROJECT_MANAGER);
    }

    public function getRoleLabelAttribute(): string
    {
        return self::ROLES[$this->role ?? self::ROLE_ADMIN] ?? self::ROLES[self::ROLE_ADMIN];
    }
}
