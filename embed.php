<?php
/*
    Name: Multi TV - Embed
    Version: 1.0.0
    Author: Ramazan Sancar, ramazan@ramazansancar.com.tr
    Licence: MIT Licence - https://github.com/ramazansancar/mertskaplan_multitv/blob/main/LICENSE
    Source: https://github.com/ramazansancar/mertskaplan_multitv
*/

require_once __DIR__ . '/app/player.php';

$source = Security::videoSource($_GET);
if ($source[1] === '') {
    http_response_code(400);
    echo 'channelId or username is not defined';
    return;
}
$details = withChannelNameFallback(lookupVideoSource($source), $_GET);
$name = isset($_GET['channelName']) ? Security::channelName($_GET['channelName']) : '';
if ($name === '') {
    $name = $details['data']['name'];
}
$url = youtubePlayerUrl($details, $source, Security::playerOption($_GET, 'autoplay'), Security::playerOption($_GET, 'mute'));
?>
<!doctype html>
<meta charset="utf-8">
<link rel="stylesheet" href="assets/css/embeds.css?v=2">
<body class="player">
<script>var detail = <?=Security::jsonForHtml($details)?>;</script>
<?php channelBadge($name, $details['cache'], $details['data']); ?>
<iframe width="100%" height="100%" src="<?=Security::html($url)?>" title="<?=Security::html($name)?>" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
</body>
