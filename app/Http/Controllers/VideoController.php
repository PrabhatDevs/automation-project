<?php

namespace App\Http\Controllers;

use App\Models\VideoJob;

class VideoController extends Controller
{
    public function index()
    {
        $videos = VideoJob::where('status', 'video_generated')
            ->orderBy('id', 'desc')
            ->get();

        return view('videos.index', compact('videos'));
    }
}
