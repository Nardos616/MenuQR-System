<?php

$host     = 'localhost';
$port     = '3306';
$dbname   = 'qr_menu';
$username = 'root';
$password = '0509';

$dsn = "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4";

$options = [

    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,

    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,

    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $username, $password, $options);
} catch (PDOException $e) {

    error_log('Database connection failed: ' . $e->getMessage());

    die('A database error occurred. Please try again later.');
}
