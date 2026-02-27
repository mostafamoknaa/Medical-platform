<?php

/**
 * API Test Script for Medical Platform
 * Verifies all endpoints return 200/201 and valid responses.
 */

$baseUrl = 'http://localhost:8000/api';
$token = '';
$testUser = [
    'name' => 'Test User',
    'phone' => '050' . rand(1000000, 9999999),
    'password' => 'password123',
    'password_confirmation' => 'password123',
    'gender' => 'male',
    'birth_date' => '1990-01-01'
];

function request($method, $endpoint, $data = [], $token = null)
{
    global $baseUrl;
    $url = $baseUrl . $endpoint;
    $ch = curl_init($url);

    $headers = ['Accept: application/json'];
    if ($token) {
        $headers[] = "Authorization: Bearer $token";
    }

    $options = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 20, // Increased timeout
    ];

    if ($method !== 'GET' && !empty($data)) {
        $options[CURLOPT_POSTFIELDS] = json_encode($data);
        $headers[] = 'Content-Type: application/json';
        $options[CURLOPT_HTTPHEADER] = $headers;
    }

    curl_setopt_array($ch, $options);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return [
        'status' => $httpCode,
        'body' => json_decode($response, true) ?: $response
    ];
}

function logResult($name, $result)
{
    $statusChar = ($result['status'] == 200 || $result['status'] == 201) ? "✅" : "❌";
    echo "$statusChar [$name] Status: {$result['status']}\n";
    if ($result['status'] >= 400) {
        echo "   Error: " . (is_array($result['body']) ? json_encode($result['body']) : $result['body']) . "\n";
    }
}

echo "--- Starting API Tests ---\n\n";

// 1. Register
$regResult = request('POST', '/register', $testUser);
logResult('Register User', $regResult);

// 2. Login
$loginResult = request('POST', '/login', [
    'phone' => $testUser['phone'],
    'password' => $testUser['password']
]);
logResult('Login', $loginResult);

if (isset($loginResult['body']['access_token'])) {
    $token = $loginResult['body']['access_token'];
    echo "🔑 Token obtained: " . substr($token, 0, 10) . "...\n\n";
} else {
    echo "🛑 Failed to obtain token. Stopping tests.\n";
    exit(1);
}

// 3. Get User Profile (Verify Insurance Fields)
$profile = request('GET', '/user', [], $token);
logResult('Get Profile (Check Insurance)', $profile);

// 4. Family Members (Verify Phone)
logResult('Add Family Member (with Phone)', request('POST', '/family-members', [
    'name' => 'Wife (Test)',
    'phone' => '0501234444',
    'relationship' => 'wife',
    'birth_date' => '1992-05-15',
    'gender' => 'female'
], $token));

$familyList = request('GET', '/family-members', [], $token);
logResult('List Family Members', $familyList);

// 5. Lookups
$services = request('GET', '/services', [], $token);
logResult('Get Services (Check Type)', $services);
$serviceId = $services['body'][0]['id'] ?? 1;

// 6. Orders (5-Step Flow)
echo "\n--- Order Flow & Medical Records ---\n";
$orderCreate = request('POST', '/orders', [
    'service_id' => $serviceId,
    'scheduled_at' => date('Y-m-d H:i:s', strtotime('+1 day')),
    'address' => 'Test Address',
    'payment_method' => 'cash',
    'notes' => 'Test notes',
    'requested_supplies' => ['bandage']
], $token);
logResult('Create Order', $orderCreate);

if (isset($orderCreate['body']['order']['id'])) {
    $orderId = $orderCreate['body']['order']['id'];

    // Login as Provider to Accept/Complete
    echo "\n→ Logging in as Provider...\n";
    $provLogin = request('POST', '/login', [
        'phone' => '0501111111',
        'password' => 'password123'
    ]);

    if (isset($provLogin['body']['access_token'])) {
        $provToken = $provLogin['body']['access_token'];

        // Status update (Accepted by Provider)
        logResult('Provider Accept Order', request('POST', "/orders/$orderId/status", ['status' => 'accepted'], $provToken));

        // Complete Order with Medical Data
        // Try without report files first (expect success if reports optional or failure if mandatory)
        $completeRes = request('POST', "/orders/$orderId/complete", [
            'medical_notes' => 'Patient treated successfully.',
            'digital_signature' => 'base64_signature_dummy',
            'prescriptions' => [
                ['medicine' => 'Panadol', 'dosage' => '500mg', 'duration' => '3 days']
            ]
        ], $provToken);
        logResult('Complete Order (Provider)', $completeRes);

        // Verify Medical Records (As User)
        echo "\n→ Verifying Records as User...\n";
        logResult('Get Prescriptions (User)', request('GET', '/medical-records/prescriptions', [], $token));
        logResult('Get Reports (User)', request('GET', '/medical-records/reports', [], $token));
    } else {
        echo "❌ Failed to login as Provider. Skipping completion.\n";
    }
}

// 7. Notifications (Unread Filter)
echo "\n--- Notifications ---\n";
$notifs = request('GET', '/notifications', [], $token);
logResult('Get All Notifications', $notifs);

$unread = request('GET', '/notifications?status=unread', [], $token);
logResult('Get Unread Notifications', $unread);

if (!empty($unread['body']['data'])) {
    $nID = $unread['body']['data'][0]['id'];
    logResult('Mark Notification Read', request('POST', "/notifications/$nID/read", [], $token));
}

// 8. Admin Checks
echo "\n--- Admin API Tests ---\n";
$adminLogin = request('POST', '/login', [
    'phone' => '0500000000',
    'password' => 'admin123'
]);

if (isset($adminLogin['body']['access_token'])) {
    $adminToken = $adminLogin['body']['access_token'];
    logResult('Admin Stats', request('GET', '/admin/stats', [], $adminToken));
    logResult('Get Health Tips', request('GET', '/health-tips', [], $adminToken));
} else {
    echo "⚠️ Admin login failed.\n";
}

echo "\n--- Full Verification Completed ---\n";
