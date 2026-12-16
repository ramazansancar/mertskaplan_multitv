<?php
// Keep the full catalog available for selection without resolving any videos.
function channelCatalog(&$footers) {
    $catalog = [];
    foreach (['haber', 'politikaci', 'partiler', 'belediye'] as $type) {
        require __DIR__ . '/channels/' . $type . '.php';
        $footers[$type] = $footer;
        $catalog[$type] = [];
        foreach ($channels as $name => $channel) {
            if (empty($channel['channelId']) && empty($channel['username']) && empty($channel['m3u8'])) {
                continue;
            }
            // Keep tab selection on the server, out of saved layouts and embed URLs.
            unset($channel['tab']);
            $catalog[$type][$name] = $channel;
        }
    }
    return $catalog;
}
