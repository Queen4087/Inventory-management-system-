<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    use HasFactory;

    public const ADMIN = 'Admin';

    public const ALL = [self::ADMIN, 'Staff', 'Cashier', 'Viewer'];

    public const ASSIGNABLE_ON_CREATE = ['Staff', 'Cashier', 'Viewer'];

    protected $fillable = ['name'];

    public function users()
    {
        return $this->hasMany(User::class);
    }
}
