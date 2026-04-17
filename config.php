<?php
$host = '127.0.0.1';
$user = 'root';
$password = '';
$dbname = 'movies_db';
$port = 3307;

$conn = new mysqli($host, $user, $password, $dbname, $port);
if ($conn->connect_error) {
    die('Помилка підключення: ' . $conn->connect_error);
}
$conn->set_charset('utf8mb4');