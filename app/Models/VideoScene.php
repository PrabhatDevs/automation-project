<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VideoScene extends Model
{
    protected $fillable = [
        'video_job_id',
        'scene_no',
        'narration',
        'image_prompt',
        'mood'
    ];
}
