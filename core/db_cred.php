<?php
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';

if ($host === 'localhost' || $host === '127.0.0.1') {
    define("DATABASE", "glowbox");
    define("SERVER", "localhost");
    define("USERNAME", "root");
    define("PASSWD", "");
} else {
    define("DATABASE", "if0_43646503_glowbox");
    define("SERVER", "sql113.infinityfree.com");
    define("USERNAME", "if0_43646503");
    define("PASSWD", "goofygoober2105");
}