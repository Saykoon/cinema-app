<?php
session_start();
require_once 'config/db.php';
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Moje Kino</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <!-- HEADER -->
    <header>
        <div class="header-container">
            <h1>Moje Kino</h1>
            <nav class="user-nav">
                <?php if (isset($_SESSION['user'])): ?>
                    <span>Witaj, <?= htmlspecialchars($_SESSION['user']) ?>!</span>
                    <a href="profile.php" class="button">Mój Profil</a>
                    <a href="logout.php" class="button">Wyloguj się</a>
                    <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
                        <a href="admin.php" class="button">Panel Admina</a>
                    <?php endif; ?>
                <?php else: ?>
                    <a href="login.php" class="button">Zaloguj się</a>
                    <a href="register.php" class="button">Zarejestruj się</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <!-- GŁÓWNA NAWIGACJA -->
    <nav class="main-nav">
        <a href="index.php" class="active">Strona główna</a>
        <a href="movies.php">Filmy</a>
        <a href="reviews.php">Recenzje</a>
    </nav>

    <!-- TREŚĆ GŁÓWNA -->
    <main>
        <!-- Sekcja Hero -->
        <section id="hero">
            <h2>Najlepsze filmy w jednym miejscu!</h2>
            <p>Przeglądaj repertuar i czytaj recenzje.</p>
        </section>

        <!-- Miniatury filmów na stronie głównej -->
        <section class="movie-list home" id="movieList">
            <?php
            // Fetch 10 most recently added movies
            $stmt = $pdo->query("
                SELECT id, title, img
                FROM movies
                ORDER BY created_at DESC
                LIMIT 10
            ");
            while ($movie = $stmt->fetch(PDO::FETCH_ASSOC)):
            ?>
                <div class="home-movie-card">
                    <a href="movie.php?id=<?= (int)$movie['id'] ?>">
                        <img
                          src="images/<?= htmlspecialchars($movie['img']) ?>"
                          alt="<?= htmlspecialchars($movie['title']) ?>"
                        >
                        <span class="movie-title text-center"><?= htmlspecialchars($movie['title']) ?></span>
                    </a>
                </div>
            <?php endwhile; ?>
        </section>
    </main>

    <script src="js/script.js"></script>
</body>
</html>
