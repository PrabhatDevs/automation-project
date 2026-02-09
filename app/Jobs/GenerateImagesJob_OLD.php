<?php

namespace App\Jobs;

use App\Models\VideoJob;
use App\Services\HuggingFaceImageService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class GenerateImagesJob_OLD implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 0;

    protected $jobId;

    public function __construct($jobId)
    {
        $this->jobId = $jobId;
    }

    public function handle(HuggingFaceImageService $imageService)
    {
        $videoJob = VideoJob::findOrFail($this->jobId);
        $videoJob->update(['status' => 'generating_images']);

        $storyPath = $videoJob->output_path;
        $story = json_decode(file_get_contents($storyPath), true);

        $imageDir = storage_path("app/images/job_{$videoJob->id}");

        if (!is_dir($imageDir)) {
            mkdir($imageDir, 0777, true);
        }

        foreach ($story['scenes'] as $scene) {
            $sceneNo = $scene['scene'];

            $prompt = $scene['image_prompt'] .
                ', cinematic lighting, ultra realistic, 4k, no text, no watermark';

            $imagePath = "{$imageDir}/scene_{$sceneNo}.png";

            $imageService->generateImage($prompt, $imagePath);
        }

        $videoJob->update([
            'status' => 'images_generated'
        ]);
        GenerateVoicesJob::dispatch($videoJob->id);

    }

    public function failed(\Throwable $e)
    {
        VideoJob::where('id', $this->jobId)->update([
            'status' => 'failed',
            'error' => $e->getMessage()
        ]);
    }
}
