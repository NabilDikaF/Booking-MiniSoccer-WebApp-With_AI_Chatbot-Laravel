<?php

namespace App\Enums;

/** Status values for `pembayaran.status_pembayaran`. */
enum PaymentStatus: string
{
    case MenungguVerifikasi = 'Menunggu Verifikasi';
    case Valid              = 'Valid';
    case Ditolak            = 'Ditolak';
}
