<?php
session_start();
require_once __DIR__ . '/config/db.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit;
}

$errors = [];
$success = '';

// Handle adding a new genre
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_genre'])) {
        $name = trim($_POST['name'] ?? '');
        
        if (empty($name)) {
            $errors[] = 'Nazwa gatunku jest wymagana.';
        } else {
            try {
                $stmt = $pdo->prepare('INSERT INTO genres (name) VALUES (?)');
                $stmt->execute([$name]);
                $success = 'Gatunek został dodany pomyślnie.';
            } catch (PDOException $e) {
                if ($e->getCode() == 23000) { // Duplicate entry
                    $errors[] = 'Ten gatunek już istnieje.';
                } else {
                    $errors[] = 'Wystąpił błąd podczas dodawania gatunku.';
                }
            }
        }
    }
    
    // Handle deleting a genre
    if (isset($_POST['delete_genre'])) {
        $id = (int)$_POST['genre_id'];
        try {
            $stmt = $pdo->prepare('DELETE FROM genres WHERE id = ?');
            $stmt->execute([$id]);
            $success = 'Gatunek został usunięty.';
        } catch (PDOException $e) {
            $errors[] = 'Nie można usunąć tego gatunku, ponieważ jest używany przez filmy.';
        }
    }
}

// Fetch all genres
$genres = $pdo->query('SELECT * FROM genres ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Zarządzanie gatunkami - Panel Admina</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header>
        <div class="header-container">
            <h1>Zarządzanie gatunkami</h1>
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
            <h2>Dodaj nowy gatunek</h2>
            <form method="post">
                <label class="full-width">
                    Nazwa gatunku:
                    <input type="text" name="name" required>
                </label>
                <button type="submit" name="add_genre">Dodaj gatunek</button>
            </form>
        </section>

        <section class="admin-list">
            <h2>Lista gatunków</h2>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nazwa</th>
                        <th>Akcje</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($genres as $genre): ?>
                        <tr>
                            <td><?= (int)$genre['id'] ?></td>
                            <td><?= htmlspecialchars($genre['name']) ?></td>
                            <td>
                                <form method="post">
                                    <input type="hidden" name="genre_id" value="<?= $genre['id'] ?>">
                                    <button type="submit" name="delete_genre" 
                                            class="button delete-button"
                                            onclick="return confirm('Czy na pewno chcesz usunąć ten gatunek?')">
                                        Usuń gatunek
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    </main>
</body>
</html>
