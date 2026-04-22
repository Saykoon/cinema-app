<?php
session_start();
require_once __DIR__ . '/config/db.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit;
}

$movieId = (int)($_GET['id'] ?? 0);
if ($movieId < 1) {
    header('Location: admin_movies.php');
    exit;
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare('SELECT img FROM movies WHERE id = ?');
    $stmt->execute([$movieId]);
    $movie = $stmt->fetch();

    if ($movie) {

        $stmt = $pdo->prepare('DELETE FROM reviews WHERE movie_id = ?');
        $stmt->execute([$movieId]);

        $stmt = $pdo->prepare('DELETE FROM movie_genres WHERE movie_id = ?');
        $stmt->execute([$movieId]);

        $stmt = $pdo->prepare('DELETE FROM movie_views WHERE movie_id = ?');
        $stmt->execute([$movieId]);

        $stmt = $pdo->prepare('DELETE FROM movies WHERE id = ?');
        $stmt->execute([$movieId]);

        if ($movie['img']) {
            $posterPath = __DIR__ . '/images/' . $movie['img'];
            if (file_exists($posterPath)) {
                unlink($posterPath);
            }
        }

        $pdo->commit();
        $_SESSION['success'] = 'Film został usunięty.';
    }
} catch (Exception $e) {
    $pdo->rollBack();
    $_SESSION['error'] = 'Wystąpił błąd podczas usuwania filmu.';
}

header('Location: admin_movies.php');
exit;
