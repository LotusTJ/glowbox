<?php
if ($_SERVER['HTTP_HOST'] === 'localhost') {
    define("DATABASE", "glowbox");
    define("SERVER", "localhost");
    define("USERNAME", "root");
    define("PASSWD", "");
} else {
    define("DATABASE", "your_remote_database_name");
    define("SERVER", "localhost");
    define("USERNAME", "your_remote_username");
    define("PASSWD", "your_remote_password");
}