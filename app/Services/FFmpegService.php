<?php

namespace App\Services;

class FFmpegService
{
    private function resolvePath(string $path): string
    {
        $path = ltrim($path, '/');

        // ✅ CASE 1: already absolute Windows path (C:\...)
        if (preg_match('#^[A-Za-z]:\\\\#', $path)) {
            return $path;
        }

        // ✅ CASE 2: already absolute storage path
        if (str_starts_with($path, storage_path())) {
            return $path;
        }

        // ❌ remove accidental "app/"
        $path = preg_replace('#^app/#', '', $path);

        // ✅ CASE 3: relative path → make absolute
        return storage_path('app/' . $path);
    }

    public function imageWithAudioToVideo(
        string $image,
        string $audio,
        string $output
    ) {
        $imagePath = $this->resolvePath($image);
        $audioPath = $this->resolvePath($audio);
        $outputPath = $this->resolvePath($output);

        if (!file_exists($imagePath)) {
            throw new \Exception('Image not found: ' . $imagePath);
        }

        if (!file_exists($audioPath)) {
            throw new \Exception('Audio not found: ' . $audioPath);
        }

        if (!is_dir(dirname($outputPath))) {
            mkdir(dirname($outputPath), 0777, true);
        }

        $cmd = sprintf(
            'ffmpeg -y -loop 1 -framerate 30 -i %s -i %s ' .
            '-filter_complex "' .
            // base 9:16 canvas (no stretch)
            '[0:v]scale=1080:1920:force_original_aspect_ratio=decrease,' .
            'pad=1080:1920:(ow-iw)/2:(oh-ih)/2,setsar=1[base];' .

            // smooth cinematic zoom + fade
            '[base]scale=iw*(1+0.0006*n):ih*(1+0.0006*n):eval=frame,' .
            'crop=1080:1920:(iw-1080)/2:(ih-1920)/2,' .
            'fade=t=in:st=0:d=1,' .
            'fade=t=out:st=5:d=1[fg];' .

            // blurred background
            '[0:v]scale=1080:1920,boxblur=25:2[bg];' .

            // overlay fg on bg
            '[bg][fg]overlay=0:0' .
            '" ' .
            '-af "afade=t=in:st=0:d=1,afade=t=out:st=5:d=1" ' .
            '-t 6 ' .
            '-c:v libx264 -pix_fmt yuv420p ' .
            '-c:a aac -shortest %s',
            escapeshellarg($imagePath),
            escapeshellarg($audioPath),
            escapeshellarg($outputPath)
        );



        exec($cmd, $out, $code);

        if ($code !== 0 || !file_exists($outputPath)) {
            throw new \Exception('FFmpeg scene render failed');
        }
        \Log::info('[FFmpegService] Resolved paths', [
            'image' => $imagePath,
            'audio' => $audioPath,
            'output' => $outputPath,
        ]);

        return $outputPath;
    }

    public function concatVideos(array $videos, string $output)
    {
        $listFile = tempnam(sys_get_temp_dir(), 'ffmpeg_');
        $content = '';

        foreach ($videos as $v) {
            $videoPath = $this->resolvePath($v);

            if (!file_exists($videoPath)) {
                throw new \Exception('Video missing: ' . $videoPath);
            }

            $content .= "file '" . str_replace("'", "'\\''", $videoPath) . "'\n";
        }

        file_put_contents($listFile, $content);

        $outputPath = $this->resolvePath($output);

        if (!is_dir(dirname($outputPath))) {
            mkdir(dirname($outputPath), 0777, true);
        }

        $cmd = sprintf(
            'ffmpeg -y -f concat -safe 0 -i %s -c copy %s',
            escapeshellarg($listFile),
            escapeshellarg($outputPath)
        );

        exec($cmd, $out, $code);
        unlink($listFile);

        if ($code !== 0 || !file_exists($outputPath)) {
            throw new \Exception('FFmpeg merge failed');
        }

        return $outputPath;
    }
}
