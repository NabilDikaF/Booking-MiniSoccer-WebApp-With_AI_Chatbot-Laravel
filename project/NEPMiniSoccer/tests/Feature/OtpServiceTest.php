<?php

namespace Tests\Feature;

use App\Mail\OtpRegistrationMail;
use App\Services\OtpService;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OtpServiceTest extends TestCase
{
    public function test_send_does_not_overwrite_generated_otp(): void
    {
        Mail::fake();

        $service = new OtpService();
        $email = 'user@example.com';

        $code = $service->generateAndStore('register', $email);
        $sendResult = $service->send('register', $email, new OtpRegistrationMail($code));

        $this->assertTrue($sendResult['success']);

        $verifyResult = $service->verify('register', $email, (string) $code);

        $this->assertTrue($verifyResult['success']);
        $this->assertTrue($service->isVerified('register', $email));
    }

    public function test_resend_resets_wrong_attempt_counter(): void
    {
        Mail::fake();

        $service = new OtpService();
        $email = 'user@example.com';

        $firstCode = $service->generateAndStore('register', $email);
        $wrongCode = (string) ($firstCode === 99999 ? 10000 : $firstCode + 1);

        $this->assertFalse($service->verify('register', $email, $wrongCode)['success']);
        $this->assertFalse($service->verify('register', $email, $wrongCode)['success']);

        $newCode = $service->generateAndStore('register', $email);
        $verifyResult = $service->verify('register', $email, (string) $newCode);

        $this->assertTrue($verifyResult['success']);
        $this->assertTrue($service->isVerified('register', $email));
    }
}
