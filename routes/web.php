<?php

use App\Http\Controllers\VideoAutomationController;
use App\Http\Controllers\VideoController;
use App\Jobs\GenerateVideoJob;
use App\Jobs\UploadToYouTubeJob;
use App\Models\VideoJob;
use App\Services\FFmpegService;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});
Route::group(['prefix' => 'admin'], function () {
    Route::get('/dashboard', 'AdminController@index')->name('admin.dashboard');
   
});

Route::post('/start-video', [VideoAutomationController::class, 'start']);

// Route::get('/videos', [VideoController::class, 'index']);
Route::get('/api/videos', function () {
    return VideoJob::where('status', 'video_generated')
        ->orderBy('id', 'desc')
        ->get()
        ->map(function ($job) {
            return [
                'id' => $job->id,
                'video_url' => asset(str_replace('storage/app/', 'storage/', $job->output_path)),
                'created_at' => $job->created_at->format('d M Y'),
                'status' => 'Uploaded'
            ];
        });
});
Route::get('/api/video-job/{id}', function ($id) {
    $job = VideoJob::findOrFail($id);

    return [
        'status' => $job->status,
        'video_url' => $job->output_path
            ? asset('storage/' . $job->output_path)
            : null
    ];
});



