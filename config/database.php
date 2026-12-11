<?php

// ============================================================
// MenuQR - Digital Restaurant Menu System
// Database connection using PDO
// ============================================================

// --- Connection settings ------------------------------------
$host     = 'localhost';
$port     = '3306';
$dbname   = 'qr_menu';
$username = 'root';
$password = '0509';      // ← replace 'root' with your actual MySQL root password

// --- DSN (Data Source Name) ---------------------------------
// Tells PDO which driver to use, where the server is, and
// which database to select — all in one string.
$dsn = "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4";

// --- PDO options --------------------------------------------
$options = [
    // Throw an exception whenever a database error occurs,
    // so problems are caught immediately instead of failing silently.
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,

    // Return rows as associative arrays by default
    // (e.g. $row['food_name'] instead of $row[0]).
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,

    // Use real prepared statements instead of emulated ones.
    // This gives stronger protection against SQL injection.
    PDO::ATTR_EMULATE_PREPARES   => false,
];

// --- Create the connection ----------------------------------
try {
    $pdo = new PDO($dsn, $username, $password, $options);
} catch (PDOException $e) {
    // Log the real error message on the server for debugging,
    // but never show it to the browser — it may contain
    // sensitive information like credentials or table names.
    error_log('Database connection failed: ' . $e->getMessage());

    // Show a safe, generic message to the user.
    die('A database error occurred. Please try again later.');
}
