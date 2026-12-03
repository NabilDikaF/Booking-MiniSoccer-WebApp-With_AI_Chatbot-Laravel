<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ChatbotProxyTest extends TestCase
{
    public function test_chatbot_proxy_forwards_payload_and_forces_website_source(): void
    {
        $webhookUrl = config('services.n8n.chatbot_webhook_url');

        Http::fake([
            $webhookUrl => Http::response(['output' => 'Halo dari NEP'], 200),
        ]);

        $response = $this->withSession(['_token' => 'test-token'])
            ->postJson('/chatbot/send', [
                'chatInput' => 'Cek harga',
                'sessionId' => 'abc_123',
                'source' => 'whatsapp',
            ], [
                'X-CSRF-TOKEN' => 'test-token',
            ]);

        $response->assertOk()
            ->assertExactJson(['output' => 'Halo dari NEP']);

        Http::assertSent(function (Request $request) use ($webhookUrl): bool {
            return $request->url() === $webhookUrl
                && $request['chatInput'] === 'Cek harga'
                && $request['sessionId'] === 'abc_123'
                && $request['source'] === 'website';
        });
    }

    public function test_chatbot_proxy_validates_input(): void
    {
        Http::fake();

        $response = $this->withSession(['_token' => 'test-token'])
            ->postJson('/chatbot/send', [
                'chatInput' => '',
                'sessionId' => 'bad session!',
            ], [
                'X-CSRF-TOKEN' => 'test-token',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['chatInput', 'sessionId']);

        Http::assertNothingSent();
    }

    public function test_chatbot_proxy_hides_internal_errors_on_upstream_failure(): void
    {
        $webhookUrl = config('services.n8n.chatbot_webhook_url');

        Http::fake([
            $webhookUrl => Http::response(['error' => 'upstream secret error'], 500),
        ]);

        $response = $this->withSession(['_token' => 'test-token'])
            ->postJson('/chatbot/send', [
                'chatInput' => 'Halo',
                'sessionId' => 'abc_123',
            ], [
                'X-CSRF-TOKEN' => 'test-token',
            ]);

        $response->assertStatus(502)
            ->assertJsonStructure(['output']);

        $this->assertStringNotContainsString('n8n:5678', $response->getContent());
    }

    public function test_trusted_proxy_headers_generate_https_asset_urls_and_relative_chatbot_endpoint(): void
    {
        $response = $this->withServerVariables([
            'HTTP_X_FORWARDED_PROTO' => 'https',
            'HTTP_X_FORWARDED_HOST' => 'demo.trycloudflare.com',
            'HTTP_X_FORWARDED_PORT' => '443',
            'REMOTE_ADDR' => '172.18.0.10',
        ])->get('/');

        $response->assertOk()
            ->assertSee('https://demo.trycloudflare.com/logo.png', false)
            ->assertSee("const WEBHOOK_URL = '/chatbot/send';", false)
            ->assertDontSee('localhost:5678', false);
    }
}
