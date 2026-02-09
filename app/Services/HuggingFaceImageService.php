<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class HuggingFaceImageService
{
    public function generateImage(string $prompt, string $savePath)
    {
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . config('services.huggingface.key'),
            'Content-Type' => 'application/json',
        ])
            ->timeout(300)
            ->post(
                'https://router.huggingface.co/hf-inference/models/stabilityai/stable-diffusion-xl-base-1.0',
                [
                    'inputs' => $prompt,
                    'parameters' => [
                        'width' => 1024,
                        'height' => 1024,
                        'guidance_scale' => 7.5,
                        'num_inference_steps' => 30
                    ]
                ]
            );

        if (!$response->successful()) {
            throw new \Exception(
                'Image generation failed: ' . $response->body()
            );
        }

        // HF returns raw image bytes
        file_put_contents($savePath, $response->body());

        return $savePath;
    }
}
