<?php
/*
  Name: Multi TV - M3U8
  Version: 1.0.0
  Author: Ramazan Sancar, ramazan@ramazansancar.com.tr
  Licence: MIT Licence - https://github.com/ramazansancar/mertskaplan_multitv/blob/main/LICENSE
  Source: https://github.com/ramazansancar/mertskaplan_multitv
*/

$streamUrl = isset($_GET['streamUrl']) ? $_GET['streamUrl'] : null;
$channelName = isset($_GET['channelName']) ? $_GET['channelName'] : null;
$autoplay = isset($_GET['autoplay']) ? $_GET['autoplay'] : 1;
$mute = isset($_GET['mute']) ? $_GET['mute'] : 1;
if(!isset($streamUrl) && !empty($streamUrl) && !is_null($streamUrl)) {
  echo 'streamUrl is not defined';
  return;
}

if(!empty($streamUrl) && !is_null($streamUrl)) {
  $url = base64_decode($streamUrl);
} else {
  echo 'streamUrl is not defined';
  return;
}

echo '<link rel="stylesheet" href="assets/css/embeds.css">
<link href="https://unpkg.com/plyr@3/dist/plyr.css" rel="stylesheet" />
<script src="https://code.jquery.com/jquery-3.2.1.min.js" integrity="sha256-hwg4gsxgFZhOsEEamdOYGBf13FyQuiTwlAQgxVSNgt4=" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/hls.js@latest"></script>
<script src="https://unpkg.com/plyr@3"></script>
<script src="https://cdn.jsdelivr.net/gh/ccampbell/mousetrap@master/mousetrap.js"></script>
<div class="channel-name">
  <p>'.htmlspecialchars($channelName).'</p>
  <div class="cache-box">
    <span class="cache-bullet red" title="Şu anda canlı yayın yapılıyor"></span>
    <span class="bullet red"></span>
  </div>
</div>
<video id="video" class="video-js vjs-big-play-centered vjs-theme-sea" width="100%" height="100%" style="width: 100%; height: 100%" controls="" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></video>
<script>
  var video = document.getElementById("video");
  var autoplay = '.json_encode($autoplay).';
  var mute = '.json_encode($mute).';

  if(Hls.isSupported()) {
    var hls = new Hls({
      liveDurationInfinity: true,
      debug: false,
      maxBufferLength: 30,
      maxMaxBufferLength: 600,
      maxBufferSize: 60 * 1000 * 1000,
      startFragPrefetch: true,
      enableWorker: true,
      lowLatencyMode: true,
      fragLoadingMaxRetry: 5,
      manifestLoadingMaxRetry: 5,
      levelLoadingMaxRetry: 5,
      fragLoadingRetryDelay: 2000,
    });
    hls.loadSource(decodeURIComponent("'. $url .'"));
    hls.attachMedia(video);
    hls.on(Hls.Events.MANIFEST_PARSED, function() {
      video.addEventListener("canplay", function () {
        if (autoplay == 1) {
          video.play();
        }
        if (mute == 1) {
          video.muted = true;
        }
      });
    });
  } else if (video.canPlayType("application/vnd.apple.mpegurl")) {
    video.src = decodeURIComponent("'. $url .'");
    video.addEventListener("loadedmetadata", function() {
      video.addEventListener("canplay", function () {
        if (autoplay == 1) {
          video.play();
        }
        if (mute == 1) {
          video.muted = true;
        }
      });
    });
  }

  function playPause() {
    video.paused ? video.play() : video.pause();
  }

  function volumeUp() {
    if (video.volume <= 0.9) video.volume += 0.1;
  }

  function volumeDown() {
    if (video.volume >= 0.1) video.volume -= 0.1;
  }

  function seekRight() {
    video.currentTime += 5;
  }

  function seekLeft() {
    video.currentTime -= 5;
  }

  function toggleMute() {
    video.muted = !video.muted;
  }

  function vidFullscreen() {
    if (video.requestFullscreen) {
      video.requestFullscreen();
    } else if (video.mozRequestFullScreen) {
      video.mozRequestFullScreen();
    } else if (video.webkitRequestFullscreen) {
      video.webkitRequestFullscreen();
    }
  }
  function updateQuality(newQuality) {
		if (newQuality === 0) {
			window.hls.currentLevel = -1; //Enable AUTO quality if option.value = 0
		} else {
			window.hls.levels.forEach((level, levelIndex) => {
				if (level.height === newQuality) {
					console.log("Found quality match with " + newQuality);
					window.hls.currentLevel = levelIndex;
				}
			});
		}
	}
  $(window).on("load", function () {
    $("#video").on("click", function () {
      this.paused ? this.play() : this.pause();
    });
  });
  document.addEventListener("DOMContentLoaded", function(event) {
    Mousetrap.bind("space", playPause);
    Mousetrap.bind("up", volumeUp);
    Mousetrap.bind("down", volumeDown);
    Mousetrap.bind("right", seekRight);
    Mousetrap.bind("left", seekLeft);
    Mousetrap.bind("f", vidFullscreen);
    Mousetrap.bind("m", toggleMute);
  });
</script>';

?>
