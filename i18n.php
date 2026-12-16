<?php

$acceptLang = ['tr', 'en', 'fr', 'es']; 
$lang = isset($_GET['lang']) ?? substr($_SERVER['HTTP_ACCEPT_LANGUAGE'], 0, 2);
$lang = in_array($lang, $acceptLang) ? $lang : 'tr';

require_once 'i18n/'. $lang .'.php';


?>