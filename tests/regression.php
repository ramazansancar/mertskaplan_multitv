<?php
// Run with php -n tests/regression.php. All cache entries live in a temporary copy.
if (PHP_SAPI !== 'cli') {
    exit;
}

function check($condition, $message) {
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function renderPage($page, $params) {
    global $work;
    $_GET = $params;
    ob_start();
    require $work . '/' . $page . '.php';
    return ob_get_clean();
}

$work = sys_get_temp_dir() . '/multitv-' . bin2hex(random_bytes(8));
check(mkdir($work, 0700), 'Create test directory');
register_shutdown_function(function () use ($work) {
    foreach (glob($work . '/cache/*.json') as $file) {
        unlink($file);
    }
    foreach (glob($work . '/*.php') as $file) {
        unlink($file);
    }
    if (is_dir($work . '/cache')) {
        rmdir($work . '/cache');
    }
    rmdir($work);
});

$root = dirname(__DIR__);
foreach (['get', 'detail', 'embed', 'player', 'm3u8', 'index'] as $script) {
    copy($root . '/' . $script . '.php', $work . '/' . $script . '.php');
}
// Both the temporary entry points and the project's language loader use the same class.
file_put_contents($work . '/security.php', '<?php require_once ' . var_export($root . '/security.php', true) . ';');
require $work . '/get.php';

$calls = 0;
$response = '{"videoId":"mock0000001","channelName":"Demo","channelId":"UC0000000000000000000001","canonicalBaseUrl":"/@first","canonicalBaseUrl":"/@demo"}';
$fetch = function ($url) use (&$calls, &$response) {
    $calls++;
    return $response;
};
$id = ['channelId' => 'UC0000000000000000000001'];
$result = getVideoId($id, false, $fetch);
check(!$result['cache'] && $result['data']['username'] === 'demo', 'YouTube metadata');
for ($i = 0; $i < 9; $i++) {
    check(getVideoId($id, false, $fetch)['cache'], 'Warm lookup');
}
check($calls === 1, 'One successful lookup per ten requests');
check(cachedVideo(['username' => $id['channelId']]) === null, 'Separate handle and ID keys');
check(getVideoId([], false, $fetch)['status'] === 'error' && $calls === 1, 'Missing ID');

$path = videoCachePath(Security::videoSource($id));
$result['lastUpdate'] = time() - 3600;
file_put_contents($path, json_encode($result));
check(!getVideoId($id, false, $fetch)['cache'], 'Refresh expired success');
file_put_contents($path, '{');
check(!getVideoId($id, false, $fetch)['cache'], 'Recover damaged cache');
check(!getVideoId($id, true, $fetch)['cache'] && $calls === 4, 'Force refresh');

foreach (['offline' => 60, 'unavailable' => 15] as $case => $ttl) {
    $response = $case === 'offline' ? '<html>No broadcast</html>' : false;
    $channel = ['username' => $case];
    $calls = 0;
    for ($i = 0; $i < 10; $i++) {
        $entry = getVideoId($channel, false, $fetch);
        check($entry['status'] === 'error' && $entry['cache'] === ($i !== 0), $case);
    }
    check($calls === 1, 'One negative lookup per ten requests');
    $entry['lastUpdate'] = time() - $ttl;
    file_put_contents(videoCachePath(Security::videoSource($channel)), json_encode($entry));
    check(!getVideoId($channel, false, $fetch)['cache'] && $calls === 2, 'Retry after ' . $ttl);
}

$detail = json_decode(renderPage('detail', $id), true);
check($detail['data']['videoId'] === 'mock0000001' && !isset($detail['cache']), 'Public detail JSON');
check(renderPage('embed', []) === 'channelId or username is not defined', 'Missing embed ID');
$embed = renderPage('embed', $id + ['channelName' => 'A & "B"', 'autoplay' => '0']);
check(strpos($embed, 'mock0000001?autoplay=0&amp;mute=1') !== false, 'Shared embed lookup');
check(strpos($embed, 'title="A &amp; &quot;B&quot;"') !== false, 'Channel name escaping');

check(renderPage('m3u8', ['streamUrl' => 'invalid']) === 'Invalid stream URL', 'Invalid HLS URL');
$stream = 'https://example.org/live.m3u8?sig=a%2Bb&n=2';
foreach ([$stream, base64_encode($stream)] as $source) {
    $player = renderPage('m3u8', ['streamUrl' => $source, 'autoplay' => '0']);
    check(strpos($player, 'data-src="' . Security::html($stream) . '"') !== false, 'Preserve stream URL');
    check(strpos($player, 'preload="none"') !== false, 'Disabled autoplay');
}

$_SERVER['HTTP_ACCEPT_LANGUAGE'] = 'es-ES,es;q=0.9';
$_GET = [];
require $root . '/i18n.php';
check($lang === 'es', 'Browser language');
$_GET = ['lang' => ['fr']];
require $root . '/i18n.php';
check($lang === 'es', 'Ignore invalid parameter type');
$_GET = ['lang' => 'unknown'];
require $root . '/i18n.php';
check($lang === 'tr', 'Language fallback');

// Resolve language files in the original project, keeping only cache I/O isolated.
file_put_contents($work . '/i18n.php', '<?php require ' . var_export($root . '/i18n.php', true) . ';');
$page = renderPage('index', [
    'lang' => 'fr', 'channel' => '4',
    'cn' => ['Demo', 'Cold', 'Handle', 'HLS', 'Hidden'],
    'ci' => [$id['channelId'], 'UC0000000000000000000002'], 'cu' => [2 => 'handle'], 'su' => [3 => $stream, 4 => $stream],
]);
check(strpos($page, 'lang="fr"') !== false && strpos($page, 'Paramètres') !== false, 'Explicit language');
check(substr_count($page, '<iframe ') === 4, 'Legacy channel count');
check(substr_count($page, 'src="embed?') === 2, 'Only cold YouTube lookups use embed');
check(strpos($page, 'youtube-nocookie.com/embed/mock0000001') !== false, 'Direct warm playback');
check(strpos($page, 'm3u8?streamUrl=' . urlencode($stream)) !== false, 'HLS channel');
check(strpos($page, 'jquery') === false, 'Lightweight settings');
$manifest = json_decode(file_get_contents($root . '/manifest.webmanifest'), true);
check(!empty($manifest['shortcuts']), 'PWA shortcuts');
foreach ($manifest['shortcuts'] as $shortcut) {
    $query = parse_url($shortcut['url'], PHP_URL_QUERY);
    check(!$query || strpos($query, 'channelSize=') === 0, 'Shortcut parameter');
}
echo "OK: security, cache, detail, embed, HLS, languages, grid, PWA\n";
