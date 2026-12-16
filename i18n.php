<?php
require_once __DIR__ . '/security.php';

$lang = Security::language($_GET, $_SERVER);
require __DIR__ . '/i18n/' . $lang . '.php';
