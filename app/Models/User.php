<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'is_super_admin',   // Fitur Lama (Admin Platform)
        'whatsapp_number',  // Fitur Baru (Profil Siswa)
        'show_whatsapp',    // Fitur Baru
        'avatar_url',       // Fitur Baru
        'merchant_id',      // Fitur Baru (Jika user terikat satu merchant spesifik)
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_super_admin' => 'boolean',
            'show_whatsapp' => 'boolean',
        ];
    }

    /**
     * Relasi user ke merchant lewat pivot merchant_users.
     * Digunakan oleh Owner/Staff Merchant.
     */
    public function merchants(): BelongsToMany
    {
        return $this->belongsToMany(Merchant::class, 'merchant_users')
            ->withPivot(['role', 'status'])
            ->withTimestamps();
    }
}