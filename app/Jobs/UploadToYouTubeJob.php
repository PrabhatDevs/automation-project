<?php

namespace App\Jobs;

use App\Models\VideoJob;
use App\Services\YouTubeService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class UploadToYouTubeJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $videoJobId;
    protected $title;
    protected $description;
    public $timeout = 0; // no timeout
 
    public $tries = 1;
    public $maxExceptions = 1;

    public function __construct($videoJobId, $title, $description)
    {
        $this->videoJobId = $videoJobId;
        $this->title = $title;
        $this->description = $description;
    }

    public function handle(YouTubeService $youtube)
    {
        $videoJob = VideoJob::find($this->videoJobId);

        if (!$videoJob || !$videoJob->output_path) {
            throw new \Exception('Video file not found for upload');
        }

        try {
            $youtube->upload(
                $videoJob->output_path,
                $this->title,
                $this->description
            );

            $videoJob->update([
                'status' => 'uploaded'
            ]);

        } catch (Throwable $e) {

            $videoJob->update([
                'status' => 'upload_failed',
                'error' => $e->getMessage()
            ]);

            throw $e;
        }
    }
}
