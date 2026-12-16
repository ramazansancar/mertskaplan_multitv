<?php

/*
    Name: Multi TV - Get Stream Video ID
    Version: 1.0.0
    Author: Ramazan Sancar, ramazan@ramazansancar.com.tr
    Licence: MIT Licence - https://github.com/ramazansancar/mertskaplan_multitv/blob/main/LICENSE
    Source: https://github.com/ramazansancar/mertskaplan_multitv
*/

function getVideoId($channelInfo, $clearCache = false) {
  $channelInfo['channelId'] = isset($channelInfo['channelId']) ? $channelInfo['channelId'] : null;
  $channelInfo['username'] = isset($channelInfo['username']) ? $channelInfo['username'] : null;

  if (empty($channelInfo['channelId']) && empty($channelInfo['username'])) {
    return json_encode([
      "status" => "error",
      "message" => "channelId or username is not defined",
      "data" => [
        "channelId" => null,
        "username" => null,
        "videoId" => null
      ]
    ]);
  }

  if(!empty($channelInfo['channelId'])) {
    $cacheFile = './cache/' . md5(json_encode($channelInfo['channelId'])) . '.json';
  } elseif (!empty($channelInfo['username'])) {
    $cacheFile = './cache/' . md5(json_encode($channelInfo['username'])) . '.json';
  } else {
    $cacheFile = './cache/' . md5(json_encode($channelInfo)) . '.json';
  }
  $cacheTime = 1 * 60 * 60; // 1 saat (saniye cinsinden)

  if (!$clearCache && file_exists($cacheFile)) {
    $cachedData = json_decode(file_get_contents($cacheFile), true);
    if (isset($cachedData['lastUpdate']) && (time() - $cachedData['lastUpdate'] < $cacheTime)) {
      $cachedData['cache'] = true;
      return $cachedData;
    }
  }

  if (!empty($channelInfo['channelId'])) {
    $url = 'https://www.youtube.com/channel/'.$channelInfo['channelId'].'/live';
  } else if (!empty($channelInfo['username'])) {
    $url = 'https://www.youtube.com/@'.$channelInfo['username'].'/live';
  } else {
    return json_encode([
      "status" => "error",
      "message" => "channelId or username is not defined",
      "data" => [
        "channelId" => null,
        "username" => null,
        "videoId" => null
      ]
    ]);
  }

  $ch = curl_init();
  curl_setopt($ch, CURLOPT_URL, $url);
  curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
  curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
  curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
  curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36');
  $html = curl_exec($ch);
  curl_close($ch);

  preg_match('/\"videoId\":\"(.+?)\"/', $html, $videoIdMatches);
  preg_match('/\"channelName\":\"(.+?)\"/', $html, $channelNameMatches);
  preg_match_all('/\"canonicalBaseUrl\":\"(.+?)\"/', $html, $channelUsernameMatches);
  preg_match('/\"channelId\":\"(.+?)\"/', $html, $channelIdMatches);

  $channelName = !empty($channelNameMatches[1]) ? $channelNameMatches[1] : (isset($channelInfo['channelName']) ? $channelInfo['channelName'] : null);
  $channelId = @$channelIdMatches[1];
  $channelUsername = @str_replace('/@','',$channelUsernameMatches[1][1]);
  $videoId = @$videoIdMatches[1];

  if (!isset($videoId)) {
    $result = [
      "status" => "error",
      "message" => "videoId not found",
      "data" => [
        "name" => $channelName,
        "channelId" => $channelId,
        "username" => $channelUsername,
        "videoId" => null
      ]
    ];
  } else {
    $result = [
      "status" => "success",
      "message" => "videoId found",
      "data" => [
        "name" => $channelName,
        "channelId" => $channelId,
        "username" => $channelUsername,
        "videoId" => $videoId
      ],
      "cache" => false,
      "lastUpdate" => time()
    ];
  }

  if (!file_exists('./cache')) {
    mkdir('./cache', 0777, true);
  }
  file_put_contents($cacheFile, json_encode($result));

  return $result;
}

// Örnek kullanım (cache temizleme parametresi ile)
// $result = getVideoId(['channelId' => 'UC_x5XG1OV2P6uZZ5FSM9Ttw'], true); // cache yi temizler
// $result = getVideoId(['channelId' => 'UC_x5XG1OV2P6uZZ5FSM9Ttw']); // cache varsa onu getirir.
// echo json_encode($result, JSON_PRETTY_PRINT);

?>