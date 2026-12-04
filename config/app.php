<?php
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host     = $_SERVER['HTTP_HOST'];
$script   = $_SERVER['SCRIPT_NAME'];
$parts    = explode('/', trim($script, '/'));
$base     = '/' . $parts[0];
define('BASE_URL', $protocol . '://' . $host . $base);
