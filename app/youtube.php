<?php
/*
    Name: Multi TV - Get Stream Video ID
    Version: 1.0.0
    Author: Ramazan Sancar, ramazan@ramazansancar.com.tr
    Licence: MIT Licence - https://github.com/ramazansancar/mertskaplan_multitv/blob/main/LICENSE
    Source: https://github.com/ramazansancar/mertskaplan_multitv
*/

require_once __DIR__ . '/security.php';
require_once __DIR__ . '/cache.php';

const HALK_TELEVIZYONU_ID = 'UC5avms4sytWlJ5HEpMLNXWg';
const HALK_TELEVIZYONU_HANDLE = 'halktelevizyonucom';

// A party's /live page can point at an abandoned scheduled event. Resolve
// its channel ID and handle to the same curated tab, even for saved layouts.
function programChannel($source) {
    static $bySource = null;
    if ($bySource === null) {
        $bySource = [];
        require __DIR__ . '/channels/partiler.php';
        $channels['Halk Televizyonu'] = [
            'channelId' => HALK_TELEVIZYONU_ID, 'username' => HALK_TELEVIZYONU_HANDLE,
        ];
        foreach ($channels as $name => $channel) {
            if (empty($channel['channelId'])) {
                continue;
            }
            $program = $channel + ['name' => $name, 'tab' => 'streams'];
            $bySource[$program['channelId']] = $program;
            if (!empty($program['username'])) {
                $bySource['@' . strtolower($program['username'])] = $program;
            }
        }
    }
    $key = $source[0] === '@' ? '@' . strtolower($source[1]) : $source[1];
    return isset($bySource[$key]) ? $bySource[$key] : null;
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
        CURLOPT_USERAGENT => Security::DEFAULT_USER_AGENT,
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
    return videoResponse($data, $error);
}

function videoResponse($data, $error = 'videoId not found') {
    return [
        'status' => $data['videoId'] ? 'success' : 'error',
        'message' => $data['videoId'] ? 'videoId found' : $error,
        'data' => $data,
        'cache' => false,
        'lastUpdate' => time(),
    ];
}

// Only inspect the selected channel tab. Other parts of the page can contain
// recommendations, navigation targets and scheduled events.
function programListItems($html, $channel) {
    $marker = 'var ytInitialData = ';
    $start = strpos($html, $marker);
    $end = $start === false ? false : strpos($html, ';</script>', $start);
    if ($end === false) {
        return [];
    }
    $start += strlen($marker);
    $page = json_decode(substr($html, $start, $end - $start), true);
    if (!isset($page['contents']['twoColumnBrowseResultsRenderer']['tabs'])) {
        return [];
    }
    if (isset($page['metadata']['channelMetadataRenderer']['externalId'])
        && $page['metadata']['channelMetadataRenderer']['externalId'] !== $channel['channelId']) {
        return [];
    }
    foreach ($page['contents']['twoColumnBrowseResultsRenderer']['tabs'] as $tab) {
        if (empty($tab['tabRenderer']['selected']) || !isset($tab['tabRenderer']['content']['richGridRenderer']['contents'])) {
            continue;
        }
        $renderer = $tab['tabRenderer'];
        // YouTube may redirect an empty tab to the channel home page.
        if (isset($renderer['endpoint']['commandMetadata']['webCommandMetadata']['url'])) {
            $path = parse_url($renderer['endpoint']['commandMetadata']['webCommandMetadata']['url'], PHP_URL_PATH);
            if (!$path || basename($path) !== $channel['tab']) {
                return [];
            }
        }
        return $renderer['content']['richGridRenderer']['contents'];
    }
    return [];
}

// The live badge is language independent. Completed streams have a duration,
// while upcoming events have a localized label in the same place.
function programFromItem($item) {
    if (isset($item['lockupViewModel']['contentId'], $item['lockupViewModel']['contentImage']['thumbnailViewModel']['overlays'])) {
        $video = $item['lockupViewModel'];
        $id = Security::videoId($video['contentId']);
        foreach ($video['contentImage']['thumbnailViewModel']['overlays'] as $overlay) {
            if (!isset($overlay['thumbnailBottomOverlayViewModel']['badges'])) {
                continue;
            }
            foreach ($overlay['thumbnailBottomOverlayViewModel']['badges'] as $badge) {
                if (isset($badge['thumbnailBadgeViewModel']['badgeStyle'])
                    && $badge['thumbnailBadgeViewModel']['badgeStyle'] === 'THUMBNAIL_OVERLAY_BADGE_STYLE_LIVE') {
                    return ['videoId' => $id, 'isLive' => true];
                }
                if (isset($badge['thumbnailBadgeViewModel']['text'])) {
                    $duration = $badge['thumbnailBadgeViewModel']['text'];
                }
            }
        }
    } elseif (isset($item['videoRenderer']['videoId']) && !isset($item['videoRenderer']['upcomingEventData'])) {
        $video = $item['videoRenderer'];
        $id = Security::videoId($video['videoId']);
        if (isset($video['thumbnailOverlays'])) {
            foreach ($video['thumbnailOverlays'] as $overlay) {
                if (isset($overlay['thumbnailOverlayTimeStatusRenderer']['style'])
                    && $overlay['thumbnailOverlayTimeStatusRenderer']['style'] === 'LIVE') {
                    return ['videoId' => $id, 'isLive' => true];
                }
            }
        }
        if (isset($video['lengthText']['simpleText'])) {
            $duration = $video['lengthText']['simpleText'];
        }
    }
    if (isset($duration) && is_string($duration) && preg_match('/\A\d+:\d{2}(?::\d{2})?\z/', $duration)) {
        return ['videoId' => $id, 'isLive' => false];
    }
    return null;
}

function programListResult($html, $channel) {
    if (!is_string($html) || $html === '') {
        return videoResult(false);
    }
    $selected = null;
    foreach (programListItems($html, $channel) as $row) {
        if (!isset($row['richItemRenderer']['content'])) {
            continue;
        }
        $program = programFromItem($row['richItemRenderer']['content']);
        if (empty($program['videoId'])) {
            continue;
        }
        if ($program['isLive']) {
            $selected = $program;
            break;
        }
        if (!$selected) {
            $selected = $program;
        }
    }
    if (!$selected) {
        return videoResult(false, 'videoId not found');
    }
    if ($channel['tab'] === 'videos' && !$selected['isLive']) {
        $selected['isUpload'] = true;
    }
    return videoResponse($selected + [
        'name' => $channel['name'],
        'channelId' => $channel['channelId'],
        'username' => $channel['username'],
    ]);
}

function getVideoId($channelInfo, $clearCache = false, $fetch = 'fetchYouTubePage') {
    $result = lookupVideoSource(Security::videoSource($channelInfo), $clearCache, $fetch);
    return withChannelNameFallback($result, $channelInfo);
}

// /get reports the server-side cache state. /detail keeps its compact response.
function sendVideoJson($query, $includeCache) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    $source = Security::videoSource($query);
    if ($source[1] === '') {
        http_response_code(400);
    }
    $result = withChannelNameFallback(lookupVideoSource($source), $query);
    if (!$includeCache) {
        unset($result['cache'], $result['lastUpdate']);
    }
    echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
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

function fetchVideoResult($source, $fetch) {
    $program = programChannel($source);
    if ($program) {
        $url = 'https://www.youtube.com/channel/' . $program['channelId'] . '/' . $program['tab'];
        return programListResult($fetch($url), $program);
    }
    $url = 'https://www.youtube.com/' . $source[0] . rawurlencode($source[1]) . '/live';
    return videoResult($fetch($url));
}
