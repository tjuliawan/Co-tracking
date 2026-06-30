<?php
$ctx = stream_context_create(['http' => ['ignore_errors' => true, 'timeout' => 10]]);
$urls = ['http://127.0.0.1:8000/driver-hub/dashboard', 'http://127.0.0.1:8000/driver-hub/'];
foreach ($urls as $u) {
    $h = @file_get_contents($u, false, $ctx);
    $status = $http_response_header[0] ?? 'NONE';
    echo "URL: $u\nSTATUS: $status\nLEN: " . strlen($h) . "\n\n";
}
