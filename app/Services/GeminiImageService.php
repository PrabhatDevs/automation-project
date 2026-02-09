<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class GeminiImageService
{
    protected string $endpoint;

    public function __construct()
    {
        $this->endpoint =
            'https://generativelanguage.googleapis.com/v1beta/models/' .
            'gemini-2.5-flash-image:generateContent';
    }

    public function generateImage(string $prompt, string $savePath): void
    {
        $response = Http::timeout(180)->retry(1, 2000)->withHeaders([
            'Content-Type' => 'application/json',
            'X-Goog-Api-Key' => config('services.gemini.key'),
        ])->post($this->endpoint, [
                    'contents' => [
                        [
                            'parts' => [
                                [
                                    'text' =>
                                        "Generate a realistic cinematic image.\n" .
                                        "Rules:\n" .
                                        "- No text\n" .
                                        "- No watermark\n" .
                                        "- Ultra realistic\n" .
                                        "- Natural lighting\n" .
                                        "- Indian context if applicable\n\n" .
                                        $prompt
                                ]
                            ]
                        ]
                    ]
                ]);

        if (!$response->ok()) {
            throw new \Exception(
                'Gemini Image API error: ' . $response->body()
            );
        }

        $parts = $response->json('candidates.0.content.parts');

        $imageBase64 = null;

        if (is_array($parts)) {
            foreach ($parts as $part) {
                if (isset($part['inlineData']['data'])) {
                    $imageBase64 = $part['inlineData']['data'];
                    break;
                }
            }
        }

        if (!$imageBase64) {
            throw new \Exception(
                'No image returned from Gemini. Raw response: ' .
                json_encode($response->json())
            );
        }


        if (!is_dir(dirname($savePath))) {
            mkdir(dirname($savePath), 0777, true);
        }

        file_put_contents(
            $savePath,
            base64_decode($imageBase64)
        );
    }
}
