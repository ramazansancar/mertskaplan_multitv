<?php
/*
  Name: Multi TV - M3U8
  Version: 1.0.0
  Author: Ramazan Sancar, ramazan@ramazansancar.com.tr
  Licence: MIT Licence - https://github.com/ramazansancar/mertskaplan_multitv/blob/main/LICENSE
  Source: https://github.com/ramazansancar/mertskaplan_multitv
*/

require_once __DIR__ . '/player.php';

$source = isset($_GET['streamUrl']) && is_string($_GET['streamUrl']) ? trim($_GET['streamUrl']) : '';
// Accept both pasted URLs and the Base64 values used by existing channel links.
$url = preg_match('~^https?://~i', $source) ? $source : base64_decode(str_replace(' ', '+', $source), true);
if (!$url || !preg_match('~^https?://~i', $url) || !filter_var($url, FILTER_VALIDATE_URL)) {
    http_response_code(400);
    echo 'Invalid stream URL';
    return;
}
$name = isset($_GET['channelName']) && is_string($_GET['channelName']) ? $_GET['channelName'] : '';
?>
<!doctype html>
<meta charset="utf-8">
<link rel="stylesheet" href="assets/css/embeds.css?v=2">
<body class="player">
<?php channelBadge($name, false); ?>
<video id="video" controls playsinline data-src="<?=html($url)?>" <?=playerOption('mute') ? 'muted' : ''?> <?=playerOption('autoplay') ? 'autoplay' : 'preload="none"'?>></video>
<script src="assets/js/hls-player.js"></script>
</body>
