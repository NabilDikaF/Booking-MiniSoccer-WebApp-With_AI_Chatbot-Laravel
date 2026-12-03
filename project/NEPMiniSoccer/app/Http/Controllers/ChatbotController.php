<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class ChatbotController extends Controller
{
    /**
     * Forward website chat messages to the internal n8n webhook.
     */
    public function send(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'chatInput' => ['required', 'string', 'max:1000'],
            'sessionId' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9_-]+$/'],
        ]);

        try {
            $response = Http::timeout(30)
                ->acceptJson()
                ->post(config('services.n8n.chatbot_webhook_url'), [
                    'chatInput' => trim($validated['chatInput']),
                    'sessionId' => $validated['sessionId'],
                    'source' => 'website',
                ]);
        } catch (\Throwable) {
            return response()->json([
                'output' => 'Maaf, server AI sedang tidak dapat dihubungi. Silakan coba beberapa saat lagi.',
            ], 502);
        }

        if (! $response->successful()) {
            return response()->json([
                'output' => 'Maaf, terjadi gangguan saat memproses pesan Anda. Silakan coba lagi.',
            ], 502);
        }

        $json = $response->json();
        if (is_array($json)) {
            return response()->json($json, $response->status());
        }

        $body = trim($response->body());

        return response()->json([
            'output' => $body !== '' ? $body : 'Maaf, saya tidak mengerti respon dari server.',
        ], $response->status());
    }
}
