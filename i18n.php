<?php

$acceptLang = ['tr', 'en', 'fr', 'es'];
$browser = isset($_SERVER['HTTP_ACCEPT_LANGUAGE']) ? $_SERVER['HTTP_ACCEPT_LANGUAGE'] : '';
$requested = isset($_GET['lang']) && is_string($_GET['lang']) ? $_GET['lang'] : substr($browser, 0, 2);
$lang = strtolower($requested);
if (!in_array($lang, $acceptLang, true)) {
    $lang = 'tr';
}
require __DIR__ . '/i18n/' . $lang . '.php';
