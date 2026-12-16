<?php
require_once __DIR__ . '/get.php';

header('Content-Type: application/json; charset=utf-8');
$result = getVideoId($_GET);
unset($result['cache'], $result['lastUpdate']);
echo json_encode($result);
