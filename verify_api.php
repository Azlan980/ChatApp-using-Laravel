<?php

$baseUrl = 'http://127.0.0.1:8000/api';
$email = 'test_' . time() . '@example.com';
$password = 'password';

function request($method, $endpoint, $data = [], $token = null) {
    global $baseUrl;
    $url = $baseUrl . $endpoint;
    $ch = curl_init($url);
    
    $headers = ['Content-Type: application/json', 'Accept: application/json'];
    if ($token) {
        $headers[] = 'Authorization: Bearer ' . $token;
    }

    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    
    if (!empty($data)) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    }
    
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    return ['code' => $httpCode, 'body' => json_decode($response, true)];
}

echo "1. Registering User ($email)...\n";
$res = request('POST', '/register', [
    'name' => 'Test User',
    'email' => $email,
    'password' => $password
]);
echo "Status: " . $res['code'] . "\n";
if ($res['code'] !== 201) {
    print_r($res['body']);
    exit(1);
}
$token = $res['body']['access_token'];
$userId = $res['body']['user']['id'];
echo "Token received: " . substr($token, 0, 10) . "...\n\n";

echo "2. Creating Workspace...\n";
$res = request('POST', '/workspaces', [
    'name' => 'Test Workspace',
    'description' => 'A test workspace'
], $token);
echo "Status: " . $res['code'] . "\n";
if ($res['code'] !== 201) {
    print_r($res['body']);
    exit(1);
}
$workspaceId = $res['body']['id'];
echo "Workspace ID: $workspaceId\n\n";

echo "3. Creating Team in Workspace...\n";
$res = request('POST', '/teams', [
    'workspace_id' => $workspaceId,
    'name' => 'Engineering',
    'description' => 'Tech team'
], $token);
echo "Status: " . $res['code'] . "\n";
if ($res['code'] !== 201) {
    print_r($res['body']);
    exit(1);
}
$teamId = $res['body']['id'];
echo "Team ID: $teamId\n\n";

echo "4. Creating Public Channel in Team...\n";
$res = request('POST', '/channels', [
    'team_id' => $teamId,
    'name' => 'general',
    'type' => 'public'
], $token);
echo "Status: " . $res['code'] . "\n";
if ($res['code'] !== 201) {
    print_r($res['body']);
    exit(1);
}
$channelId = $res['body']['id'];
echo "Channel ID: $channelId\n\n";

echo "5. Sending Message to Channel...\n";
$res = request('POST', '/messages', [
    'channel_id' => $channelId,
    'content' => 'Hello World!'
], $token);
echo "Status: " . $res['code'] . "\n";
if ($res['code'] !== 201) {
    print_r($res['body']);
    exit(1);
}
echo "Message sent!\n\n";

echo "6. Fetching Messages...\n";
$res = request('GET', "/channels/$channelId/messages", [], $token);
echo "Status: " . $res['code'] . "\n";
if ($res['code'] !== 200) {
    print_r($res['body']);
    exit(1);
}
$count = count($res['body']['data']);
echo "Messages fetched: $count\n";
echo "Content: " . $res['body']['data'][0]['content'] . "\n\n";

echo "Verification Complete!\n";
