<?php
// Keep the full catalog available for selection without resolving any videos.
function channelCatalog(&$footers) {
    $catalog = [];
    foreach (['haber', 'politikaci', 'partiler', 'belediye'] as $type) {
        require __DIR__ . '/channels/' . $type . '.php';
        $footers[$type] = $footer;
        $catalog[$type] = array_filter($channels, function ($channel) {
            return !empty($channel['channelId']) || !empty($channel['username']) || !empty($channel['m3u8']);
        });
    }
    return $catalog;
}
