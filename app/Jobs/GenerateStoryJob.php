<?php

namespace App\Jobs;

use App\Models\VideoJob;
use App\Services\GeminiService;
use App\Services\HuggingFaceService;
use App\Services\OpenAIService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class GenerateStoryJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected int $jobId;
    protected string $topic;
    protected string $language;
    protected int $duration;

    public function __construct(int $jobId, string $topic, string $language, int $duration)
    {
        $this->jobId = $jobId;
        $this->topic = $topic;
        $this->language = $language;
        $this->duration = $duration;
    }

    public function handle(GeminiService $gemini)
    {
        $job = VideoJob::findOrFail($this->jobId);
        $job->update(['status' => 'generating_story']);

        $story = $gemini->generateStory(
            $this->topic,
            $this->language,
            $this->duration
        );

        $storyPath = storage_path("app/story/job_{$job->id}.json");

        if (!is_dir(dirname($storyPath))) {
            mkdir(dirname($storyPath), 0777, true);
        }

        file_put_contents(
            $storyPath,
            json_encode($story, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
        );

        $job->update([
            'status' => 'story_generated',
            'output_path' => "app/story/job_{$job->id}.json"
        ]);

        // Next step
        GenerateImagesJob::dispatch($job->id);
        // GenerateVoicesJob::dispatch($job->id);
    }


    public function failed(\Throwable $e)
    {
        VideoJob::where('id', $this->jobId)->update([
            'status' => 'failed',
            'error' => $e->getMessage()
        ]);
    }
}
