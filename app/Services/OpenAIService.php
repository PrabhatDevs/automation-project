<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class OpenAIService
{
    public function generateStory($topic, $language, $duration)
    {
        $prompt = "
You are a professional short video script writer.

Rules:
- Output valid JSON only
- No markdown
- No explanation
- Language: {$language}
- Duration: {$duration} seconds

JSON format:
{
  \"title\": \"\",
  \"scenes\": [
    {
      \"scene\": 1,
      \"narration\": \"\",
      \"image_prompt\": \"\",
      \"mood\": \"\"
    }
  ]
}

Topic: {$topic}
";

        $response = Http::withToken(config('services.openai.key'))
            ->post('https://api.openai.com/v1/chat/completions', [
                'model' => 'gpt-4o-mini',
                'messages' => [
                    ['role' => 'user', 'content' => $prompt]
                ],
                'temperature' => 0.7
            ]);

        // 🔴 If API failed
        if (!$response->successful()) {
            throw new \Exception(
                'OpenAI API HTTP error: ' . $response->body()
            );
        }

        $json = $response->json();

        // 🔴 If OpenAI returned error object
        if (isset($json['error'])) {
            throw new \Exception(
                'OpenAI API error: ' . $json['error']['message']
            );
        }

        // 🔴 If choices missing
        if (!isset($json['choices'][0]['message']['content'])) {
            throw new \Exception(
                'Unexpected OpenAI response: ' . json_encode($json)
            );
        }

        $content = $json['choices'][0]['message']['content'];

        $story = json_decode($content, true);

        if (!$story) {
            throw new \Exception(
                'OpenAI did not return valid JSON: ' . $content
            );
        }

        return $story;
    }
}
