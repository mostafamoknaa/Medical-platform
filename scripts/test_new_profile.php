<?php

// Test script for updated Provider Profile API
$baseUrl = "http://localhost:8000/api";
$token = ""; // Will be obtained via login

function callApi($method, $url, $data = [], $token = null)
{
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);

    $headers = ['Accept: application/json'];
    if ($token) {
        $headers[] = "Authorization: Bearer $token";
    }

    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        if (isset($data['id_document']) || isset($data['license_document'])) {
            // Handle file upload
            curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
        } else {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            $headers[] = 'Content-Type: application/json';
        }
    }

    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return ['code' => $httpCode, 'body' => json_decode($response, true)];
}

// 1. Login as Admin/Staff to get a token (or use a test provider)
echo "Logging in...\n";
$loginRes = callApi('POST', "$baseUrl/login", [
    'phone' => '0500000000',
    'password' => 'admin123'
]);

if ($loginRes['code'] !== 200) {
    die("Login failed: " . json_encode($loginRes['body']));
}

$token = $loginRes['body']['access_token'];
echo "Login successful. Token obtained.\n";

// 2. Update Profile with new fields
echo "\nUpdating profile with detailed address and provider docs...\n";
$profileData = [
    'name' => 'Dr. Ahmed Test',
    'city' => 'Riyadh',
    'neighborhood' => 'Al-Olaya',
    'street' => 'Tahlia Street',
    'building_no' => '123',
    'gender' => 'ذكر', // Testing Arabic normalization
    'birth_date' => '1985-05-15',
    'latitude' => 24.7136,
    'longitude' => 46.6753,
    'license_number' => 'MED-998877',
];

$updateRes = callApi('POST', "$baseUrl/user/profile", $profileData, $token);

echo "Response Code: {$updateRes['code']}\n";
if ($updateRes['code'] === 200) {
    echo "Profile updated successfully!\n";
    echo "City: " . ($updateRes['body']['user']['city'] ?? 'N/A') . "\n";
    echo "Gender: " . ($updateRes['body']['user']['gender'] ?? 'N/A') . " (Normalized from ذكر)\n";
} else {
    echo "Profile update failed: " . json_encode($updateRes['body']) . "\n";
}

echo "\nVerification complete.\n";
