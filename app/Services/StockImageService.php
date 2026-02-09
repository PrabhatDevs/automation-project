<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class StockImageService
{
    public function fetchImage(string $prompt, string $savePath)
    {
        // Convert Hindi / long prompt → simple keywords
        $query = $this->simplifyPrompt($prompt);

        $response = Http::get('https://api.unsplash.com/search/photos', [
            'query' => $query,
            'orientation' => 'portrait',
            'per_page' => 1,
            'client_id' => config('services.unsplash.access_key'),
        ]);

        if (!$response->ok() || empty($response['results'])) {
            throw new \Exception('No image found from Unsplash');
        }

        $imageUrl = $response['results'][0]['urls']['regular'];

        $imageData = Http::get($imageUrl)->body();

        if (!is_dir(dirname($savePath))) {
            mkdir(dirname($savePath), 0777, true);
        }

        file_put_contents($savePath, $imageData);

        return $savePath;
    }

    protected function simplifyPrompt(string $prompt): string
    {
        // very simple but effective
        return trim(
            preg_replace('/[^\p{L}\p{N}\s]/u', '', $prompt)
        );
    }
}
