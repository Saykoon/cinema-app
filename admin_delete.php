<?php
session_start();
require_once 'config/db.php';

// Verify the user is logged in and has admin role
if (!isset($_SESSION['user']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: index.php');
    exit();
}

// Check that a movie ID was provided
if (!isset($_GET['id'])) {
    header('Location: admin.php');
    exit();
}

$movieId = (int)$_GET['id'];

try {
    // Delete movie from database
    $stmt = $pdo->prepare("DELETE FROM movies WHERE id = ?");
    $stmt->execute([$movieId]);

    $_SESSION['success'] = "Film został pomyślnie usunięty.";
} catch (PDOException $e) {
    $_SESSION['error'] = "Wystąpił błąd podczas usuwania filmu.";
}

// Redirect back to admin panel
header('Location: admin.php');
exit();
