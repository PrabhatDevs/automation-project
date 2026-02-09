<?php

namespace App\Services;

use Google\Client;
use Google\Service\YouTube;
use Google\Service\YouTube\Video;
use Google\Service\YouTube\VideoSnippet;
use Google\Service\YouTube\VideoStatus;
use Google\Service\Exception as GoogleServiceException;

class YouTubeService
{
    protected function getClient()
    {
        $client = new Client();

        $client->setAuthConfig(
            storage_path('app/youtube/client_secret.json')
        );

        $client->addScope(YouTube::YOUTUBE_UPLOAD);
        $client->setAccessType('offline');
        $client->setPrompt('select_account consent');

        $tokenPath = storage_path('app/youtube/token.json');

        if (!file_exists($tokenPath)) {
            throw new \Exception('YouTube token not found. Run youtube:auth first.');
        }

        $accessToken = json_decode(file_get_contents($tokenPath), true);
        $client->setAccessToken($accessToken);

        if ($client->isAccessTokenExpired()) {
            if ($client->getRefreshToken()) {
                $client->fetchAccessTokenWithRefreshToken(
                    $client->getRefreshToken()
                );
                file_put_contents(
                    $tokenPath,
                    json_encode($client->getAccessToken())
                );
            } else {
                throw new \Exception('YouTube token expired. Re-auth required.');
            }
        }

        return $client;
    }

    public function upload($videoPath, $title, $description)
    {
        putenv('GuzzleHttp\\HandlerStack::force_http1=true');

        if (!file_exists($videoPath)) {
            throw new \Exception('Video file not found: ' . $videoPath);
        }

        if (ob_get_level()) {
            ob_end_clean();
        }

        $client = $this->getClient();
        $youtube = new YouTube($client);

        $snippet = new VideoSnippet();
        $snippet->setTitle($title);
        $snippet->setDescription($description);
        $snippet->setCategoryId('22');

        $status = new VideoStatus();
        $status->setPrivacyStatus('unlisted');

        $video = new Video();
        $video->setSnippet($snippet);
        $video->setStatus($status);

        // 🔥 VERY IMPORTANT
        $client->setDefer(true);

        $request = $youtube->videos->insert(
            'snippet,status',
            $video
        );

        $chunkSize = 256 * 1024; // 256 KB (stable on Windows/Laragon)

        $media = new \Google\Http\MediaFileUpload(
            $client,
            $request,
            'video/mp4',
            null,
            true,
            $chunkSize
        );

        $media->setFileSize(filesize($videoPath));

        $handle = fopen($videoPath, 'rb');
        $statusUpload = false;

        while (!$statusUpload && !feof($handle)) {
            $chunk = fread($handle, $chunkSize);
            $statusUpload = $media->nextChunk($chunk);
        }

        fclose($handle);
        $client->setDefer(false);

        if (!isset($statusUpload['id'])) {
            throw new \Exception('YouTube upload failed (no video ID returned)');
        }

        return $statusUpload['id'];
    }

}
