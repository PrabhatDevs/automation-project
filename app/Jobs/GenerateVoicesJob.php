<?php

namespace App\Jobs;

use App\Models\VideoJob;
use App\Services\ElevenLabsService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class GenerateVoicesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 1;
    public $timeout = 180;

    protected int $jobId;

    public function __construct(int $jobId)
    {
        $this->jobId = $jobId;
    }

    public function handle(ElevenLabsService $tts)
    {
        $videoJob = VideoJob::findOrFail($this->jobId);
        $videoJob->update(['status' => 'generating_voices']);

        // DB value example: app/story/job_54.json
        $rawPath = ltrim($videoJob->output_path, '/');

        // Possible absolute paths
        $possiblePaths = [
            storage_path('app/' . preg_replace('#^app/#', '', $rawPath)),
            storage_path('app/' . $rawPath),
        ];

        Log::info('Looking for story JSON in paths: ' . implode(', ', $possiblePaths));
      
        $storyPath = null;

        foreach ($possiblePaths as $path) {
            if (file_exists($path)) {
                $storyPath = $path;
                break;
            }
        }

        if (!$storyPath) {
            throw new \Exception(
                'Story JSON not found. Tried: ' . implode(', ', $possiblePaths)
            );
        }

        $story = json_decode(file_get_contents($storyPath), true);




        if (!is_array($story) || !isset($story['scenes'])) {
            throw new \Exception('Invalid story JSON structure: ' . $storyPath);
        }

        $audioDir = storage_path("app/audios/job_{$videoJob->id}");
        if (!is_dir($audioDir)) {
            mkdir($audioDir, 0777, true);
        }

        foreach ($story['scenes'] as $scene) {

            if (!isset($scene['scene'], $scene['narration'])) {
                continue;
            }

            $sceneNo = (int) $scene['scene'];
            $text = trim($scene['narration']);

            if ($text === '' || mb_strlen($text) < 3) {
                continue;
            }

            $audioPath = "{$audioDir}/scene_{$sceneNo}.mp3";

            $tts->generate($text, $audioPath);
        }

        $videoJob->update(['status' => 'voices_generated']);
        
        GenerateVideoJob::dispatch($videoJob->id);
    }

    public function failed(\Throwable $e)
    {
        VideoJob::where('id', $this->jobId)->update([
            'status' => 'failed',
            'error' => $e->getMessage()
        ]);
    }
}
