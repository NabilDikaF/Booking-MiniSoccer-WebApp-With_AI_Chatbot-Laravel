<?php

namespace App\Http\Controllers\Traits;

use Illuminate\Http\Request;

/**
 * Trait untuk membersihkan format nomor HP dari input form.
 * Menghilangkan karakter strip (-) sebelum validasi/simpan.
 * 
 * Digunakan di: AuthController, ProfileController, UserController
 */
trait CleansPhoneNumber
{
    protected function cleanPhoneNumber(Request $request): void
    {
        if ($request->has('no_hp') && $request->no_hp) {
            $request->merge([
                'no_hp' => str_replace('-', '', $request->no_hp)
            ]);
        }
    }
}
