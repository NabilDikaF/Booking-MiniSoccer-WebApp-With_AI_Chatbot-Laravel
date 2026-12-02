<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'avatar',
        'no_hp',
        'password',
        'role',
        'last_activity_read_at',
    ];

    protected $primaryKey = 'id';

    // tambahkan relationship ini
    public function bookings()
    {
        return $this->hasMany(Booking::class, 'id_user', 'id');
    }

    public function getFormattedNoHpAttribute()
    {
        if (!$this->no_hp) return '-';
        $val = preg_replace('/\D/', '', $this->no_hp);
        if (strlen($val) > 8) {
            return substr($val, 0, 4) . '-' . substr($val, 4, 4) . '-' . substr($val, 8);
        } elseif (strlen($val) > 4) {
            return substr($val, 0, 4) . '-' . substr($val, 4);
        }
        return $val;
    }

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
        ];
    }
}
