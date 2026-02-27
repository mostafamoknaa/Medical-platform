<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FcmService
{
    protected $projectId;
    protected $credentialsPath;

    public function __construct()
    {
        $this->projectId = env('FIREBASE_PROJECT_ID');
        $this->credentialsPath = storage_path('app/firebase-auth.json');
    }

    /**
     * Send a notification to a specific FCM token.
     */
    public function sendPushNotification($deviceToken, $title, $body, $data = [])
    {
        if (empty($deviceToken)) {
            return false;
        }

        $url = "https://fcm.googleapis.com/v1/projects/{$this->projectId}/messages:send";

        $accessToken = $this->getAccessToken();
        if (!$accessToken) {
            Log::error("FCM: Failed to retrieve Access Token. Check firebase-auth.json");
            return false;
        }

        $payload = [
            'message' => [
                'token' => $deviceToken,
                'notification' => [
                    'title' => $title,
                    'body' => $body,
                ],
                'data' => array_map('strval', $data), // FCM data values must be strings
                'android' => [
                    'priority' => 'high',
                    'notification' => [
                        'sound' => 'default',
                        'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
                    ],
                ],
                'apns' => [
                    'payload' => [
                        'aps' => [
                            'alert' => [
                                'title' => $title,
                                'body' => $body,
                            ],
                            'sound' => 'default',
                        ],
                    ],
                ],
            ],
        ];

        $response = Http::withToken($accessToken)
            ->post($url, $payload);

        if ($response->successful()) {
            return true;
        }

        Log::error("FCM Send Error: " . $response->body());
        return false;
    }

    /**
     * Get OAuth2 Access Token using Google Service Account.
     * Note: This requires google/auth package for professional use.
     * For now, returns a mock or handles the manual JWT exchange.
     */
    protected function getAccessToken()
    {
        // For development/demonstration, we assume the environment might not have the JSON yet.
        // In a real production app, you'd use Google\Client or similar.
        if (!file_exists($this->credentialsPath)) {
            Log::warning("FCM: firebase-auth.json not found in storage/app/");
            return null;
        }

        // Implementation would go here...
        return "MOCK_TOKEN_LOG_ONLY";
    }
}
