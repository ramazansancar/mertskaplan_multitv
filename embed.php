<?php
/*
    Name: Multi TV - Embed
    Version: 1.0.0
    Author: Ramazan Sancar, ramazan@ramazansancar.com.tr
    Licence: MIT Licence - https://github.com/ramazansancar/mertskaplan_multitv/blob/main/LICENSE
    Source: https://github.com/ramazansancar/mertskaplan_multitv
*/

require_once __DIR__ . '/player.php';

if (videoSource($_GET)[1] === '') {
    echo 'channelId or username is not defined';
    return;
}
$details = getVideoId($_GET);
$name = isset($_GET['channelName']) && is_string($_GET['channelName']) && $_GET['channelName'] !== ''
    ? $_GET['channelName'] : $details['data']['name'];
$url = youtubePlayerUrl($details, $_GET, playerOption('autoplay'), playerOption('mute'));
?>
<!doctype html>
<meta charset="utf-8">
<link rel="stylesheet" href="assets/css/embeds.css?v=2">
<body class="player">
<?php channelBadge($name, $details['cache']); ?>
<iframe width="100%" height="100%" src="<?=html($url)?>" title="<?=html($name)?>" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
</body>
