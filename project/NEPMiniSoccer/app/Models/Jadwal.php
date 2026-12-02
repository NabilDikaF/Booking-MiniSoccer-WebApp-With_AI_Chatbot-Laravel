<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Jadwal extends Model
{
    protected $table = 'jadwal';
    protected $primaryKey = 'id_jadwal';

    protected $fillable = [
        'tanggal',
        'id_harga',
        'status_jadwal',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
        ];
    }

    // Jadwal ini pakai blok harga yang mana
    public function harga()
    {
        return $this->belongsTo(Harga::class, 'id_harga', 'id_harga');
    }

    public function detailBookings()
    {
        return $this->hasMany(DetailBooking::class, 'id_jadwal', 'id_jadwal');
    }

}