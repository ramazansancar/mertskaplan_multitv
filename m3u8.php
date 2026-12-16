<?php
/*
  Name: Multi TV - M3U8
  Version: 1.0.0
  Author: Ramazan Sancar, ramazan@ramazansancar.com.tr
  Licence: MIT Licence - https://github.com/ramazansancar/mertskaplan_multitv/blob/main/LICENSE
  Source: https://github.com/ramazansancar/mertskaplan_multitv
*/

require_once __DIR__ . '/player.php';
if (isset($_GET['ntv'])) {
    require_once __DIR__ . '/ntv.php';
    serveNtvPlaylist($_GET);
    return;
}
require __DIR__ . '/i18n.php';

$url = isset($_GET['streamUrl']) ? Security::streamUrl($_GET['streamUrl']) : '';
if ($url === '') {
    http_response_code(400);
    echo 'Invalid stream URL';
    return;
}
if ($url === NTV_PLAYLIST) {
    $url = 'm3u8.php?ntv=master';
}
$name = isset($_GET['channelName']) ? Security::channelName($_GET['channelName']) : '';
?>
<!doctype html>
<html lang="<?=$lang?>">
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="assets/css/embeds.css?v=3">
<body class="player hls-player">
<?php channelBadge($name, false); ?>
<video id="video" controls playsinline data-src="<?=Security::html($url)?>" <?=Security::playerOption($_GET, 'mute') ? 'muted' : ''?> <?=Security::playerOption($_GET, 'autoplay') ? 'autoplay' : 'preload="none"'?>></video>
<button type="button" id="center-playback" aria-label="<?=$i18n['play-pause']?>"></button>
<button type="button" id="unmute-audio" hidden><?=$i18n['unmute']?></button>
<details id="playback-options" hidden>
    <summary aria-label="<?=$i18n['playback-options']?>" title="<?=$i18n['playback-options']?>">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
            <path d="M3 6h4m4 0h10M3 12h10m4 0h4M3 18h6m4 0h8"/>
            <circle cx="9" cy="6" r="2"/><circle cx="15" cy="12" r="2"/><circle cx="11" cy="18" r="2"/>
        </svg>
    </summary>
    <div class="playback-fields">
        <label hidden><?=$i18n['quality']?>
            <select id="quality" data-auto="<?=$i18n['automatic']?>" data-lowest="<?=$i18n['lowest']?>" data-audio-only="<?=$i18n['audio-only']?>"></select>
        </label>
        <label hidden><?=$i18n['audio-track']?><select id="audio-track"></select></label>
        <label hidden><?=$i18n['subtitles']?><select id="subtitle-track" data-off="<?=$i18n['off']?>"></select></label>
    </div>
</details>
<p id="playback-error" role="alert" hidden><?=$i18n['playback-error']?></p>
<script src="assets/js/hls-player.js?v=3"></script>
</body>
</html>
