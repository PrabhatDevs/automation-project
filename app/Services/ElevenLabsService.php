<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class ElevenLabsService
{
    protected string $voiceId = '21m00Tcm4TlvDq8ikWAM';

    public function generate(string $text, string $savePath)
    {
        $response = Http::withHeaders([
            'xi-api-key' => config('services.elevenlabs.key'),
            'Accept' => 'audio/mpeg',
            'Content-Type' => 'application/json',
        ])
            ->withOptions(['stream' => true])
            ->timeout(120)
            ->post(
                "https://api.elevenlabs.io/v1/text-to-speech/{$this->voiceId}",
                [
                    'text' => $this->sanitize($text),
                    'model_id' => 'eleven_multilingual_v2',
                    'voice_settings' => [
                        'stability' => 0.6,
                        'similarity_boost' => 0.7,
                    ],
                ]
            );

        if (!$response->successful()) {
            throw new \Exception('ElevenLabs TTS failed: ' . $response->body());
        }

        file_put_contents(
            $savePath,
            $response->getBody()->getContents()
        );

        if (!file_exists($savePath) || filesize($savePath) < 1000) {
            throw new \Exception('ElevenLabs returned silent audio');
        }

        return $savePath;
    }

    private function sanitize(string $text): string
    {
        $text = trim($text);

        // remove standalone numbers (0, 1, 2, etc.)
        $text = preg_replace('/\b\d+\b/u', '', $text);

        // remove extra newlines
        $text = preg_replace("/\n+/", " ", $text);

        // normalize spaces
        $text = preg_replace('/\s+/', ' ', $text);

        return trim($text);
    }
}
