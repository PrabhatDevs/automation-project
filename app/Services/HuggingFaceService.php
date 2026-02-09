<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class HuggingFaceService
{
    public function generateStory($topic, $language, $duration)
    {
        $prompt = <<<PROMPT
Return ONLY valid JSON.
No text. No explanation. No markdown.

JSON format:
{
  "title": "",
  "scenes": [
    {
      "scene": 1,
      "narration": "",
      "image_prompt": "",
      "mood": ""
    }
  ]
}

Write a short motivational story.
Language: {$language}
Duration: {$duration} seconds
Topic: {$topic}
PROMPT;

        for ($attempt = 1; $attempt <= 2; $attempt++) {

            $response = \Illuminate\Support\Facades\Http::withHeaders([
                'Authorization' => 'Bearer ' . config('services.huggingface.key'),
                'Content-Type' => 'application/json',
            ])
                ->timeout(180)
                ->post('https://router.huggingface.co/v1/chat/completions', [
                    'model' => 'zai-org/GLM-4.7-Flash:novita',
                    'messages' => [
                        ['role' => 'user', 'content' => $prompt],
                    ],
                    'temperature' => 0.2,
                    'max_tokens' => 800,
                ]);

            if (!$response->successful()) {
                continue;
            }

            $raw = $response->json()['choices'][0]['message']['content'] ?? '';

            $start = strpos($raw, '{');
            $end = strrpos($raw, '}');

            if ($start !== false && $end !== false) {
                $jsonString = substr($raw, $start, $end - $start + 1);
                $story = json_decode($jsonString, true);

                if ($story) {
                    return $story;
                }
            }
        }

        // 🔥 FALLBACK (NEVER FAIL PIPELINE)
        return [
            "title" => "मेहनत की कहानी",
            "scenes" => [
                [
                    "scene" => 1,
                    "narration" => "एक छोटा लड़का हर सुबह सपनों के साथ उठता था।",
                    "image_prompt" => "indian village boy early morning cinematic",
                    "mood" => "hopeful"
                ],
                [
                    "scene" => 2,
                    "narration" => "लोग उसका मज़ाक उड़ाते थे, लेकिन वह रुका नहीं।",
                    "image_prompt" => "village people laughing at boy emotional scene",
                    "mood" => "sad"
                ],
                [
                    "scene" => 3,
                    "narration" => "मेहनत ने उसकी ज़िंदगी बदल दी।",
                    "image_prompt" => "successful indian man sunrise victory cinematic",
                    "mood" => "inspiring"
                ]
            ]
        ];
    }


}
