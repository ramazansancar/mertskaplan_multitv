<?php
require_once __DIR__ . '/get.php';

function html($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function playerOption($name) {
    return !isset($_GET[$name]) || $_GET[$name] === '1' || $_GET[$name] === 'on' ? 1 : 0;
}

function youtubePlayerUrl($details, $channel, $autoplay, $mute) {
    $base = 'https://www.youtube-nocookie.com/';
    $options = 'autoplay=' . $autoplay . '&mute=' . $mute;
    if ($details['status'] === 'success') {
        return $base . 'embed/' . rawurlencode($details['data']['videoId']) . '?' . $options;
    }
    $source = videoSource($channel);
    if ($source[0] === '@') {
        return $base . '@' . rawurlencode($source[1]) . '/live';
    }
    return $base . 'embed/live_stream?channel=' . rawurlencode($source[1]) . '&' . $options;
}

function channelBadge($name, $cached) {
    $color = $cached ? 'green' : 'red';
    $title = $cached ? 'Yayın bilgisi önbellekten alındı' : 'Canlı yayın';
    ?>
    <div class="channel-name" title="<?=$title?>">
        <?=html($name)?>
        <div class="cache-box" aria-hidden="true">
            <span class="cache-bullet <?=$color?>"></span>
            <span class="bullet <?=$color?>"></span>
        </div>
    </div>
    <?php
}
