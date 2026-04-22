<?php
/**
 * Database configuration
 *
 * INSTRUCTIONS:
 * 1. Copy this file to config/db.php
 * 2. Fill in your actual connection details
 * 3. Do NOT commit config/db.php to the repository!
 */

// Development environment configuration
$host = $_ENV['DB_HOST'] ?? '127.0.0.1';
$db   = $_ENV['DB_NAME'] ?? 'moje_kino';
$user = $_ENV['DB_USER'] ?? 'kino_user';
$pass = $_ENV['DB_PASS'] ?? 'your_password_here';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    die('Connection error: ' . $e->getMessage());
}