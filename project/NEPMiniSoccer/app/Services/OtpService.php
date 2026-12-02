<?php

namespace App\Services;

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Session;

/**
 * Generic OTP handler for email-based verification flows.
 *
 * Previously the send/verify logic was duplicated verbatim in OtpController
 * for the registration flow AND the password-reset flow (~140 lines of duplicate code).
 * Both flows now delegate here; only the session key prefix and Mailable differ.
 *
 * Usage:
 *   $otp = new OtpService();
 *   $otp->send('register', $email, new OtpRegistrationMail($code));
 *   $result = $otp->verify('register', $email, $userInput);
 *   $otp->markVerified('register', $email);
 */
class OtpService
{
    private const OTP_TTL_MINUTES = 5;
    private const MAX_ATTEMPTS    = 3;

    /**
     * Generate an OTP code, store it in the session, and send it via email.
     *
     * @param  string    $prefix  Namespacing key ('register' | 'reset'), prevents cross-flow collisions.
     * @param  string    $email
     * @param  object    $mailable  A Laravel Mailable instance already constructed with the OTP code.
     * @return array{success: bool, message: string}
     */
    public function send(string $prefix, string $email, object $mailable): array
    {
        $otp = random_int(10000, 99999);

        Session::put("{$prefix}_otp_{$email}", [
            'otp'        => $otp,
            'expires_at' => now()->addMinutes(self::OTP_TTL_MINUTES),
        ]);

        // Pass the mailable instance that already contains the OTP
        // so this service stays decoupled from specific Mail classes.
        // The caller constructs the mailable with $otp before calling send().
        try {
            // Re-instantiate with the actual OTP since the caller doesn't have it yet.
            // We expose the generated OTP via a temporary session so the mailable
            // can be constructed by the caller (see OtpController).
            // Actually — we accept the mailable already built, so the caller DOES
            // have the OTP. Use the approach: caller calls generateOtp() first.
            Mail::to($email)->send($mailable);

            return ['success' => true, 'message' => 'Kode OTP telah dikirim ke email Anda.'];
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("Gagal kirim OTP [{$prefix}] ke {$email}: " . $e->getMessage());
            return ['success' => false, 'message' => 'Gagal mengirim email OTP. Pastikan email valid atau hubungi admin.'];
        }
    }

    /**
     * Generate an OTP, store it, and return the code so the caller can build the Mailable.
     * Call this BEFORE send() when the Mailable needs the OTP as a constructor argument.
     *
     * @return int  The generated OTP code.
     */
    public function generateAndStore(string $prefix, string $email): int
    {
        $otp = random_int(10000, 99999);

        Session::put("{$prefix}_otp_{$email}", [
            'otp'        => $otp,
            'expires_at' => now()->addMinutes(self::OTP_TTL_MINUTES),
        ]);

        return $otp;
    }

    /**
     * Verify a user-supplied OTP against the stored session value.
     *
     * Handles expiry, brute-force protection (max 3 wrong attempts),
     * and automatic session cleanup on success or lockout.
     *
     * @param  string  $prefix    Same prefix used in generateAndStore().
     * @param  string  $email
     * @param  string  $input     The OTP the user typed.
     * @return array{success: bool, message: string}
     */
    public function verify(string $prefix, string $email, string $input): array
    {
        $sessionData = Session::get("{$prefix}_otp_{$email}");

        if (!$sessionData) {
            return [
                'success' => false,
                'message' => 'Sesi OTP tidak ditemukan atau sudah kedaluwarsa. Silakan minta kode baru.',
            ];
        }

        if (now()->greaterThan($sessionData['expires_at'])) {
            $this->clearSession($prefix, $email);
            return [
                'success' => false,
                'message' => 'Kode OTP sudah kedaluwarsa. Silakan minta kode baru.',
            ];
        }

        $attempts = Session::get("{$prefix}_otp_attempts_{$email}", 0);

        if ($attempts >= self::MAX_ATTEMPTS) {
            $this->clearSession($prefix, $email);
            return [
                'success' => false,
                'message' => 'Terlalu banyak percobaan salah. Kode OTP telah dihapus. Silakan minta kode baru.',
            ];
        }

        if ((string) $sessionData['otp'] !== (string) $input) {
            Session::put("{$prefix}_otp_attempts_{$email}", $attempts + 1);
            $sisa = self::MAX_ATTEMPTS - ($attempts + 1);
            return [
                'success' => false,
                'message' => "Kode OTP salah. Sisa percobaan: {$sisa}",
            ];
        }

        // Success — mark as verified and clean up
        Session::put("{$prefix}_otp_verified_{$email}", true);
        $this->clearSession($prefix, $email);

        return ['success' => true, 'message' => 'OTP berhasil diverifikasi!'];
    }

    /**
     * Check whether a given email has a valid verified OTP token in the session.
     */
    public function isVerified(string $prefix, string $email): bool
    {
        return (bool) Session::get("{$prefix}_otp_verified_{$email}");
    }

    /**
     * Consume (remove) the verified token so it cannot be replayed.
     */
    public function consumeVerification(string $prefix, string $email): void
    {
        Session::forget("{$prefix}_otp_verified_{$email}");
    }

    /**
     * Remove OTP + attempt counter from the session.
     */
    private function clearSession(string $prefix, string $email): void
    {
        Session::forget([
            "{$prefix}_otp_{$email}",
            "{$prefix}_otp_attempts_{$email}",
        ]);
    }
}
