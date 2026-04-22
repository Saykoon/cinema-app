<?php
session_start();
require_once __DIR__ . '/config/db.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit;
}

$errors = [];
$success = '';

// Fetch genres from database
$stmt = $pdo->query('SELECT id, name FROM genres ORDER BY name');
$availableGenres = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch movie data for editing
$movieId = (int)($_GET['id'] ?? 0);
if ($movieId < 1) {
    header('Location: admin.php');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM movies WHERE id = ?');
$stmt->execute([$movieId]);
$movie = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$movie) {
    header('Location: admin.php');
    exit;
}

// Handle edit form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_movie'])) {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $genres = $_POST['genre'] ?? [];
    $year = (int)($_POST['year'] ?? 0);
    $country = trim($_POST['country'] ?? '');
    $type = trim($_POST['type'] ?? '');

    // Validate input
    if ($title === '') $errors[] = 'Tytuł jest wymagany.';
    if (empty($genres)) $errors[] = 'Wybierz przynajmniej jeden gatunek.';

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            
            // Update movie record
            $stmt = $pdo->prepare("
                UPDATE movies SET 
                    title = :title,
                    description = :description,
                    year = :year,
                    country = :country,
                    type = :type,
                    trailer_url = :trailer_url
                WHERE id = :id
            ");
            
            $stmt->execute([
                ':id' => $movieId,
                ':title' => $title,
                ':description' => $description,
                ':year' => $year,
                ':country' => $country,
                ':type' => $type,
                ':trailer_url' => trim($_POST['trailer_url'] ?? '')
            ]);
            
            // Remove old genres
            $stmt = $pdo->prepare("DELETE FROM movie_genres WHERE movie_id = ?");
            $stmt->execute([$movieId]);
            
            // Insert new genres
            $stmt = $pdo->prepare("INSERT INTO movie_genres (movie_id, genre_id) VALUES (?, ?)");
            foreach ($_POST['genre'] as $genreId) {
                $stmt->execute([$movieId, $genreId]);
            }
            
            $pdo->commit();
            $success = 'Film został zaktualizowany.';
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Wystąpił błąd podczas aktualizacji filmu: ' . $e->getMessage();
        }
    }
}

// Pobierz aktualne gatunki filmu
$stmt = $pdo->prepare("
    SELECT genre_id 
    FROM movie_genres 
    WHERE movie_id = ?
");
$stmt->execute([$movieId]);
$currentGenres = $stmt->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Edycja filmu – Panel Admina</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header>
        <div class="header-container">
            <h1>Edycja filmu</h1>
            <nav class="user-nav">
                <a href="admin_movies.php" class="button">Powrót do listy</a>
                <a href="logout.php" class="button">Wyloguj się</a>
            </nav>
        </div>
    </header>

    <main>
        <?php if ($success): ?>
            <p class="success"><?= htmlspecialchars($success) ?></p>
        <?php endif; ?>
        <?php if ($errors): ?>
            <ul class="errors">
                <?php foreach ($errors as $err): ?>
                    <li><?= htmlspecialchars($err) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <section class="admin-form">
            <h2>Edytuj film</h2>
            <form method="post" enctype="multipart/form-data">
                <label class="full-width">
                    Tytuł:
                    <input type="text" name="title" value="<?= htmlspecialchars($movie['title']) ?>" required>
                </label>

                <label class="full-width">
                    Plakat:
                    <input type="file" name="img" accept="image/*">
                    <small>Zostaw puste aby zachować obecny plakat</small>
                </label>

                <label class="full-width">
                    Trailer (URL YouTube embed):<br>
                    <input type="text" name="trailer_url" value="<?= htmlspecialchars($movie['trailer_url'] ?? '') ?>"
                           placeholder="https://www.youtube.com/embed/VIDEO_ID">
                </label>

                <label class="full-width">
                    Opis:
                    <textarea name="description"><?= htmlspecialchars($movie['description']) ?></textarea>
                </label>

                <label>
                    Rok:
                    <input type="number" name="year" min="1900" max="<?= date('Y') ?>" 
                           value="<?= (int)$movie['year'] ?>">
                </label>

                <label>
                    Państwo:
                    <input type="text" name="country" value="<?= htmlspecialchars($movie['country']) ?>">
                </label>

                <label>
                    Typ:
                    <input type="text" name="type" value="<?= htmlspecialchars($movie['type']) ?>">
                </label>

                <div class="form-group full-width">
                    <label>Gatunki:</label>
                    <div class="custom-dropdown">
                        <div class="dropdown-header">Wybierz gatunki</div>
                        <div class="dropdown-content">
                            <?php foreach ($availableGenres as $genre): ?>
                                <label class="checkbox-option">
                                    <input type="checkbox" 
                                           name="genre[]" 
                                           value="<?= $genre['id'] ?>"
                                           <?= in_array($genre['id'], $currentGenres) ? 'checked' : '' ?>>
                                    <?= htmlspecialchars($genre['name']) ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <button type="submit" name="edit_movie">Zapisz zmiany</button>
            </form>
        </section>
    </main>
</body>
</html>
