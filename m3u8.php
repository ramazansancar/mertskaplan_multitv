<?php
/*
  Name: Multi TV - M3U8
  Version: 1.0.0
  Author: Ramazan Sancar, ramazan@ramazansancar.com.tr
  Licence: MIT Licence - https://github.com/ramazansancar/mertskaplan_multitv/blob/main/LICENSE
  Source: https://github.com/ramazansancar/mertskaplan_multitv
*/

require_once __DIR__ . '/app/player.php';
if (isset($_GET['ntv'])) {
    require_once __DIR__ . '/app/ntv.php';
    serveNtvPlaylist($_GET);
    return;
}
require __DIR__ . '/app/i18n.php';

$url = isset($_GET['streamUrl']) ? Security::streamUrl($_GET['streamUrl']) : '';
if ($url === '') {
    http_response_code(400);
    echo 'Invalid stream URL';
    return;
}
$name = isset($_GET['channelName']) ? Security::channelName($_GET['channelName']) : '';
?>
<!doctype html>
<html lang="<?=$lang?>">
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="assets/css/hls-player.css?v=1">
<body class="player hls-player">
<video id="video" controls playsinline data-src="<?=Security::html($url)?>"
    <?php if ($url === NTV_PLAYLIST): ?>data-playlist-fallback="m3u8.php?ntv=master"<?php endif; ?>
    <?=Security::playerOption($_GET, 'mute') ? 'muted' : ''?> <?=Security::playerOption($_GET, 'autoplay') ? 'autoplay' : 'preload="none"'?>></video>
<?php if ($name !== ''): ?>
<div class="channel-name" title="<?=Security::html($name)?>">
    <svg width="14" height="14" viewBox="0 0 14 14" fill="currentColor" aria-hidden="true">
        <rect width="6" height="6" rx="1.5"/><rect x="8" width="6" height="6" rx="1.5" opacity=".65"/>
        <rect y="8" width="6" height="6" rx="1.5" opacity=".65"/><rect x="8" y="8" width="6" height="6" rx="1.5"/>
    </svg>
    <span><?=Security::html($name)?></span>
    <span class="equalizer" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
</div>
<?php endif; ?>
<div id="audio-screen">
    <div class="equalizer" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div>
    <span><?=$i18n['audio-only']?></span>
    <button type="button" id="unmute-audio"><?=$i18n['unmute']?></button>
</div>
<button type="button" id="center-playback" aria-label="<?=$i18n['play']?>">
    <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M6 4.8Q6 2.6 8 3.7L21 11Q22.5 12 21 13L8 20.3Q6 21.4 6 19.2Z"/></svg>
</button>
<div id="controls">
    <input type="range" id="seek" min="0" max="1000" value="0" aria-label="<?=$i18n['seek']?>" hidden>
    <div class="control-row">
        <button type="button" id="play-toggle" data-on="<?=$i18n['pause']?>" data-off="<?=$i18n['play']?>">
            <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path class="off" d="M6 4.8Q6 2.6 8 3.7L21 11Q22.5 12 21 13L8 20.3Q6 21.4 6 19.2Z"/>
                <path class="on" d="M5 4h5v16H5zm9 0h5v16h-5z"/>
            </svg>
        </button>
        <button type="button" id="mute-toggle" data-on="<?=$i18n['unmute']?>" data-off="<?=$i18n['mute']?>">
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <path fill="currentColor" stroke="none" d="M2 8h4l5-4q1-.7 1 .6v14.8q0 1.3-1 .6l-5-4H2z"/>
                <path class="off" d="M15.5 8.5a5 5 0 0 1 0 7M18.5 5a10 10 0 0 1 0 14"/>
                <path class="on" d="m16 9 6 6m0-6-6 6"/>
            </svg>
        </button>
        <input type="range" id="volume" min="0" max="100" aria-label="<?=$i18n['volume']?>">
        <button type="button" id="go-live" aria-label="<?=$i18n['go-live']?>" title="<?=$i18n['go-live']?>" hidden>
            <span><?=$i18n['program-live']?></span>
        </button>
        <span id="clock" hidden><span id="elapsed"></span><span id="duration"></span></span>
        <span class="spacer"></span>
        <details id="playback-options" hidden>
            <summary aria-label="<?=$i18n['playback-options']?>" title="<?=$i18n['playback-options']?>">
                <span id="resolution"></span>
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M3 6h4m4 0h10M3 12h10m4 0h4M3 18h6m4 0h8"/>
                    <circle cx="9" cy="6" r="2"/><circle cx="15" cy="12" r="2"/><circle cx="11" cy="18" r="2"/>
                </svg>
            </summary>
            <div class="playback-fields">
                <strong><?=$i18n['playback-options']?></strong>
                <label hidden><?=$i18n['quality']?>
                    <select id="quality" data-auto="<?=$i18n['automatic']?>" data-lowest="<?=$i18n['lowest']?>" data-audio-only="<?=$i18n['audio-only']?>"></select>
                </label>
                <label hidden><?=$i18n['audio-track']?><select id="audio-track"></select></label>
                <label hidden><?=$i18n['subtitles']?><select id="subtitle-track" data-off="<?=$i18n['off']?>"></select></label>
            </div>
        </details>
        <button type="button" id="pip-toggle" data-on="<?=$i18n['exit-pip']?>" data-off="<?=$i18n['pip']?>" hidden>
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <rect x="2" y="4" width="20" height="16" rx="2.5"/>
                <rect x="11" y="11" width="8" height="6" rx="1" fill="currentColor" stroke="none"/>
            </svg>
        </button>
        <button type="button" id="fullscreen-toggle" data-on="<?=$i18n['exit-fullscreen']?>" data-off="<?=$i18n['fullscreen']?>">
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <path class="off" d="M3 9V4h6m6 0h6v5m0 6v5h-6m-6 0H3v-5"/>
                <path class="on" d="M3 9h6V3m6 0v6h6m0 6h-6v6m-6 0v-6H3"/>
            </svg>
        </button>
    </div>
</div>
<div id="playback-error" role="alert" hidden>
    <?=$i18n['playback-error']?>
    <button type="button" id="retry"><?=$i18n['retry']?></button>
</div>
<script src="assets/js/hls-controls.js?v=1"></script>
<script src="assets/js/hls-player.js?v=5"></script>
</body>
</html>
