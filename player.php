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

function channelBadge($name, $cached, $video = [], $i18n = null) {
    $color = $cached ? 'green' : 'red';
    $title = $cached ? 'Yayın bilgisi önbellekten alındı' : 'Canlı yayın';
    if (isset($video['isLive'])) {
        if ($i18n === null) {
            require __DIR__ . '/i18n.php';
        }
        $label = $i18n[$video['isLive'] ? 'program-live' : 'program-replay'];
        $name .= ' · ' . $label;
        if (!$cached) {
            $title = $label;
        }
    }
    ?>
    <div class="channel-name" title="<?=Security::html($title)?>">
        <?=Security::html($name)?>
        <div class="cache-box" aria-hidden="true">
            <span class="cache-bullet <?=$color?>"></span>
            <span class="bullet <?=$color?>"></span>
        </div>
    </div>
    <?php
}
