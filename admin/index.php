<?php
require_once __DIR__ . '/../public/_common.php';

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-cache');
echo $render(__DIR__ . '/views/index.html');
