<?php
// Some origins cannot read NTV's playlists directly. Only those playlists
// have a server fallback. The browser downloads media from the CDN.
function ntvPlaylistUrl($query) {
    if ($query['ntv'] === 'master') {
        return NTV_PLAYLIST;
    }
    if (!is_string($query['ntv']) || !preg_match('/\A[0-9]{3,4}p\z/', $query['ntv'])) {
        return '';
    }
    $params = [];
    foreach (['sid', 'app', 'ce'] as $key) {
        if (!isset($query[$key]) || !is_string($query[$key])
            || !preg_match('/\A[A-Za-z0-9._-]{1,128}\z/', $query[$key])) {
            return '';
        }
        $params[$key] = $query[$key];
    }
    return 'https://dogus.daioncdn.net/ntv/ntv_' . $query['ntv'] . '.m3u8?' . http_build_query($params, '', '&');
}

function ntvPlaylistBody($body) {
    if (strncmp($body, '#EXTM3U', 7) !== 0) {
        return '';
    }
    return preg_replace('~^ntv_([0-9]{3,4}p)\.m3u8\?&?~m', 'm3u8.php?ntv=$1&', $body);
}

function serveNtvPlaylist($query) {
    $url = ntvPlaylistUrl($query);
    header('Cache-Control: private, no-store');
    if ($url === '') {
        http_response_code(400);
        return;
    }
    if (!function_exists('curl_init')) {
        http_response_code(502);
        return;
    }

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 6,
        CURLOPT_USERAGENT => Security::browserUserAgent($_SERVER),
        CURLOPT_ENCODING => '',
    ]);
    $body = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $playlist = $status === 200 && is_string($body) ? ntvPlaylistBody($body) : '';
    if ($playlist === '') {
        http_response_code(502);
        return;
    }
    header('Content-Type: application/vnd.apple.mpegurl');
    echo $playlist;
}
