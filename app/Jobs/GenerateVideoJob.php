<?php

namespace App\Jobs;

use App\Models\VideoJob;
use App\Services\FFmpegService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class GenerateVideoJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 1;
    public $timeout = 300;

    protected int $jobId;

    public function __construct(int $jobId)
    {
        $this->jobId = $jobId;
    }

    public function handle(FFmpegService $ffmpeg)
    {
        Log::info('[GenerateVideoJob] Started', [
            'job_id' => $this->jobId
        ]);

        $job = VideoJob::findOrFail($this->jobId);
        $job->update(['status' => 'generating_video']);

        /**
         * PRIVATE INPUT PATHS (storage/app)
         */
        $imageDir = storage_path("app/images/job_{$job->id}");
        $audioDir = storage_path("app/audios/job_{$job->id}");

        Log::info('[GenerateVideoJob] Input directories', [
            'imageDir' => $imageDir,
            'audioDir' => $audioDir,
            'imageDir_exists' => is_dir($imageDir),
            'audioDir_exists' => is_dir($audioDir),
        ]);

        /**
         * PUBLIC OUTPUT PATH (public/storage)
         */
        $videoDir = public_path("storage/videos/job_{$job->id}");

        if (!is_dir($videoDir)) {
            mkdir($videoDir, 0777, true);
            Log::info('[GenerateVideoJob] Created video output directory', [
                'videoDir' => $videoDir
            ]);
        }

        $sceneVideos = [];

        /**
         * Resolve Story JSON path
         */
        $storyPath = $job->story_path ?? $job->output_path;
        Log::info('[GenerateVideoJob] Raw story path from DB', [
            'storyPath' => $storyPath
        ]);

        $storyPath = ltrim($storyPath, '/');

        if (!str_starts_with($storyPath, storage_path())) {
            $storyPath = preg_replace('#^app/#', '', $storyPath);
            $storyPath = storage_path('app/' . $storyPath);
        }

        Log::info('[GenerateVideoJob] Resolved story path', [
            'storyPath' => $storyPath,
            'exists' => file_exists($storyPath)
        ]);

        if (!file_exists($storyPath)) {
            throw new \Exception('Story JSON not found: ' . $storyPath);
        }

        $story = json_decode(file_get_contents($storyPath), true);

        if (!is_array($story) || !isset($story['scenes'])) {
            throw new \Exception('Invalid story JSON structure');
        }

        Log::info('[GenerateVideoJob] Story loaded', [
            'scene_count' => count($story['scenes'])
        ]);

        /**
         * Scene-wise video generation
         */
        foreach ($story['scenes'] as $scene) {

            $n = $scene['scene'];

            $image = "{$imageDir}/scene_{$n}.png";
            $audio = "{$audioDir}/scene_{$n}.mp3";
            $sceneOut = "{$videoDir}/scene_{$n}.mp4";

            Log::info('[GenerateVideoJob] Processing scene', [
                'scene' => $n,
                'image_exists' => file_exists($image),
                'audio_exists' => file_exists($audio),
                'output' => $sceneOut
            ]);

            if (!file_exists($image) || !file_exists($audio)) {
                throw new \Exception("Missing image or audio for scene {$n}");
            }

            $ffmpeg->imageWithAudioToVideo($image, $audio, $sceneOut);

            Log::info('[GenerateVideoJob] Scene rendered', [
                'scene' => $n,
                'output_exists' => file_exists($sceneOut),
                'size' => file_exists($sceneOut) ? filesize($sceneOut) : 0
            ]);

            $sceneVideos[] = $sceneOut;
        }

        /**
         * Final video merge
         */
        $finalAbsolute = "{$videoDir}/final.mp4";

        Log::info('[GenerateVideoJob] Merging scenes', [
            'count' => count($sceneVideos),
            'final' => $finalAbsolute
        ]);

        $ffmpeg->concatVideos($sceneVideos, $finalAbsolute);

        @chmod($finalAbsolute, 0644);

        Log::info('[GenerateVideoJob] Final video generated', [
            'path' => $finalAbsolute,
            'size' => file_exists($finalAbsolute) ? filesize($finalAbsolute) : 0
        ]);

        /**
         * Store relative path in DB
         */
        $finalRelative = "storage/videos/job_{$job->id}/final.mp4";

        $job->update([
            'status' => 'video_generated',
            'output_path' => $finalRelative
        ]);

        Log::info('[GenerateVideoJob] Completed successfully', [
            'job_id' => $job->id,
            'output_path' => $finalRelative
        ]);
    }

    public function failed(\Throwable $e)
    {
        Log::error('[GenerateVideoJob] Failed', [
            'job_id' => $this->jobId,
            'error' => $e->getMessage()
        ]);

        VideoJob::where('id', $this->jobId)->update([
            'status' => 'failed',
            'error' => $e->getMessage()
        ]);
    }
}
