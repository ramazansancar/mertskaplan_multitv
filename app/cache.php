<?php
require_once __DIR__ . '/redis.php';

function videoCacheId($source) {
    // Keep existing ID cache files. Handles have their own namespace.
    $key = $source[0] === '@' ? '@' . $source[1] : $source[1];
    $program = programChannel($source);
    if ($program) {
        // Separate tabs and channels from each other and from old /live results.
        $key = $program['tab'] . ':' . $program['channelId'];
    }
    return md5(json_encode($key));
}

function videoCachePath($source) {
    return videoFilePath(videoCacheId($source));
}

function videoFilePath($id) {
    return dirname(__DIR__) . '/cache/' . $id . '.json';
}

function readVideoCache($file) {
    rewind($file);
    return decodeVideoCache(stream_get_contents($file));
}

function videoCacheTtl($entry) {
    if ($entry['status'] === 'success') {
        return isset($entry['data']['isLive']) && empty($entry['data']['isUpload']) ? 120 : 3600;
    }
    return $entry['message'] === 'videoId not found' ? 60 : 15;
}

function decodeVideoCache($json) {
    if (!is_string($json)) {
        return null;
    }
    $entry = json_decode($json, true);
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
    } elseif ($entry['status'] !== 'error') {
        return null;
    }
    $age = time() - $entry['lastUpdate'];
    if ($age < 0 || $age >= videoCacheTtl($entry)) {
        return null;
    }
    $entry['cache'] = true;
    return $entry;
}

function cachedVideo($channel) {
    $entries = cachedVideos([$channel]);
    return isset($entries[0]) ? $entries[0] : null;
}

// Never refresh a channel during grid rendering. A Redis grid needs only one MGET.
function cachedVideos($channels) {
    $ids = [];
    foreach ($channels as $name => $channel) {
        if (!empty($channel['m3u8'])) {
            continue;
        }
        $source = Security::videoSource($channel);
        if ($source[1] !== '') {
            $ids[$name] = videoCacheId($source);
        }
    }
    if (!$ids) {
        return [];
    }
    $redis = videoRedis();
    if ($redis) {
        try {
            $values = $redis->mGet(array_values($ids));
            if (is_array($values) && count($values) === count($ids)) {
                return array_combine(array_keys($ids), array_map('decodeVideoCache', $values));
            }
        } catch (RedisException $e) {
            // A temporary Redis outage must not prevent rendering the page.
        }
        videoRedisFailure();
    }
    $hits = [];
    foreach ($ids as $name => $id) {
        $hits[$name] = cachedVideoAtPath(videoFilePath($id));
    }
    return $hits;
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

// Accept only the source pair returned by Security::videoSource().
function lookupVideoSource($source, $clearCache = false, $fetch = 'fetchYouTubePage') {
    if ($source[1] === '') {
        return videoResult(false, 'channelId or username is not defined');
    }
    $redis = videoRedis();
    if ($redis) {
        $result = lookupRedisVideo($redis, $source, $clearCache, $fetch);
        if ($result !== null) {
            return $result;
        }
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

    $result = fetchVideoResult($source, $fetch);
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
