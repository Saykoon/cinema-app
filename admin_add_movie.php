<?php
session_start();
require_once __DIR__ . '/config/db.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit;
}

$errors  = [];
$success = '';

// Fetch genres from database
$stmt = $pdo->query('SELECT id, name FROM genres ORDER BY name');
$availableGenres = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_movie'])) {
    // Validate input
    $title       = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $year        = trim($_POST['year'] ?? '');
    $country     = trim($_POST['country'] ?? '');
    $type        = trim($_POST['type'] ?? '');
    $trailerUrl  = trim($_POST['trailer_url'] ?? '');

    if (empty($title)) {
        $errors[] = 'Tytuł filmu jest wymagany.';
    }

    if (empty($year) || !preg_match('/^\d{4}$/', $year)) {
        $errors[] = 'Rok produkcji jest wymagany i musi mieć format YYYY.';
    }

    if (empty($country)) {
        $errors[] = 'Kraj produkcji jest wymagany.';
    }

    if (empty($type)) {
        $errors[] = 'Typ filmu jest wymagany.';
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            
            // upload plakatu
            $uploadDir = __DIR__ . '/images/';
            $filename  = basename($_FILES['img']['name']);
            $target    = $uploadDir . $filename;
            
            if (move_uploaded_file($_FILES['img']['tmp_name'], $target)) {
                $stmt = $pdo->prepare("
                    INSERT INTO movies (title, img, description, year, country, type, trailer_url, created_at)
                    VALUES (:title, :img, :description, :year, :country, :type, :trailer_url, NOW())
                ");
                
                $stmt->execute([
                    ':title' => $title,
                    ':img' => $filename,
                    ':description' => $description,
                    ':year' => $year,
                    ':country' => $country,
                    ':type' => $type,
                    ':trailer_url' => $trailerUrl
                ]);
                
                $movieId = $pdo->lastInsertId();
                
                // Dodaj gatunki
                $stmt = $pdo->prepare("INSERT INTO movie_genres (movie_id, genre_id) VALUES (?, ?)");
                foreach ($_POST['genre'] as $genreId) {
                    $stmt->execute([$movieId, $genreId]);
                }
                
                $pdo->commit();
                $success = 'Film dodany pomyślnie.';
            } else {
                $errors[] = 'Wystąpił błąd podczas przesyłania pliku.';
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Wystąpił błąd podczas dodawania filmu: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Dodaj film - Panel Admina</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header>
        <div class="header-container">
            <h1>Dodawanie nowego filmu</h1>
            <nav class="user-nav">
                <a href="admin.php" class="button">Powrót do panelu</a>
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
            <h2>Dodaj nowy film</h2>
            <form method="post" enctype="multipart/form-data">
                <label class="full-width">
                    Tytuł:
                    <input type="text" name="title" value="<?= htmlspecialchars($_POST['title'] ?? '') ?>" required>
                </label>

                <label class="full-width">
                    Plakat:
                    <input type="file" name="img" accept="image/*" required>
                </label>

                <label class="full-width">
                    Trailer (URL YouTube embed):<br>
                    <input type="text" name="trailer_url" value="<?= htmlspecialchars($_POST['trailer_url'] ?? '') ?>"
                           placeholder="https://www.youtube.com/embed/VIDEO_ID">
                </label>

                <label class="full-width">
                    Opis:
                    <textarea name="description"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                </label>

                <label>
                    Rok:
                    <input type="number" name="year" min="1900" max="<?= date('Y') ?>" 
                           value="<?= htmlspecialchars($_POST['year'] ?? '') ?>">
                </label>

                <label>
                    Państwo:
                    <input type="text" name="country" value="<?= htmlspecialchars($_POST['country'] ?? '') ?>">
                </label>

                <label>
                    Typ:
                    <input type="text" name="type" value="<?= htmlspecialchars($_POST['type'] ?? '') ?>">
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
                                           <?= in_array($genre['id'], $_POST['genre'] ?? []) ? 'checked' : '' ?>>
                                    <?= htmlspecialchars($genre['name']) ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <button type="submit" name="add_movie">Dodaj film</button>
            </form>
        </section>
    </main>
</body>
</html>
