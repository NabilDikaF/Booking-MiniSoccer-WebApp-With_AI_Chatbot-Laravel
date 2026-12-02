<?php

namespace App\Http\Controllers;

use App\Mail\OtpRegistrationMail;
use App\Services\OtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;
use App\Models\User;

/**
 * Handles OTP-based email verification for two flows:
 *   - 'register' : new account registration
 *   - 'reset'    : password reset (lupa password)
 *
 * All OTP generation, storage, expiry, and brute-force logic is delegated
 * to OtpService. This controller only handles HTTP I/O (validate → call service → respond).
 */
class OtpController extends Controller
{
    public function __construct(private readonly OtpService $otp) {}

    // =========================================================================
    // REGISTER FLOW
    // =========================================================================

    public function sendOtp(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => ['required', 'email', 'unique:users,email'],
        ], [
            'email.unique' => 'Email ini sudah terdaftar. Silakan gunakan email lain atau login.',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first('email')], 422);
        }

        $email = $request->email;
        $code  = $this->otp->generateAndStore('register', $email);

        $result = $this->otp->send('register', $email, new OtpRegistrationMail($code));

        return response()->json($result, $result['success'] ? 200 : 500);
    }

    public function verifyOtp(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email',
            'otp'   => 'required|numeric',
        ]);

        $result = $this->otp->verify('register', $request->email, (string) $request->otp);

        return response()->json($result, $result['success'] ? 200 : 400);
    }

    // =========================================================================
    // PASSWORD RESET FLOW
    // =========================================================================

    public function sendResetOtp(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => ['required', 'email', 'exists:users,email'],
        ], [
            'email.exists' => 'Email tidak ditemukan di sistem kami.',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first('email')], 422);
        }

        $email = $request->email;
        $code  = $this->otp->generateAndStore('reset', $email);

        $result = $this->otp->send('reset', $email, new \App\Mail\ResetPasswordMail($code));

        // Reset OTP uses a different success message
        if ($result['success']) {
            $result['message'] = 'Kode OTP Reset Password telah dikirim ke email Anda.';
        }

        return response()->json($result, $result['success'] ? 200 : 500);
    }

    public function verifyResetOtp(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email',
            'otp'   => 'required|numeric',
        ]);

        $result = $this->otp->verify('reset', $request->email, (string) $request->otp);

        if ($result['success']) {
            $result['message'] = 'OTP berhasil diverifikasi! Silakan masukkan password baru Anda.';
        }

        return response()->json($result, $result['success'] ? 200 : 400);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email'    => 'required|email|exists:users,email',
            'password' => 'required|string|min:8|confirmed',
        ], [
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'password.min'       => 'Password minimal harus 8 karakter.',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        $email = $request->email;

        if (!$this->otp->isVerified('reset', $email)) {
            return response()->json(['success' => false, 'message' => 'Anda belum memverifikasi OTP untuk email ini.'], 403);
        }

        $user           = User::where('email', $email)->firstOrFail();
        $user->password = \Illuminate\Support\Facades\Hash::make($request->password);
        $user->save();

        $this->otp->consumeVerification('reset', $email);

        return response()->json(['success' => true, 'message' => 'Password berhasil diubah. Silakan login kembali.']);
    }
}
