<?php
// Server configuration only. Never accept a Redis host or credentials from a URL.
function videoRedisFailure() {
    error_log('Multi TV: Redis unavailable, using the file cache.');
    return false;
}

function videoRedis() {
    static $client = null;
    if ($client !== null) {
        return $client;
    }
    $host = trim((string) getenv('MULTITV_REDIS_HOST'));
    if ($host === '') {
        return $client = false;
    }
    $port = getenv('MULTITV_REDIS_PORT') ?: '6379';
    $db = getenv('MULTITV_REDIS_DB') ?: '0';
    $prefix = getenv('MULTITV_REDIS_PREFIX') ?: 'multitv';
    $username = (string) getenv('MULTITV_REDIS_USERNAME');
    $password = (string) getenv('MULTITV_REDIS_PASSWORD');
    if (!class_exists('Redis') || !preg_match('~\A(?:tls://)?[a-z0-9.\[\]:_-]+\z~i', $host)
        || !preg_match('/\A[0-9]{1,5}\z/', $port) || (int) $port < 1 || (int) $port > 65535
        || !preg_match('/\A[0-9]{1,5}\z/', $db)
        || !preg_match('/\A[a-z0-9._-][a-z0-9:._-]{0,99}\z/i', $prefix)) {
        return $client = videoRedisFailure();
    }

    try {
        $redis = new Redis();
        $auth = $username !== '' ? [$username, $password] : $password;
        if (!@$redis->connect($host, (int) $port, 0.4, null, 0, 0.4)
            || ($auth !== '' && !@$redis->auth($auth))
            || ((int) $db !== 0 && !@$redis->select((int) $db))
            || !$redis->setOption(Redis::OPT_PREFIX, rtrim($prefix, ':') . ':youtube:')) {
            return $client = videoRedisFailure();
        }
        return $client = $redis;
    } catch (RedisException $e) {
        return $client = videoRedisFailure();
    }
}

function lookupRedisVideo($redis, $source, $clearCache, $fetch) {
    $key = videoCacheId($source);
    try {
        if (!$clearCache) {
            $value = $redis->get($key);
            // A short reservation coalesces cold requests across containers.
            // SET replaces it with the result and its own TTL. A crashed worker
            // leaves no permanent lock. Grid reads simply ignore reservations.
            if ($value === false && !$redis->set($key, 'pending', ['nx', 'ex' => 10])) {
                $value = $redis->get($key);
            }
            $deadline = microtime(true) + 8;
            while ($value === 'pending' && microtime(true) < $deadline) {
                usleep(100000);
                $value = $redis->get($key);
            }
            if ($hit = decodeVideoCache($value)) {
                return $hit;
            }
        }
        $result = fetchVideoResult($source, $fetch);
        $json = json_encode($result);
        if ($json !== false && $redis->set($key, $json, videoCacheTtl($result))) {
            return $result;
        }
    } catch (RedisException $e) {
        // Reuse a completed lookup if only the write failed.
    }
    videoRedisFailure();
    return isset($result) ? $result : null;
}
