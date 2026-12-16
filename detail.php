<?php
require_once __DIR__ . '/get.php';

header('Content-Type: application/json; charset=utf-8');
$source = Security::videoSource($_GET);
if ($source[1] === '') {
    http_response_code(400);
}
$result = withChannelNameFallback(lookupVideoSource($source), $_GET);
unset($result['cache'], $result['lastUpdate']);
echo json_encode($result);
