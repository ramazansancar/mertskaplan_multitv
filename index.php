<?php
/*
    Name: Multi TV
    Version: 2.0
    Author: Mert S. Kaplan, mail@mertskaplan.com & Ramazan Sancar, me@ramazansancar.com.tr
    Licence: MIT Licence - https://github.com/ramazansancar/mertskaplan_multitv/blob/main/LICENSE
    Source: https://github.com/ramazansancar/mertskaplan_multitv
*/
    require_once __DIR__ . '/app/security.php';
    require __DIR__ . '/app/i18n.php';
    require_once __DIR__ . '/app/player.php';

    require_once __DIR__ . '/app/catalog.php';

    $type = Security::channelType($_GET);
    $channelSize = Security::channelSize($_GET);
    $footers = [];
    $catalog = channelCatalog($footers);
    $custom = Security::customChannels($_GET, Security::MAX_CHANNELS);
    $channels = array_slice($custom === null ? $catalog[$type] : $custom, 0, $channelSize, true);

    if($channelSize <= 1) {
        $rowClass = 'w-100 h-100 justify-content-center align-items-center m-0';
    } elseif ($channelSize <= 4) {
        $rowClass = 'row row-cols-1 row-cols-sm-2 justify-content-center align-items-center m-0';
    } elseif ($channelSize <= 9) {
        $rowClass = 'row row-cols-1 row-cols-sm-2 row-cols-md-3 justify-content-center align-items-center m-0';
    } elseif ($channelSize <= 16) {
        $rowClass = 'row row-cols-1 row-cols-sm-2 row-cols-xl-4 justify-content-center align-items-center m-0';
    } else {
        $rowClass = 'row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-xl-4 row-cols-xxl-5 justify-content-center align-items-center m-0';
    }

    $autoplay = Security::playerOption($_GET, 'autoplay');
    $mute = 1;
    // Keep the order of custom rows, including those beyond the visible grid.
    $settings = [];
    foreach (($custom === null ? $channels : $custom) as $name => $channel) {
        $settings[] = ['name' => (string) $name] + $channel;
    }

    // Validate an edited layout without resolving or restarting any streams.
    if (isset($_GET['layout']) && $_GET['layout'] === 'json') {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        if (isset($_GET['cn']) && (!$custom || count($custom) !== count($_GET['cn']))) {
            http_response_code(422);
            echo json_encode(['error' => 'invalid-channels']);
            return;
        }
        echo json_encode([
            'type' => $type, 'limit' => $channelSize, 'rowClass' => $rowClass,
            'autoplay' => $autoplay, 'custom' => $custom !== null, 'channels' => $settings,
        ]);
        return;
    }
?>
<!doctype html>
<html lang="<?=$lang?>" prefix="og: https://ogp.me/ns#">
<head>
    <meta charset="utf-8">
    <meta name="description" content="Aynı anda birden fazla haber kanalını, televizyonu ya da YouTube kanalını izleyebileceğiniz bir çoklu ekran uygulaması.">
    <meta name="keywords" content="Multi TV, multi screen, çoklu ekran, çoklu haber kanalı, haber kanalları, YouTube, aynı anda">
    <meta name="author" content="">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#212529">
    <meta property="og:title" content="Multi TV - Haber kanallarını aynı anda izle" />
    <meta property="og:description" content="Aynı anda birden fazla haber kanalını, televizyonu ya da YouTube kanalını izleyebileceğiniz bir çoklu ekran uygulaması." />
    <meta property="og:type" content="website" />
    <meta property="og:url" content="https://labs.ramazansancar.com.tr/multitv/" />
    <meta property="og:image" content="assets/img/screenshots/screenshot-1280.jpg" />
    <meta property="og:locale" content="<?=Security::html($i18n['locale'])?>" />
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:creator" content="">
    <meta name="twitter:title" content="Multi TV - Haber kanallarını aynı anda izle">
    <meta name="twitter:description" content="Aynı anda birden fazla haber kanalını, televizyonu ya da YouTube kanalını izleyebileceğiniz bir çoklu ekran uygulaması.">
    <meta name="twitter:image" content="assets/img/screenshots/screenshot-1280.jpg">
    <title>Multi TV - Haber kanallarını aynı anda izle</title>
    <link rel="canonical" href="https://labs.ramazansancar.com.tr/multitv/">
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/embeds.css?v=2">
    <link rel="stylesheet" href="assets/css/settings.css?v=2">
    <link rel="stylesheet" href="assets/css/channel-picker.css?v=2">
    <script defer src="assets/js/bootstrap.bundle-5.2.3.min.js"></script>
    <script defer src="assets/js/channel-picker.js?v=2"></script>
    <script defer src="assets/js/multitv.js?v=5"></script>
    <link rel="icon" type="image/x-icon" href="favicon.ico">
    <link rel="manifest" href="manifest.webmanifest">
    <link rel="apple-touch-icon" href="assets/img/logo/multitv-192.png">
    <style>
        .msk-container {
            aspect-ratio: 16/9;
            max-height: 100vh;
            max-width: 100vw;
            margin: 0 auto;
        }
        .msk-aspectRatio {
            aspect-ratio: 16/9;
        }
        @keyframes settings-pulse {
            from { background-color: #16504c; }
            to { background-color: #212529; }
        }
        .msk-optionsButton {
            z-index: 3;
            animation: settings-pulse 1.2s ease-in-out 2 alternate;
        }
        .msk-optionsButton:hover span {
            display: inline !important;
        }
        .form-control:focus, .btn-close:focus {
            outline: none;
            box-shadow: none;
        }
        .btn-fullsc {
            box-sizing: content-box;
            width: 1em;
            height: 1em;
            padding: .25em .25em;
            color: #000;
            background: transparent url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16' fill='%23000'%3e%3cpath d='M5.828 10.172a.5.5 0 0 0-.707 0l-4.096 4.096V11.5a.5.5 0 0 0-1 0v3.975a.5.5 0 0 0 .5.5H4.5a.5.5 0 0 0 0-1H1.732l4.096-4.096a.5.5 0 0 0 0-.707zm4.344 0a.5.5 0 0 1 .707 0l4.096 4.096V11.5a.5.5 0 1 1 1 0v3.975a.5.5 0 0 1-.5.5H11.5a.5.5 0 0 1 0-1h2.768l-4.096-4.096a.5.5 0 0 1 0-.707zm0-4.344a.5.5 0 0 0 .707 0l4.096-4.096V4.5a.5.5 0 1 0 1 0V.525a.5.5 0 0 0-.5-.5H11.5a.5.5 0 0 0 0 1h2.768l-4.096 4.096a.5.5 0 0 0 0 .707zm-4.344 0a.5.5 0 0 1-.707 0L1.025 1.732V4.5a.5.5 0 0 1-1 0V.525a.5.5 0 0 1 .5-.5H4.5a.5.5 0 0 1 0 1H1.732l4.096 4.096a.5.5 0 0 1 0 .707z'/%3e%3c/svg%3e") center/1em auto no-repeat;
            border: 0;
            border-radius: .375rem;
            opacity: .5;
        }
        .btn-fullsc:hover {
            color: #000;
            text-decoration: none;
            opacity: .75;
        }
        iframe {
            background: transparent;
        }
        @media (prefers-reduced-motion: reduce) {
            .msk-optionsButton { animation: none; }
        }
    </style>
</head>
<body class="text-bg-dark">
    <div class="msk-container msk-aspectRatio">
        <div id="screen-grid" class="<?=$rowClass?> msk-aspectRatio">
        <?php
        $index = 0;
        $cachedChannels = cachedVideos($channels);
        foreach ($channels as $name => $channel):
            $defer = $index++ >= 4;
            $options = ['channelName' => $name, 'autoplay' => $autoplay, 'mute' => $mute];
            $cached = null;
            if (!empty($channel['m3u8'])) {
                $src = 'm3u8?' . http_build_query(['streamUrl' => $channel['m3u8'], 'lang' => $lang] + $options, '', '&');
            } else {
                $source = Security::videoSource($channel);
                $cached = isset($cachedChannels[$name]) ? $cachedChannels[$name] : null;
                $src = $cached
                    ? youtubePlayerUrl($cached, $source, $autoplay, $mute)
                    : 'embed?' . http_build_query(array_filter($channel) + $options + ['lang' => $lang], '', '&');
            }
        ?>
            <div class="col msk-aspectRatio text-center p-0 position-relative">
                <?php if ($cached) channelBadge($name, true, $cached['data'], $i18n); ?>
                <?php if ($defer): ?><template class="deferred-player"><?php endif; ?>
                <iframe class="d-grid msk-aspectRatio" width="100%" height="100%" src="<?=Security::html($src)?>" title="<?=Security::html($name)?>" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" loading="lazy" allowfullscreen></iframe>
                <?php if ($defer): ?></template><?php endif; ?>
            </div>
        <?php endforeach; ?>
        </div>
    </div>
    <?php foreach ($footers as $category => $footer): if (!$footer) continue; ?>
        <div class="footer text-center position-fixed bottom-0 start-50 translate-middle-x" data-footer="<?=$category?>"<?=$type !== $category || $custom !== null ? ' hidden' : ''?>>
            <kbd class="text-center text-white font-weight-bold" style="font-size:10px;">*<?=$footer?></kbd>
        </div>
    <?php endforeach; ?>
    <?php require __DIR__ . '/app/views/channel-picker.php'; ?>
    <?php require __DIR__ . '/app/views/settings.php'; ?>
</body>
</html>
