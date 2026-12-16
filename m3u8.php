<?php
/*
  Name: Multi TV - M3U8
  Version: 1.0.0
  Author: Ramazan Sancar, ramazan@ramazansancar.com.tr
  Licence: MIT Licence - https://github.com/ramazansancar/mertskaplan_multitv/blob/main/LICENSE
  Source: https://github.com/ramazansancar/mertskaplan_multitv
*/

require_once __DIR__ . '/player.php';

$url = isset($_GET['streamUrl']) ? Security::streamUrl($_GET['streamUrl']) : '';
if ($url === '') {
    http_response_code(400);
    echo 'Invalid stream URL';
    return;
}
$name = isset($_GET['channelName']) ? Security::channelName($_GET['channelName']) : '';
?>
<!doctype html>
<meta charset="utf-8">
<link rel="stylesheet" href="assets/css/embeds.css?v=2">
<body class="player">
<?php channelBadge($name, false); ?>
<video id="video" controls playsinline data-src="<?=Security::html($url)?>" <?=Security::playerOption($_GET, 'mute') ? 'muted' : ''?> <?=Security::playerOption($_GET, 'autoplay') ? 'autoplay' : 'preload="none"'?>></video>
<script src="assets/js/hls-player.js"></script>
</body>
