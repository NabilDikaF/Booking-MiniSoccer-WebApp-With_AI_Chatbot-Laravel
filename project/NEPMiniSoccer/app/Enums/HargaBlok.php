<?php

namespace App\Enums;

/**
 * `harga.blok_waktu` values that carry business meaning.
 *
 * Previously HargaController::updatePengaturanMassal() used hardcoded magic
 * strings like 'Pagi', 'Siang', 'Sore', 'Malam', 'Potongan Member' to identify
 * rows. Any typo or case mismatch caused a silent no-op update.
 * Use this enum everywhere those strings appear.
 */
enum HargaBlok: string
{
    case Pagi           = 'Pagi';
    case Siang          = 'Siang';
    case Sore           = 'Sore';
    case Malam          = 'Malam';
    case PotonganMember = 'Potongan Member';

    /** Returns the four main billable time-blocks (excludes PotonganMember). */
    public static function billableBlocks(): array
    {
        return [self::Pagi, self::Siang, self::Sore, self::Malam];
    }
}
