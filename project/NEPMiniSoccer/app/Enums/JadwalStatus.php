<?php

namespace App\Enums;

/** Status values for `jadwal.status_jadwal`. */
enum JadwalStatus: string
{
    case Tersedia   = 'Tersedia';
    case Pending    = 'Pending';
    case Terbooking = 'Terbooking';
    case Maintenance = 'Maintenance';
    case Tutup      = 'Tutup';
}
