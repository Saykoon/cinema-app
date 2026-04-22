<?php
session_start();
require_once __DIR__ . '/config/db.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit;
}

// Pobierz filmy z gatunkami
$movies = $pdo->query("
    SELECT m.*, GROUP_CONCAT(g.name SEPARATOR ', ') as genre_names
    FROM movies m
    LEFT JOIN movie_genres mg ON m.id = mg.movie_id
    LEFT JOIN genres g ON mg.genre_id = g.id
    GROUP BY m.id
    ORDER BY m.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>Lista filmów - Panel Admina</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header>
        <div class="header-container">
            <h1>Lista filmów</h1>
            <nav class="user-nav">
                <a href="admin.php" class="button">Powrót do panelu</a>
                <a href="logout.php" class="button">Wyloguj się</a>
            </nav>
        </div>
    </header>

    <main>
        <section class="admin-list">
            <h2>Istniejące filmy</h2>
            <table>
                <thead>
                    <tr>
                        <th>Tytuł</th>
                        <th>Gatunek</th>
                        <th>Data dodania</th>
                        <th>Akcje</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($movies as $movie): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($movie['title']); ?></td>
                            <td><?php echo htmlspecialchars($movie['genre_names']); ?></td>
                            <td><?php echo htmlspecialchars($movie['created_at']); ?></td>
                            <td>
                                <a href="admin_edit.php?id=<?= (int)$movie['id'] ?>">Edytuj</a> |
                                <a href="admin_delete_movie.php?id=<?= (int)$movie['id'] ?>"
                                   onclick="return confirm('Na pewno usunąć ten film?')"
                                   class="delete-link">Usuń</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    </main>
</body>
</html>
