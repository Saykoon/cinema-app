<?php
session_start();
require_once __DIR__ . '/config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Handle review deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_review'])) {
    $review_id = (int)$_POST['review_id'];
    
    $stmt = $pdo->prepare('DELETE FROM reviews WHERE id = ? AND user_id = ?');
    $stmt->execute([$review_id, $_SESSION['user_id']]);
    
    if ($stmt->rowCount() > 0) {
        $success = 'Recenzja została usunięta.';
    }
}

$errors = [];
$success = '';

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $old_password = $_POST['old_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (strlen($new_password) < 6) {
        $errors[] = 'Nowe hasło musi mieć minimum 6 znaków.';
    } elseif ($new_password !== $confirm_password) {
        $errors[] = 'Hasła nie są identyczne.';
    } else {
        $stmt = $pdo->prepare('SELECT password FROM users WHERE id = ?');
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();

        if (password_verify($old_password, $user['password'])) {
            $stmt = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
            $stmt->execute([
                password_hash($new_password, PASSWORD_DEFAULT),
                $_SESSION['user_id']
            ]);
            $success = 'Hasło zostało zmienione.';
        } else {
            $errors[] = 'Obecne hasło jest nieprawidłowe.';
        }
    }
}

// Fetch user's reviews
$stmt = $pdo->prepare('
    SELECT r.*, m.title as movie_title, m.year, m.img
    FROM reviews r
    JOIN movies m ON r.movie_id = m.id
    WHERE r.user_id = ?
    ORDER BY r.created_at DESC
');
$stmt->execute([$_SESSION['user_id']]);
$user_reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Mój Profil – Moje Kino</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <!-- HEADER -->
    <header>
        <div class="header-container">
            <h1>Moje Kino</h1>
            <nav class="user-nav">
                <span>Witaj, <?= htmlspecialchars($_SESSION['user']) ?>!</span>
                <a href="profile.php" class="button active">Mój Profil</a>
                <a href="logout.php" class="button">Wyloguj się</a>
                <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
                    <a href="admin.php" class="button">Panel Admina</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <!-- GŁÓWNA NAWIGACJA -->
    <nav class="main-nav">
        <a href="index.php">Strona główna</a>
        <a href="movies.php">Filmy</a>
        <a href="reviews.php">Recenzje</a>
    </nav>

    <main class="profile-container">
        <section class="user-info">
            <h2>Mój Profil</h2>
            <p>Login: <?= htmlspecialchars($_SESSION['user']) ?></p>
            
            <!-- Formularz zmiany hasła -->
            <div class="password-change">
                <h3>Zmień hasło</h3>
                <?php if ($success): ?>
                    <p class="success"><?= htmlspecialchars($success) ?></p>
                <?php endif; ?>
                
                <?php if ($errors): ?>
                    <ul class="errors">
                        <?php foreach ($errors as $error): ?>
                            <li><?= htmlspecialchars($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <form method="post" class="password-form">
                    <div class="form-group">
                        <label for="old_password">Obecne hasło:</label>
                        <input type="password" name="old_password" id="old_password" required>
                    </div>
                    <div class="form-group">
                        <label for="new_password">Nowe hasło:</label>
                        <input type="password" name="new_password" id="new_password" required>
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Potwierdź nowe hasło:</label>
                        <input type="password" name="confirm_password" id="confirm_password" required>
                    </div>
                    <button type="submit" name="change_password" class="button">Zmień hasło</button>
                </form>
            </div>
        </section>

        <section class="user-reviews">
            <h2>Moje recenzje</h2>
            <?php if (empty($user_reviews)): ?>
                <p>Nie dodałeś jeszcze żadnych recenzji.</p>
            <?php else: ?>
                <?php foreach ($user_reviews as $review): ?>
                    <div class="review-card">
                        <div class="review-meta">
                            <div class="review-movie">
                                <img src="images/<?= htmlspecialchars($review['img']) ?>" 
                                     alt="<?= htmlspecialchars($review['movie_title']) ?>">
                                <h3><?= htmlspecialchars($review['movie_title']) ?></h3>
                            </div>
                            <div class="review-info">
                                <div class="review-rating">
                                    <span class="rating-value"><?= (int)$review['rating'] ?>/10</span>
                                    <div class="rating-stars">
                                        <?php 
                                        $fullStars = min(5, floor($review['rating'] / 2));
                                        $halfStar = ($review['rating'] / 2) - $fullStars >= 0.5;
                                        $emptyStars = 5 - $fullStars - ($halfStar ? 1 : 0);
                                        
                                        for ($i = 0; $i < $fullStars; $i++) echo '★';
                                        if ($halfStar) echo '☆';
                                        for ($i = 0; $i < $emptyStars; $i++) echo '☆';
                                        ?>
                                    </div>
                                </div>
                                <p class="review-date">
                                    <?= date('d.m.Y H:i', strtotime($review['created_at'])) ?>
                                </p>
                            </div>
                        </div>
                        <div class="review-content">
                            <?= nl2br(htmlspecialchars($review['comment'])) ?>
                        </div>
                        <div class="review-actions">
                            <form method="post">
                                <input type="hidden" name="review_id" value="<?= $review['id'] ?>">
                                <button type="submit" name="delete_review" class="button delete-button"
                                        onclick="return confirm('Czy na pewno chcesz usunąć tę recenzję?')">
                                    Usuń recenzję
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
