<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Google\Client;
use Google\Service\YouTube;

class YouTubeAuth extends Command
{
    protected $signature = 'youtube:auth';
    protected $description = 'Authorize YouTube API and store token';

    public function handle()
    {
        $client = new Client();
        $client->setAuthConfig(storage_path('app/youtube/client_secret.json'));
        $client->addScope(YouTube::YOUTUBE_UPLOAD);
        $client->setAccessType('offline');
        $client->setPrompt('consent');

        $authUrl = $client->createAuthUrl();
        $this->info("Open this URL in your browser:\n$authUrl\n");

        $code = $this->ask('Paste the authorization code here');
        $accessToken = $client->fetchAccessTokenWithAuthCode($code);

        if (isset($accessToken['error'])) {
            $this->error('Authorization failed');
            return;
        }

        file_put_contents(
            storage_path('app/youtube/token.json'),
            json_encode($accessToken)
        );

        $this->info('YouTube authorization successful. Token saved.');
    }
}
