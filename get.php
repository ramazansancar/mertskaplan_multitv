<?php
/*
    Name: Multi TV - Get Stream Video ID
    Version: 1.0.0
    Author: Ramazan Sancar, ramazan@ramazansancar.com.tr
    Licence: MIT Licence - https://github.com/ramazansancar/mertskaplan_multitv/blob/main/LICENSE
    Source: https://github.com/ramazansancar/mertskaplan_multitv
*/

require_once __DIR__ . '/security.php';

function videoCachePath($source) {
    // Keep existing ID cache files. Handles have their own namespace.
    $key = $source[0] === '@' ? '@' . $source[1] : $source[1];
    return __DIR__ . '/cache/' . md5(json_encode($key)) . '.json';
}

function readVideoCache($file) {
    rewind($file);
    $entry = json_decode(stream_get_contents($file), true);
    if (!isset($entry['lastUpdate'], $entry['status'], $entry['message'], $entry['data'])
        || !is_int($entry['lastUpdate']) || !is_array($entry['data'])
        || !array_key_exists('videoId', $entry['data'])
        || !array_key_exists('name', $entry['data'])
        || (isset($entry['data']['name']) && !is_string($entry['data']['name']))) {
        return null;
    }
    if ($entry['status'] === 'success') {
        if (Security::videoId($entry['data']['videoId']) === null) {
            return null;
        }
        $ttl = 3600;
    } elseif ($entry['status'] === 'error') {
        $ttl = $entry['message'] === 'videoId not found' ? 60 : 15;
    } else {
        return null;
    }
    $age = time() - $entry['lastUpdate'];
    if ($age < 0 || $age >= $ttl) {
        return null;
    }
    $entry['cache'] = true;
    return $entry;
}

// Rendering the grid must never wait for a refresh or a network request.
function cachedVideo($channel) {
    $source = Security::videoSource($channel);
    return $source[1] === '' ? null : cachedVideoAtPath(videoCachePath($source));
}

function cachedVideoAtPath($path) {
    $file = @fopen($path, 'rb');
    if (!$file) {
        return null;
    }
    $entry = flock($file, LOCK_SH | LOCK_NB) ? readVideoCache($file) : null;
    fclose($file);
    return $entry;
}

function fetchYouTubePage($url) {
    if (!function_exists('curl_init')) {
        return false;
    }
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 3,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_ENCODING => '',
        CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
    ]);
    $html = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return $status === 200 ? $html : false;
}

function videoResult($html, $error = 'source unavailable') {
    $data = ['name' => null, 'channelId' => null, 'username' => null, 'videoId' => null];
    if (is_string($html) && $html !== '') {
        $error = 'videoId not found';
        foreach (['videoId' => 'videoId', 'name' => 'channelName', 'channelId' => 'channelId'] as $key => $field) {
            if (preg_match('/"' . $field . '":"([^"]+)"/', $html, $match)) {
                $data[$key] = $match[1];
            }
        }
        $data['videoId'] = Security::videoId($data['videoId']);
        // Prefer the second canonical URL as before, without collecting every link.
        $pattern = '/"canonicalBaseUrl":"([^"]+)"/';
        if (preg_match($pattern, $html, $first, PREG_OFFSET_CAPTURE)) {
            $offset = $first[0][1] + strlen($first[0][0]);
            $name = preg_match($pattern, $html, $next, 0, $offset) ? $next[1] : $first[1][0];
            $data['username'] = preg_replace('~^/@~', '', $name);
        }
    }
    return [
        'status' => $data['videoId'] ? 'success' : 'error',
        'message' => $data['videoId'] ? 'videoId found' : $error,
        'data' => $data,
        'cache' => false,
        'lastUpdate' => time(),
    ];
}

function getVideoId($channelInfo, $clearCache = false, $fetch = 'fetchYouTubePage') {
    $result = lookupVideoSource(Security::videoSource($channelInfo), $clearCache, $fetch);
    return withChannelNameFallback($result, $channelInfo);
}

// Apply the caller's label after the shared cache has been read or written.
function withChannelNameFallback($result, $channelInfo) {
    if (($result['data']['name'] === null || $result['data']['name'] === '') && isset($channelInfo['channelName'])) {
        $name = Security::channelName($channelInfo['channelName']);
        if ($name !== '') {
            $result['data']['name'] = $name;
        }
    }
    return $result;
}

// Accept only the source pair returned by Security::videoSource().
function lookupVideoSource($source, $clearCache = false, $fetch = 'fetchYouTubePage') {
    if ($source[1] === '') {
        return videoResult(false, 'channelId or username is not defined');
    }
    $path = videoCachePath($source);
    if (!$clearCache && ($hit = cachedVideoAtPath($path))) {
        return $hit;
    }

    if (!is_dir(dirname($path))) {
        @mkdir(dirname($path), 0755, true);
    }
    $file = @fopen($path, 'c+b');
    $locked = $file && flock($file, LOCK_EX);
    // A concurrent request may already have refreshed this channel while we waited.
    if ($locked && !$clearCache && ($hit = readVideoCache($file))) {
        fclose($file);
        return $hit;
    }

    $url = 'https://www.youtube.com/' . $source[0] . rawurlencode($source[1]) . '/live';
    $result = videoResult($fetch($url));
    if ($locked) {
        $json = json_encode($result);
        if ($json !== false && ftruncate($file, 0)) {
            rewind($file);
            fwrite($file, $json);
            fflush($file);
        }
    }
    if ($file) {
        fclose($file);
    }
    return $result;
}
