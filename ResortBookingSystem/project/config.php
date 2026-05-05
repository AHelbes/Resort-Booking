<!-- config.php -->
<?php
// Supabase Configuration
// Replace these with your actual Supabase project credentials
define('SUPABASE_URL', 'https://zzxbwyquszhglpwdgoiy.supabase.co');
define('SUPABASE_ANON_KEY', 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6Inp6eGJ3eXF1c3poZ2xwd2Rnb2l5Iiwicm9sZSI6ImFub24iLCJpYXQiOjE3NzI3MTU3NDksImV4cCI6MjA4ODI5MTc0OX0.uxIs26ZDSy0Odubtse5VJW-aaq8WvdqBJfheQjNtr9Q');
define('SUPABASE_SERVICE_KEY', 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6Inp6eGJ3eXF1c3poZ2xwd2Rnb2l5Iiwicm9sZSI6InNlcnZpY2Vfcm9sZSIsImlhdCI6MTc3MjcxNTc0OSwiZXhwIjoyMDg4MjkxNzQ5fQ.RVmGiHY2RrdhuTuzfmLFZY5lB4Vh7RTRWXYpGJJ1JqQ'); // For admin operations

function supabase_request($endpoint, $method = 'GET', $data = null, $use_service_key = false) {
    $url = SUPABASE_URL . '/rest/v1/' . $endpoint;
    $key = $use_service_key ? SUPABASE_SERVICE_KEY : SUPABASE_ANON_KEY;

    $headers = [
        'Content-Type: application/json',
        'apikey: ' . $key,
        'Authorization: Bearer ' . $key,
        'Prefer: return=representation'
    ];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);

    if ($data && in_array($method, ['POST', 'PATCH', 'PUT'])) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    }

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return [
        'status' => $http_code,
        'data' => json_decode($response, true)
    ];
}

session_start();
?>