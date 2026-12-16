<?php
// Run only against the disposable Redis instance in the container test.
if (getenv('MULTITV_TEST_REDIS') !== '1' || getenv('MULTITV_REDIS_PREFIX') !== 'multitv-test') {
    exit(1);
}
require getcwd() . '/get.php';

function verifyRedis($condition, $message) {
    if (!$condition) {
        echo "FAILED: " . $message . "\n";
        exit(1);
    }
}

$client = videoRedis();
verifyRedis($client && $client->getDbNum() === 3, 'connect, authenticate and select DB');
verifyRedis($client->getOption(Redis::OPT_PREFIX) === 'multitv-test:youtube:', 'namespace');
$channel = ['channelId' => 'UC0000000000000000000001', 'channelName' => 'Caller'];
$id = videoCacheId(Security::videoSource($channel));
$calls = 0;
$reply = '{"videoId":"mock0000001"}';
$fetch = function ($url) use (&$calls, &$reply) {
    $calls++;
    return $reply;
};
$cold = getVideoId($channel, false, $fetch);
verifyRedis(!$cold['cache'] && $cold['data']['name'] === 'Caller', 'cold lookup');
verifyRedis(getVideoId($channel, false, $fetch)['cache'] && $calls === 1, 'warm lookup');
verifyRedis($client->ttl($id) > 3590 && $client->ttl($id) <= 3600, 'positive TTL');
verifyRedis(!file_exists(videoCachePath(Security::videoSource($channel))), 'no duplicate file');
$other = ['username' => 'offline'];
$reply = '<html></html>';
getVideoId($other, false, $fetch);
$hits = cachedVideos(['Test' => $channel, 'Missing' => $other, 'HLS' => ['m3u8' => 'example']]);
verifyRedis(count($hits) === 2 && $hits['Test']['data']['name'] === null, 'grid batch and private labels');
verifyRedis($hits['Missing']['status'] === 'error', 'negative hit');
$otherId = videoCacheId(Security::videoSource($other));
verifyRedis($client->ttl($otherId) > 50 && $client->ttl($otherId) <= 60, 'negative TTL');
$reply = false;
getVideoId($other, true, $fetch);
verifyRedis($client->ttl($otherId) > 5 && $client->ttl($otherId) <= 15, 'failure TTL');
$client->set($id, '{', 20);
verifyRedis(cachedVideo($channel) === null, 'invalid JSON');
$reply = '{"videoId":"mock0000002"}';
getVideoId($channel, false, $fetch);
verifyRedis(cachedVideo($channel)['data']['videoId'] === 'mock0000002', 'replace damaged entry');
$client->set($otherId, 'pending', 10);
verifyRedis(cachedVideo($other) === null, 'nonblocking grid');
echo "OK: isolated Redis, auth, DB, prefix, MGET, TTL, force refresh, damaged cache\n";
