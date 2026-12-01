<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Role extends Model
{
    public const SUPER_ADMIN = 'super_admin';
    public const ADMIN_KEPEGAWAIAN = 'admin_kepegawaian';
    public const ADMIN_UNIT = 'admin_unit';
    public const PIMPINAN_VIEWER = 'pimpinan_viewer';

    protected $fillable = [
        'slug',
        'nama_role',
        'deskripsi',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_roles')->withTimestamps();
    }
}
