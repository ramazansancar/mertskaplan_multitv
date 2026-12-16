<?php
require_once __DIR__ . '/app/youtube.php';

// Including get.php still provides getVideoId() without writing to the response.
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    sendVideoJson($_GET, true);
}
