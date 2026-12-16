<?php
require_once __DIR__ . '/youtube.php';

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
        $recording = !empty($video['isUpload']) ? 'program-video' : 'program-replay';
        $label = $i18n[$video['isLive'] ? 'program-live' : $recording];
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

function m3u8_cors($stream_url, $headers = array()) {
    /*
    https://github.com/ramazansancar/Toasty360_Roxy-cors-proxy
    Source: https://github.com/Toasty360/Roxy
    Encoding Instructions
      Encode M3U8 URL:
        btoa('http://example.com/stream.m3u8');
      Encode Headers (if needed):
        btoa(JSON.stringify({ Referrer: 'https://anitaku.bz' }));

    Use the following format to access the proxy:
      /proxy?url=<encoded_m3u8_url>&headers=<encoded_headers>
      url: Base64-encoded M3U8 URL.
      headers: (Optional) Base64-encoded JSON string for custom headers.
    */
      // Old Proxy (m3u8)
    $result = "https://slave.ramazansancar.workers.dev/proxy?url=";
    $result .= urlencode(base64_encode($stream_url));
    if (!empty($headers)) {
        $result .= "&headers=" . base64_encode(json_encode($headers));
    } else {
        $result .= "&headers=" . base64_encode("{}");
    }

    return base64_encode($result);
}
