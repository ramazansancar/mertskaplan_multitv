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
    $original = $_SERVER['SCRIPT_FILENAME'];
    $_SERVER['SCRIPT_FILENAME'] = $work . '/' . $page . '.php';
    ob_start();
    require $_SERVER['SCRIPT_FILENAME'];
    $_SERVER['SCRIPT_FILENAME'] = $original;
    return ob_get_clean();
}

$work = sys_get_temp_dir() . '/multitv-' . bin2hex(random_bytes(8));
check(mkdir($work, 0700), 'Create test directory');
// Never use a developer's Redis in the offline suite.
putenv('MULTITV_REDIS_HOST=');
$root = dirname(__DIR__);
$folders = ['', '/app', '/app/channels', '/app/views', '/i18n'];
register_shutdown_function(function () use ($work, $folders) {
    foreach (glob($work . '/cache/*.json') as $file) {
        unlink($file);
    }
    if (is_dir($work . '/cache')) {
        rmdir($work . '/cache');
    }
    foreach (array_reverse($folders) as $dir) {
        foreach (glob($work . $dir . '/*.php') as $file) {
            unlink($file);
        }
        if (is_dir($work . $dir)) {
            rmdir($work . $dir);
        }
    }
});
foreach ($folders as $dir) {
    if ($dir !== '') {
        mkdir($work . $dir, 0700);
    }
    foreach (glob($root . $dir . '/*.php') as $file) {
        copy($file, $work . $dir . '/' . basename($file));
    }
}
ob_start();
require $work . '/get.php';
check(ob_get_clean() === '', 'Including get.php loads the API without sending JSON');

$calls = 0;
$response = '{"videoId":"mock0000001","channelName":"Demo","channelId":"UC0000000000000000000001","canonicalBaseUrl":"/@first","canonicalBaseUrl":"/@demo"}';
$fetch = function ($url) use (&$calls, &$response) {
    $calls++;
    return $response;
};
$id = ['channelId' => 'UC0000000000000000000001'];

$agent = 'Mozilla/5.0 (X11; Linux x86_64) Gecko/20100101 Firefox/145.0';
check(Security::browserUserAgent(['HTTP_USER_AGENT' => $agent]) === $agent, 'Keep browser user agent');
check(Security::browserUserAgent([]) === Security::DEFAULT_USER_AGENT, 'Missing user agent');
foreach (['', [], str_repeat('a', 513), "agent\r\nOther: header", "agent\0"] as $badAgent) {
    check(Security::browserUserAgent(['HTTP_USER_AGENT' => $badAgent]) === Security::DEFAULT_USER_AGENT, 'Invalid user agent');
}

// Invalid input must stop before any cache or transport work.
foreach ([
    ['channelId' => 'short'],
    ['channelId' => str_repeat('A', 24)],
    ['channelId' => $id['channelId'] . '0'],
    ['channelId' => [$id['channelId']]],
    ['username' => ['demo']],
    ['username' => 'two words'],
    ['username' => '@@demo'],
    ['username' => str_repeat('a', 31)],
    ['username' => "bad\nname"],
    ['username' => "\xFF"],
] as $invalid) {
    check(getVideoId($invalid, false, $fetch)['status'] === 'error', 'Reject invalid YouTube field');
}
check($calls === 0 && !is_dir($work . '/cache'), 'No lookup or cache on rejected request');
foreach ([[], ['username' => ['demo']], ['channelId' => 'bad']] as $invalid) {
    $badGet = json_decode(renderPage('get', $invalid), true);
    check(http_response_code() === 400 && $badGet['status'] === 'error' && !$badGet['cache']
        && $badGet['data']['videoId'] === null && !is_dir($work . '/cache'), 'Reject invalid get requests before lookup');
    http_response_code(200);
}
$badDetail = json_decode(renderPage('detail', ['channelId' => 'short']), true);
check(http_response_code() === 400 && $badDetail['data']['videoId'] === null, 'Invalid detail response');
http_response_code(200);
check(renderPage('embed', ['username' => []]) === 'channelId or username is not defined'
    && http_response_code() === 400, 'Invalid embed response');
http_response_code(200);

check(Security::videoSource(['channelId' => ' ', 'username' => '@Kanal_Çığ']) === ['@', 'Kanal_Çığ'], 'Unicode handle fallback');
check(Security::videoSource($id + ['username' => 'demo']) === ['channel/', $id['channelId']], 'ID precedence');
check(Security::handle(str_repeat('ü', 30)) !== '', 'Handle limit counts Unicode characters');
check(Security::channelName("TR\tTV") === '' && Security::channelName(str_repeat('x', 257)) === '', 'Name bounds');
check(Security::videoId('short') === null, 'Malformed video ID');
check(Security::streamUrl(['not a string']) === '', 'Reject array stream');
check(Security::streamUrl(base64_encode('invalid')) === '', 'Check decoded stream');
check(Security::streamUrl('ftp://example.org/file') === '', 'Reject non-HTTP stream');
check(Security::streamUrl('https://example.org/' . str_repeat('a', 8192)) === '', 'Stream size limit');
check(Security::playerOption(['mute' => ['on']], 'mute') === 0, 'Invalid player option');
check(Security::channelType(['type' => 'politikacılar']) === 'politikaci', 'Preserve aliases');
check(Security::channelType(['type' => []]) === 'haber', 'Invalid category fallback');
foreach ([[], '0', '-1', '1.5', '501'] as $size) {
    check(Security::channelSize(['channelSize' => $size]) === 9, 'Invalid grid size fallback');
}
check(Security::channelSize(['channel' => '4', 'channelSize' => '500']) === 500, 'Grid size precedence');
$label = 'İzmir <TV> & "Müzik"';
$signed = 'https://example.org/stream.m3u8?auth=a%2Bb+c%3D&time=11';
$params = [
    'cn' => [['invalid'], 'Excluded', $label, 'Live', 'Extra'],
    'ci' => ['', 'bad', $id['channelId']],
    'cu' => [2 => '@Örnek.TV', 4 => 'last'],
    'su' => [3 => base64_encode($signed)],
];
$original = $params;
$rows = Security::customChannels($params, 2);
check(array_keys($rows) === [$label, 'Live'] && $rows[$label]['username'] === 'Örnek.TV', 'Keep row indices and stop at grid size');
check(Security::streamUrl($rows['Live']['m3u8']) === $signed, 'Preserve signed stream parameters');
check($original === $params, 'Validation leaves request values unchanged');
$encoded = Security::jsonForHtml($rows);
check(strpos($encoded, '<') === false && json_decode($encoded, true) === $rows, 'HTML-safe settings round trip');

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

// A per-request display name must never become another visitor's cache entry.
$unnamed = ['channelId' => 'UC0000000000000000000003'];
$alias = ['channelName' => 'İzmir & Haber'];
$named = getVideoId($id + $alias, false, $fetch);
check($named['data']['name'] === 'Demo', 'Prefer the source name');
$response = '{"videoId":"mock0000002"}';
$first = getVideoId($unnamed + $alias, false, $fetch);
check(!$first['cache'] && $first['data']['name'] === $alias['channelName'], 'Cold channel name fallback');
$second = getVideoId($unnamed + ['channelName' => 'Other'], false, $fetch);
check($second['cache'] && $second['data']['name'] === 'Other', 'Warm channel name fallback');
check(cachedVideo($unnamed)['data']['name'] === null, 'Do not cache caller labels');
check(getVideoId($unnamed + ['channelName' => []])['data']['name'] === null, 'Validate fallback name');
$namedGet = json_decode(renderPage('get', $unnamed + $alias), true);
check($namedGet['data']['name'] === $alias['channelName'] && $namedGet['cache'], 'Get name fallback');
$namedDetail = json_decode(renderPage('detail', $unnamed + $alias), true);
check($namedDetail['data']['name'] === $alias['channelName'], 'Detail name fallback');
$namedEmbed = renderPage('embed', $unnamed + ['channelName' => 'İzmir <TV>']);
check(strpos($namedEmbed, 'var detail = ') !== false && strpos($namedEmbed, 'İzmir <TV>') === false, 'Escaped embed details');
$response = false;
$missing = getVideoId($unnamed + $alias, true, $fetch);
check($missing['status'] === 'error' && $missing['data']['name'] === $alias['channelName'], 'Name on lookup error');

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

$get = json_decode(renderPage('get', $id), true);
check($get['status'] === 'success' && $get['data']['videoId'] === 'mock0000001'
    && $get['cache'] === true && is_int($get['lastUpdate']), 'Get JSON includes cache and timestamp');
$getByHandle = json_decode(renderPage('get', ['username' => '@offline']), true);
check($getByHandle['cache'] && $getByHandle['status'] === 'error' && $getByHandle['data']['videoId'] === null,
    'Get accepts a handle and returns cached lookup failures as JSON');
$detail = json_decode(renderPage('detail', $id), true);
check($detail['data']['videoId'] === 'mock0000001' && !isset($detail['cache']) && !isset($detail['lastUpdate']), 'Public detail JSON');
check(renderPage('embed', []) === 'channelId or username is not defined', 'Missing embed ID');
$embed = renderPage('embed', $id + ['channelName' => 'A & "B"', 'autoplay' => '0']);
check(strpos($embed, 'mock0000001?autoplay=0&amp;mute=1') !== false, 'Shared embed lookup');
check(strpos($embed, 'title="A &amp; &quot;B&quot;"') !== false, 'Channel name escaping');

// A channel can schedule several programs before its latest recording.
function programRow($videoId, $text, $live = false) {
    $badge = ['text' => $text, 'badgeStyle' => $live ? 'THUMBNAIL_OVERLAY_BADGE_STYLE_LIVE' : 'THUMBNAIL_OVERLAY_BADGE_STYLE_DEFAULT'];
    $overlay = ['thumbnailBottomOverlayViewModel' => ['badges' => [['thumbnailBadgeViewModel' => $badge]]]];
    $video = ['contentId' => $videoId, 'contentImage' => ['thumbnailViewModel' => ['overlays' => [$overlay]]]];
    return ['richItemRenderer' => ['content' => ['lockupViewModel' => $video]]];
}
function programPage($items, $channelId = null, $path = null) {
    $tab = ['selected' => true, 'content' => ['richGridRenderer' => ['contents' => $items]]];
    if ($path !== null) {
        $tab['endpoint']['commandMetadata']['webCommandMetadata']['url'] = $path;
    }
    $data = ['contents' => ['twoColumnBrowseResultsRenderer' => ['tabs' => [['tabRenderer' => $tab]]]]];
    if ($channelId !== null) {
        $data['metadata']['channelMetadataRenderer']['externalId'] = $channelId;
    }
    return '<script>var ytInitialData = ' . json_encode($data) . ';</script>';
}
$programChannel = ['channelId' => 'UC5avms4sytWlJ5HEpMLNXWg'];
$programInfo = programChannel(Security::videoSource($programChannel));
$programUrls = [];
$programFetch = function ($url) use (&$programUrls, &$programHtml) {
    $programUrls[] = $url;
    return $programHtml;
};
$upcoming = [programRow('planned0001', 'Yakında'), programRow('planned0002', 'Upcoming')];
check(programListResult(programPage($upcoming), $programInfo)['data']['videoId'] === null, 'Skip scheduled events');
check(programListResult('{"videoId":"unrelated01"}', $programInfo)['status'] === 'error', 'Ignore unrelated videos');
$items = array_merge($upcoming, [programRow('bad-id', 'Live', true), programRow('program0001', '1:19:35'), programRow('program0002', '24:36')]);
$programHtml = programPage($items);
$recording = getVideoId($programChannel, false, $programFetch);
check($recording['data']['videoId'] === 'program0001' && !$recording['data']['isLive'], 'Latest completed program');
check(getVideoId(['username' => '@halktelevizyonucom'], false, $programFetch)['cache'], 'Same cache via handle');
check($programUrls === ['https://www.youtube.com/channel/UC5avms4sytWlJ5HEpMLNXWg/streams'], 'Single program list request');
check(strpos(renderPage('embed', $programChannel + ['lang' => 'tr']), 'Halk Televizyonu · Son yayın') !== false, 'Replay label');
$items[] = programRow('program0003', 'CANLI', true);
$programHtml = programPage($items);
$recording['lastUpdate'] = time() - 120;
file_put_contents(videoCachePath(Security::videoSource($programChannel)), json_encode($recording));
$live = getVideoId($programChannel, false, $programFetch);
check($live['data']['videoId'] === 'program0003' && $live['data']['isLive'], 'Live takes priority after refresh');
check(strpos(renderPage('embed', $programChannel + ['lang' => 'en']), 'Halk Televizyonu · Live') !== false, 'Live label');

// Party channels share the program selector but never another channel's cache.
$tip = ['channelId' => 'UCdz16x_67E4vTvYcbl0qgww'];
$tipInfo = programChannel(Security::videoSource($tip));
$programUrls = [];
$programHtml = programPage($items, $tip['channelId'], '/@TIPGenelMerkez/streams');
$partyLive = getVideoId(['username' => '@tipgenelmerkez'], false, $programFetch);
check($partyLive['data']['isLive'] && $partyLive['data']['channelId'] === $tip['channelId']
    && $partyLive['data']['videoId'] === 'program0003' && videoCacheTtl($partyLive) === 120, 'Party live priority');
check(getVideoId($tip, false, $programFetch)['cache'], 'Party ID shares its handle cache');
check(programListResult(programPage($items, $programChannel['channelId']), $tipInfo)['status'] === 'error', 'Reject other channel');
check(programListResult(programPage($items, $tip['channelId'], '/@TIPGenelMerkez/featured'), $tipInfo)['status'] === 'error', 'Reject redirected tab');

$dp = ['channelId' => 'UCu-bqQCx6GJry6glbuanLIA'];
$programHtml = programPage(array_merge($upcoming, [programRow('upload00001', '9:05')]), $dp['channelId'], '/@demokratparti7396/videos');
$upload = getVideoId($dp, false, $programFetch);
check($upload['data']['videoId'] === 'upload00001' && $upload['data']['isUpload'] && !$upload['data']['isLive']
    && videoCacheTtl($upload) === 3600, 'Latest upload after scheduled premieres');
check(strpos(renderPage('embed', $dp + ['lang' => 'tr']), 'Demokrat Parti (DP) · Son video') !== false, 'Party upload label');
check($programUrls === ['https://www.youtube.com/channel/' . $tip['channelId'] . '/streams',
    'https://www.youtube.com/channel/' . $dp['channelId'] . '/videos'], 'One request per party channel');
check(programChannel(['@', 'akparti'])['channelId'] === 'UCjoyxlyBIsI-99qbDGZs_0g'
    && programChannel(['channel/', 'UCiHR69jCQX8uoH-B1tX6lzg']) === null, 'Keep party and personal channels separate');

check(renderPage('m3u8', ['streamUrl' => 'invalid']) === 'Invalid stream URL', 'Invalid HLS URL');
$ntv = renderPage('m3u8', ['streamUrl' => NTV_PLAYLIST]);
check(strpos($ntv, 'data-src="' . NTV_PLAYLIST . '"') !== false
    && strpos($ntv, 'data-playlist-fallback="m3u8.php?ntv=master"') !== false, 'Direct NTV with fixed fallback');
$other = renderPage('m3u8', ['streamUrl' => 'https://example.org/live.m3u8',
    'channelName' => 'NTV', 'playlistFallback' => 'm3u8.php?ntv=master']);
check(strpos($other, 'data-playlist-fallback') === false, 'Custom channels cannot select a playlist proxy');
require_once $work . '/app/ntv.php';
check(ntvPlaylistUrl(['ntv' => 'master']) === NTV_PLAYLIST, 'Fixed NTV source');
$variant = ['ntv' => '720p', 'sid' => 'test123', 'app' => 'ntv-web', 'ce' => '2'];
check(ntvPlaylistUrl($variant) === 'https://dogus.daioncdn.net/ntv/ntv_720p.m3u8?sid=test123&app=ntv-web&ce=2', 'NTV variant');
foreach (['ntv' => '../360p', 'sid' => [], 'app' => 'a&b', 'ce' => ''] as $key => $bad) {
    check(ntvPlaylistUrl([$key => $bad] + $variant) === '', 'Invalid NTV field ' . $key);
}
$master = "#EXTM3U\n#EXT-X-STREAM-INF:BANDWIDTH=1050000\nntv_720p.m3u8?&sid=test123&app=ntv-web&ce=2\n";
check(strpos(ntvPlaylistBody($master), 'm3u8.php?ntv=720p&sid=test123&app=ntv-web&ce=2') !== false, 'Keep NTV session parameters');
$media = "#EXTM3U\n#EXTINF:10.0\nhttps://example.org/ntv/live.ts?sig=a%2Bb\n";
check(ntvPlaylistBody($media) === $media, 'Media stays on the CDN');
check(ntvPlaylistBody('<html>Error</html>') === '', 'Reject invalid playlists');
$stream = 'https://example.org/live.m3u8?sig=a%2Bb&n=2';
foreach ([$stream, base64_encode($stream), base64_encode(rawurlencode($stream))] as $source) {
    $player = renderPage('m3u8', ['streamUrl' => $source, 'autoplay' => '0', 'channelName' => 'A & "B"']);
    check(strpos($player, 'data-src="' . Security::html($stream) . '"') !== false, 'Preserve stream URL');
    check(strpos($player, 'title="A &amp; &quot;B&quot;"') !== false, 'HLS channel name escaping');
    foreach (['quality', 'audio-track', 'subtitle-track', 'play-toggle', 'mute-toggle', 'seek',
        'volume', 'go-live', 'pip-toggle', 'fullscreen-toggle'] as $control) {
        check(strpos($player, 'id="' . $control . '"') !== false, 'Missing stream selector ' . $control);
    }
    check(strpos($player, 'preload="none"') !== false, 'Disabled autoplay');
}
foreach (['tr', 'en', 'es', 'fr'] as $locale) {
    $player = renderPage('m3u8', ['streamUrl' => $stream, 'lang' => $locale]);
    check(strpos($player, 'lang="' . $locale . '"') !== false, 'HLS language ' . $locale);
    check(!preg_match('/(?:aria-label|data-on|data-off)=""/', $player), 'HLS button labels ' . $locale);
}

$_SERVER['HTTP_ACCEPT_LANGUAGE'] = 'es-ES,es;q=0.9';
$_GET = [];
require $work . '/app/i18n.php';
check($lang === 'es', 'Browser language');
$_GET = ['lang' => ['fr']];
require $work . '/app/i18n.php';
check($lang === 'es', 'Ignore invalid parameter type');
$_GET = ['lang' => 'unknown'];
require $work . '/app/i18n.php';
check($lang === 'tr', 'Language fallback');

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
check(strpos($page, 'class="channel-columns"') !== false && strpos($page, 'Identifiant') !== false, 'Channel editor headings');
check(preg_match('~id="channel-catalog">([^<]+)</script>~', $page, $matches), 'Channel catalog');
$catalog = json_decode($matches[1], true);
check(isset($catalog['haber']['NTV']['m3u8'], $catalog['haber']['Fatih Altaylı']['channelId'],
    $catalog['belediye']['Ankara Büyükşehir Belediyesi']), 'All preset sources available for selection');
check(preg_match('~id="channel-data">([^<]+)</script>~', $page, $matches), 'Ordered channel data');
check(json_decode($matches[1], true)[4]['name'] === 'Hidden', 'Off-screen custom sources available for selection');
check($catalog['haber']['Medya Haber TV']['username'] === 'medyahaber7'
    && $catalog['haber']['Medya Haber TV']['channelId'] === 'UC9iNphB47yGrxMgFd2uVHXQ', 'Medya Haber TV source');
check(count($catalog['partiler']) > 0 && count($catalog['politikaci']) > 0, 'All categories');
$partyIds = [];
foreach ($catalog['partiler'] as $name => $party) {
    $partyId = Security::channelId($party['channelId']);
    $handle = Security::handle($party['username']);
    check($partyId !== '' && $handle !== '' && !isset($partyIds[$partyId]), 'Unique party channel for ' . $name);
    check(!isset($party['tab']), 'Keep server tab out of the editor');
    $partyIds[$partyId] = true;
    $info = programChannel(['@', $handle]);
    check($info && $info['channelId'] === $partyId && $info['name'] === $name
        && in_array($info['tab'], ['streams', 'videos'], true), 'Party tab and handle for ' . $name);
}
foreach ($catalog as $group) {
    foreach ($group as $channel) {
        check(!empty($channel['m3u8']) || Security::videoSource($channel)[1] !== '', 'Usable catalog source');
    }
}
check(strpos($page, 'jquery') === false, 'Lightweight settings');
$layout = json_decode(renderPage('index', ['layout' => 'json', 'type' => 'partiler', 'channelSize' => '4']), true);
check(count($layout['channels']) === 4 && !$layout['custom'] && $layout['type'] === 'partiler', 'Preset layout');
check($layout['channels'][0]['name'] === array_keys($catalog['partiler'])[0], 'Preset order');
$layout = json_decode(renderPage('index', [
    'layout' => 'json', 'channel' => '1', 'autoplay' => 'off', 'cn' => ['22', '11'], 'cu' => ['@first', '@second'],
]), true);
check($layout['custom'] && $layout['limit'] === 1 && !$layout['autoplay'], 'Custom layout options');
check(array_column($layout['channels'], 'name') === ['22', '11'], 'Custom order beyond visible limit');
foreach ([['cn' => ['Demo'], 'su' => ['invalid']], ['cn' => ['A', 'A'], 'cu' => ['first', 'second']]] as $invalid) {
    $reply = json_decode(renderPage('index', ['layout' => 'json'] + $invalid), true);
    check(http_response_code() === 422 && isset($reply['error']), 'Reject incomplete or duplicate channels');
}
$manifest = json_decode(file_get_contents($root . '/manifest.webmanifest'), true);
check(!empty($manifest['shortcuts']), 'PWA shortcuts');
foreach ($manifest['shortcuts'] as $shortcut) {
    $query = parse_url($shortcut['url'], PHP_URL_QUERY);
    check(!$query || strpos($query, 'channelSize=') === 0, 'Shortcut parameter');
}
echo "OK: security, cache, get, detail, embed, HLS, languages, grid, PWA\n";
