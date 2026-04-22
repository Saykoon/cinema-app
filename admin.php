<?php
session_start();
require_once __DIR__ . '/config/db.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Panel Admina – Moje Kino</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header>
        <div class="header-container">
            <h1>Panel Admina</h1>
            <nav class="user-nav">
                <span>Witaj, <?= htmlspecialchars($_SESSION['user']) ?>!</span>
                <a href="index.php" class="button">Strona główna</a>
                <a href="logout.php" class="button">Wyloguj się</a>
            </nav>
        </div>
    </header>

    <main>
        <section class="admin-menu">
            <h2>Menu administracyjne</h2>
            <div class="admin-buttons">
                <a href="admin_add_movie.php" class="admin-button">
                    <span class="icon">📽️</span>
                    <span>Dodaj nowy film</span>
                </a>
                <a href="admin_movies.php" class="admin-button">
                    <span class="icon">🎬</span>
                    <span>Przegląd filmów</span>
                </a>
                <a href="admin_genres.php" class="admin-button">
                    <span class="icon">🏷️</span>
                    <span>Zarządzaj gatunkami</span>
                </a>
                <a href="admin_users.php" class="admin-button">
                    <span class="icon">👥</span>
                    <span>Zarządzanie użytkownikami</span>
                </a>
            </div>
        </section>
    </main>
</body>
</html>
