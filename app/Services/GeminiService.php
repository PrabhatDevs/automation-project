<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class GeminiService
{
    protected string $endpoint;

    public function __construct()
    {
        $this->endpoint =
            'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent';
    }

    public function generateStory(string $topic, string $language, int $duration): array
    {
        $prompt = <<<PROMPT
You are a professional short-video script writer for YouTube automation.

STRICT RULES (NO EXCEPTIONS):
- Output ONLY valid JSON
- Do NOT use markdown
- Do NOT wrap in ``` or ```json
- No explanations, no extra text
- Follow the exact JSON structure
- Total duration approx {$duration} seconds

LANGUAGE RULES:
- narration MUST be in Hindi only
- image_prompt MUST be in English only
- mood MUST be in English only

STORY FREEDOM (VERY IMPORTANT):
- Generate a completely RANDOM village story every time
- If story have any characters then keep consistence in all scenes but you can also generate story without any main character
- Characters should not change between scenes
- Fixed main character is required
- Village people can be:
  - children
  - old men or women
  - farmers
  - villagers passing by

ENVIRONMENT FREEDOM:
- Story must be set in an Indian village
- Background elements may vary naturally:
  - trees, wells, huts, fields, lanes
- No fixed landmarks are required
- Each scene may show a different part of the village
- Natural village diversity is encouraged

IMAGE PROMPT RULES (VERY IMPORTANT):
- 3D Pixar-style
- High-quality 3D render
- Cinematic lighting
- Soft global illumination
- No text, no watermark
- Same village environment every scene
- Only background, action, and camera angle may change
- Describe camera angle explicitly
- Third-person description only

CAMERA CONTROL (MANDATORY):
- Mention camera angle in every image_prompt
  Examples:
  - wide shot
  - medium shot
  - close-up
  - low angle
  - over-the-shoulder
  - side angle
- Mention character position relative to landmarks


STYLE KEYWORDS (MUST USE IN EVERY image_prompt):
"3D Pixar-style", "high-quality 3D render", "cinematic lighting", "soft global illumination", "Indian village", "consistent character design", "no text", "no watermark"

JSON FORMAT (EXACT):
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

TOPIC:
{$topic}
PROMPT;

        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
            'X-goog-api-key' => config('services.gemini.key'),
        ])->post($this->endpoint, [
                    'contents' => [
                        [
                            'parts' => [
                                ['text' => $prompt]
                            ]
                        ]
                    ]
                ]);

        if (!$response->ok()) {
            throw new \Exception('Gemini API error: ' . $response->body());
        }

        $text = $response['candidates'][0]['content']['parts'][0]['text'] ?? null;

        if (!$text) {
            throw new \Exception('Empty response from Gemini');
        }

        $text = trim($text);
        $text = preg_replace('/^```(?:json)?/i', '', $text);
        $text = preg_replace('/```$/', '', $text);
        $text = trim($text);

        $json = json_decode($text, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \Exception(
                'Gemini returned invalid JSON: ' .
                json_last_error_msg() .
                "\nRAW OUTPUT:\n" .
                $text
            );
        }

        return $json;
    }
}
