<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ZoomService
{
    protected $accountId;
    protected $clientId;
    protected $clientSecret;
    protected $baseUrl = 'https://api.zoom.us/v2';

    public function __construct()
    {
        $this->accountId = config('services.zoom.account_id');
        $this->clientId = config('services.zoom.client_id');
        $this->clientSecret = config('services.zoom.client_secret');
    }

    /**
     * Get OAuth Access Token using Server-to-Server flow.
     */
    protected function getAccessToken()
    {
        try {
            $response = Http::asForm()
                ->withBasicAuth($this->clientId, $this->clientSecret)
                ->post("https://zoom.us/oauth/token", [
                    'grant_type' => 'account_credentials',
                    'account_id' => $this->accountId,
                ]);

            if ($response->successful()) {
                return $response->json('access_token');
            }

            Log::error('Zoom Auth Failed', $response->json());
            return null;
        } catch (\Exception $e) {
            Log::error('Zoom Auth Exception: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Create a Zoom Meeting.
     */
    public function createMeeting($topic, $startTime, $duration = 40)
    {
        $accessToken = $this->getAccessToken();

        if (!$accessToken) {
            return null;
        }

        try {
            $response = Http::withToken($accessToken)
                ->post("{$this->baseUrl}/users/me/meetings", [
                    'topic' => $topic,
                    'type' => 2, // Scheduled meeting
                    'start_time' => $startTime->format('Y-m-d\TH:i:s'),
                    'duration' => $duration,
                    'settings' => [
                        'host_video' => true,
                        'participant_video' => true,
                        'join_before_host' => false,
                        'mute_upon_entry' => true,
                        'waiting_room' => true,
                    ],
                ]);

            if ($response->successful()) {
                return $response->json();
            }

            Log::error('Zoom Meeting Creation Failed', $response->json());
            return null;
        } catch (\Exception $e) {
            Log::error('Zoom Meeting Exception: ' . $e->getMessage());
            return null;
        }
    }
}
