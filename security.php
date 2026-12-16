<?php
// GET Request Security. Read only the fields an endpoint uses. Never rewrite $_GET.
final class Security
{
    const MAX_CHANNELS = 500;
    const MAX_NAME_BYTES = 256;
    const MAX_URL_BYTES = 8192;
    const DEFAULT_USER_AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36';

    public static function browserUserAgent($server)
    {
        $agent = isset($server['HTTP_USER_AGENT']) ? $server['HTTP_USER_AGENT'] : '';
        if (!is_string($agent) || strlen($agent) > 512 || !preg_match('/\A[\x21-\x7e][\x20-\x7e]*\z/', $agent)) {
            return self::DEFAULT_USER_AGENT;
        }
        return $agent;
    }

    public static function channelId($value)
    {
        if (!is_string($value) || strlen($value) > 32) {
            return '';
        }
        $value = trim($value, ' ');
        return preg_match('/\AUC[A-Za-z0-9_-]{22}\z/', $value) ? $value : '';
    }

    public static function handle($value)
    {
        if (!is_string($value) || strlen($value) > 128) {
            return '';
        }
        $value = trim($value, ' ');
        if (isset($value[0]) && $value[0] === '@') {
            $value = substr($value, 1);
        }
        // Allow international handles and combining marks without requiring mbstring.
        return preg_match('/\A[\p{L}\p{N}](?:[\p{L}\p{M}\p{N}._·-]{0,28}[\p{L}\p{M}\p{N}])?\z/u', $value)
            ? $value : '';
    }

    public static function videoSource($channel)
    {
        $id = isset($channel['channelId']) ? self::channelId($channel['channelId']) : '';
        if ($id !== '') {
            return ['channel/', $id];
        }
        $handle = isset($channel['username']) ? self::handle($channel['username']) : '';
        return $handle !== '' ? ['@', $handle] : ['', ''];
    }

    public static function videoId($value)
    {
        return is_string($value) && preg_match('/\A[A-Za-z0-9_-]{11}\z/', $value) ? $value : null;
    }

    public static function channelName($value)
    {
        if (!is_string($value) || strlen($value) > self::MAX_NAME_BYTES || preg_match('/\p{Cc}/u', $value) !== 0) {
            return '';
        }
        return trim($value, ' ');
    }

    public static function streamUrl($value)
    {
        // The encoded size limit allows a Base64 representation of the longest URL.
        if (!is_string($value) || $value === '' || strlen($value) > 4 * ceil(self::MAX_URL_BYTES / 3)) {
            return '';
        }
        $url = trim($value, ' ');
        if (!preg_match('~\Ahttps?://~i', $url)) {
            // Older links use Base64 and may have query-decoded "+" characters.
            $url = base64_decode(str_replace(' ', '+', $url), true);
            // Older embeds also used Base64(encodeURIComponent(url)).
            // Decode only a fully escaped URL so signatures in normal URLs survive.
            if ($url && preg_match('~\Ahttps?%3A%2F%2F~i', $url)) {
                $url = rawurldecode($url);
            }
            if (!$url || !preg_match('~\Ahttps?://~i', $url)) {
                return '';
            }
        }
        if (strlen($url) > self::MAX_URL_BYTES || !filter_var($url, FILTER_VALIDATE_URL)) {
            return '';
        }
        return $url;
    }

    public static function customChannels($query, $limit)
    {
        if (!isset($query['cn']) || !is_array($query['cn'])
            || (!isset($query['ci']) && !isset($query['cu']) && !isset($query['su']))) {
            return null;
        }
        $ids = isset($query['ci']) && is_array($query['ci']) ? $query['ci'] : [];
        $handles = isset($query['cu']) && is_array($query['cu']) ? $query['cu'] : [];
        $streams = isset($query['su']) && is_array($query['su']) ? $query['su'] : [];
        $channels = [];
        foreach ($query['cn'] as $key => $label) {
            $name = self::channelName($label);
            if ($name === '') {
                continue;
            }
            $id = isset($ids[$key]) ? self::channelId($ids[$key]) : '';
            $handle = isset($handles[$key]) ? self::handle($handles[$key]) : '';
            if ($id !== '' || $handle !== '') {
                $channels[$name] = ['channelId' => $id, 'username' => $handle];
            } elseif (isset($streams[$key]) && self::streamUrl($streams[$key]) !== '') {
                $channels[$name] = ['m3u8' => $streams[$key]];
            }
            if (count($channels) >= $limit) {
                break;
            }
        }
        return $channels;
    }

    public static function channelSize($query)
    {
        // Older installed shortcuts use "channel".
        $size = isset($query['channelSize']) ? $query['channelSize'] : (isset($query['channel']) ? $query['channel'] : 9);
        if (!is_int($size) && !is_string($size)) {
            return 9;
        }
        return filter_var($size, FILTER_VALIDATE_INT, [
            'options' => ['default' => 9, 'min_range' => 1, 'max_range' => self::MAX_CHANNELS],
        ]);
    }

    public static function channelType($query)
    {
        static $aliases = [
            'siyasi' => 'politikaci', 'siyasiler' => 'politikaci', 'siyaset' => 'politikaci',
            'siyasal' => 'politikaci', 'politik' => 'politikaci', 'politikacı' => 'politikaci',
            'politikaci' => 'politikaci', 'politikacilar' => 'politikaci', 'politikacılar' => 'politikaci',
            'parti' => 'partiler', 'partiler' => 'partiler',
            'belediye' => 'belediye', 'belediyeler' => 'belediye',
        ];
        $type = isset($query['type']) ? $query['type'] : '';
        return is_string($type) && isset($aliases[$type]) ? $aliases[$type] : 'haber';
    }

    public static function language($query, $server)
    {
        $browser = isset($server['HTTP_ACCEPT_LANGUAGE']) ? $server['HTTP_ACCEPT_LANGUAGE'] : '';
        $lang = isset($query['lang']) && is_string($query['lang']) ? $query['lang'] : substr($browser, 0, 2);
        $lang = strlen($lang) === 2 ? strtolower($lang) : '';
        return in_array($lang, ['tr', 'en', 'fr', 'es'], true) ? $lang : 'tr';
    }

    public static function playerOption($query, $name)
    {
        return !isset($query[$name]) || $query[$name] === '1' || $query[$name] === 'on' ? 1 : 0;
    }

    public static function html($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function jsonForHtml($value)
    {
        return json_encode($value, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
