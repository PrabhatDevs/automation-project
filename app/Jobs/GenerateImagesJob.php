<?php

namespace App\Jobs;

use App\Models\VideoJob;
use App\Services\GeminiImageService;
use App\Services\StockImageService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class GenerateImagesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;


    public $tries = 2;
    public $timeout = 180;
    public $backoff = 30;
    protected int $jobId;

    public function __construct(int $jobId)
    {
        $this->jobId = $jobId;
    }

    public function handle(GeminiImageService $imageService)
    {
        try {
            
            $job = VideoJob::findOrFail($this->jobId);


            \Log::info('GenerateImagesJob started');



            $job->update(['status' => 'generating_images']);

            $relativePath = ltrim($job->output_path, '/');

            $relativePath = preg_replace('#^app/#', '', $relativePath);

            $storyPath = storage_path('app/' . $relativePath);

            $story = json_decode(file_get_contents($storyPath), true);


            $imageDir = storage_path("app/images/job_{$job->id}");

            if (!is_dir($imageDir)) {
                mkdir($imageDir, 0777, true);
            }

            foreach ($story['scenes'] as $scene) {
                $sceneNo = $scene['scene'];

                $imagePath = "{$imageDir}/scene_{$sceneNo}.png";

                $imageService->generateImage(
                    $scene['image_prompt'],
                    $imagePath
                );
            }

            $job->update(['status' => 'images_generated']);
        } catch (\Throwable $e) {

            \Log::error('GenerateImagesJob failed', [
                'message' => $e->getMessage()
            ]);

            $this->fail($e);
        }
        GenerateVoicesJob::dispatch($job->id);
    }


    public function failed(\Throwable $e)
    {
        VideoJob::where('id', $this->jobId)->update([
            'status' => 'failed',
            'error' => $e->getMessage()
        ]);
    }
}
