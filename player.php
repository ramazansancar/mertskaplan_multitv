<?php
require_once __DIR__ . '/get.php';

const NTV_PLAYLIST = 'https://dogus.daioncdn.net/ntv/ntv.m3u8?app=ntv_web';

function youtubePlayerUrl($details, $source, $autoplay, $mute) {
    $base = 'https://www.youtube-nocookie.com/';
    $options = 'autoplay=' . $autoplay . '&mute=' . $mute;
    if ($details['status'] === 'success') {
        return $base . 'embed/' . rawurlencode($details['data']['videoId']) . '?' . $options;
    }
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
        <?=Security::html($name)?>
        <div class="cache-box" aria-hidden="true">
            <span class="cache-bullet <?=$color?>"></span>
            <span class="bullet <?=$color?>"></span>
        </div>
    </div>
    <?php
}
