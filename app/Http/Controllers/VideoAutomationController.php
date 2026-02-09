<?php

namespace App\Http\Controllers;

use App\Jobs\GenerateStoryJob;
use App\Models\VideoJob;
use Illuminate\Http\Request;

class VideoAutomationController extends Controller
{
    public function start(Request $request)
    {
        $job = VideoJob::create([
            'status' => 'story_queued'
        ]);

        GenerateStoryJob::dispatch(
            $job->id,
            $request->input('topic', 'Hard work changes life'),
            $request->input('language', 'hi'),
            (int) $request->input('duration', 30)
        );

        return response()->json([
            'message' => 'Automation started',
            'job_id' => $job->id
        ]);
    }


}

