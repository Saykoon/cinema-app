<?php
session_start();
require_once __DIR__ . '/config/db.php';

// 1) Redirect unauthenticated users
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Handle review deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_review'])) {
    $review_id = (int)$_POST['review_id'];
    
    // Delete if user owns the review or is admin
    $stmt = $pdo->prepare('
        DELETE FROM reviews 
        WHERE id = ? AND (user_id = ? OR ? = "admin")
    ');
    $stmt->execute([$review_id, $_SESSION['user_id'], $_SESSION['role'] ?? '']);
    
    if ($stmt->rowCount() > 0) {
        $success = 'Recenzja została usunięta.';
    }
}

// 2) Get movie ID from GET
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id < 1) {
    die('Nieprawidłowe ID filmu.');
}

// 3) Fetch movie record from database
$stmt = $pdo->prepare("
    SELECT m.*, GROUP_CONCAT(g.name SEPARATOR ', ') as genre_names
    FROM movies m
    LEFT JOIN movie_genres mg ON m.id = mg.movie_id
    LEFT JOIN genres g ON mg.genre_id = g.id
    WHERE m.id = :id
    GROUP BY m.id
");
$stmt->execute([':id' => $id]);
$movie = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$movie) {
    die('Film nie został znaleziony.');
}

$errors = [];
$success = '';

// 5) Handle adding a new review
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_review'])) {
    $rating = isset($_POST['rating']) ? (int)$_POST['rating'] : 0;
    $comment = trim($_POST['comment'] ?? '');
    
    // Validate input
    if ($rating < 1 || $rating > 10) {
        $errors[] = 'Ocena musi być w zakresie od 1 do 10.';
    }
    
    if (strlen($comment) < 10) {
        $errors[] = 'Recenzja musi zawierać co najmniej 10 znaków.';
    }
    
    // Check if the user has already reviewed this movie
    if (empty($errors)) {
        $stmt = $pdo->prepare('
            SELECT id FROM reviews 
            WHERE user_id = :user_id AND movie_id = :movie_id
        ');
        $stmt->execute([
            ':user_id' => $_SESSION['user_id'],
            ':movie_id' => $id
        ]);
        
        if ($stmt->fetch()) {
            $errors[] = 'Już dodałeś recenzję tego filmu. Możesz ją edytować w swoim profilu.';
        }
    }
    
    // Insert review into database
    if (empty($errors)) {
        $stmt = $pdo->prepare('
            INSERT INTO reviews (movie_id, user_id, rating, comment, created_at)
            VALUES (:movie_id, :user_id, :rating, :comment, NOW())
        ');
        
        $stmt->execute([
            ':movie_id' => $id,
            ':user_id' => $_SESSION['user_id'],
            ':rating' => $rating,
            ':comment' => $comment
        ]);
        
        $success = 'Twoja recenzja została dodana pomyślnie.';
    }
}

// 6) Pobierz recenzje dla tego filmu
$reviews = $pdo->prepare('
    SELECT r.id, r.rating, r.comment, r.created_at, 
           u.username, u.id AS user_id
    FROM reviews r
    JOIN users u ON r.user_id = u.id
    WHERE r.movie_id = :movie_id
    ORDER BY r.created_at DESC
');
$reviews->execute([':movie_id' => $id]);
$movieReviews = $reviews->fetchAll(PDO::FETCH_ASSOC);

// 7) Check if the logged-in user has already reviewed this movie
$userHasReview = false;
$stmt = $pdo->prepare('
    SELECT id FROM reviews 
    WHERE user_id = :user_id AND movie_id = :movie_id
');
$stmt->execute([
    ':user_id' => $_SESSION['user_id'],
    ':movie_id' => $id
]);
if ($stmt->fetch()) {
    $userHasReview = true;
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= htmlspecialchars($movie['title']) ?> – Moje Kino</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body class="movie-page">

  <!-- HEADER -->
  <header>
    <div class="header-container">
      <h1>Moje Kino</h1>
      <nav class="user-nav">
        <span>Witaj, <?= htmlspecialchars($_SESSION['user']) ?>!</span>
        <a href="profile.php" class="button">Mój Profil</a>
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
    <a href="movies.php" class="active">Filmy</a>
    <a href="reviews.php">Recenzje</a>
  </nav>

  <main>
    <div class="movie-container">

      <!-- KARTA FILMU: plakat + meta -->
      <div class="movie-detail-box">
        <div class="movie-poster">
          <img
            src="images/<?= htmlspecialchars($movie['img']) ?>"
            alt="<?= htmlspecialchars($movie['title']) ?>"
          >
        </div>
        <div class="movie-info">
          <h2>
            <?= htmlspecialchars($movie['title']) ?>
            (<?= (int)$movie['year'] ?>)
          </h2>
          <ul class="movie-meta">
            <li><strong>Gatunek:</strong> <?= htmlspecialchars($movie['genre_names'] ?: '—') ?></li>
            <li><strong>Kraj:</strong>    <?= htmlspecialchars($movie['country'] ?? '—') ?></li>
            <li><strong>Typ:</strong>     <?= htmlspecialchars($movie['type'] ?? '—') ?></li>
          </ul>
        </div>
      </div>

      <!-- OPIS FILMU -->
      <div class="movie-description-box">
        <p>
          <?= nl2br(htmlspecialchars($movie['description'] ?? 'Brak opisu.')) ?>
        </p>
      </div>

      <!-- TRAILER (jeśli jest) -->
      <?php if (!empty($movie['trailer_url'])): ?>
        <div class="movie-trailer">
          <div class="iframe-container">
            <iframe
              src="<?= htmlspecialchars($movie['trailer_url']) ?>"
              frameborder="0"
              allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
              allowfullscreen
            ></iframe>
          </div>
        </div>
      <?php endif; ?>

      <!-- SEKCJA RECENZJI -->
      <div class="movie-reviews">
        <h3>Recenzje filmu</h3>
        
        <?php if ($success): ?>
          <p class="success"><?= htmlspecialchars($success) ?></p>
        <?php endif; ?>
        
        <?php if ($errors): ?>
          <ul class="errors">
            <?php foreach ($errors as $e): ?>
              <li><?= htmlspecialchars($e) ?></li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
        
        <!-- Formularz dodawania recenzji -->
        <?php if (!$userHasReview): ?>
          <div class="add-review-box">
            <h4>Dodaj swoją recenzję</h4>
            <form method="post" class="review-form">
              <div class="form-group">
                <label for="rating">Ocena (1-10):</label>
                <div class="rating-input">
                  <?php for ($i = 1; $i <= 10; $i++): ?>
                    <input type="radio" name="rating" id="rating-<?= $i ?>" value="<?= $i ?>" required>
                    <label for="rating-<?= $i ?>"><?= $i ?></label>
                  <?php endfor; ?>
                </div>
              </div>
              
              <div class="form-group">
                <label for="comment">Twoja recenzja:</label>
                <textarea name="comment" id="comment" rows="4" required></textarea>
              </div>
              
              <button type="submit" name="add_review" class="button">Dodaj recenzję</button>
            </form>
          </div>
        <?php else: ?>
          <p class="already-reviewed">Już dodałeś recenzję tego filmu.</p>
        <?php endif; ?>
        
        <!-- Lista recenzji -->
        <div class="reviews-list">
          <?php if (empty($movieReviews)): ?>
            <p class="no-reviews">Ten film nie ma jeszcze recenzji. Bądź pierwszy!</p>
          <?php else: ?>
            <?php foreach ($movieReviews as $review): ?>
              <div class="review-card">
                <div class="review-header">
                  <div class="review-rating">
                    <span class="rating-value"><?= (int)$review['rating'] ?>/10</span>
                    <div class="rating-stars">
                      <?php 
                      $fullStars = min(5, floor($review['rating'] / 2));
                      $halfStar = ($review['rating'] / 2) - $fullStars >= 0.5;
                      $emptyStars = 5 - $fullStars - ($halfStar ? 1 : 0);
                      
                      // Full stars
                      for ($i = 0; $i < $fullStars; $i++) echo '★';
                      // Half star
                      if ($halfStar) echo '☆';
                      // Puste gwiazdki
                      for ($i = 0; $i < $emptyStars; $i++) echo '☆';
                      ?>
                    </div>
                  </div>
                  <p class="review-author">
                    <strong><?= htmlspecialchars($review['username']) ?></strong>
                    <span class="review-date">
                      <?= date('d.m.Y H:i', strtotime($review['created_at'])) ?>
                    </span>
                  </p>
                </div>
                <div class="review-content">
                  <?= nl2br(htmlspecialchars($review['comment'])) ?>
                </div>
                <?php if (($review['user_id'] === $_SESSION['user_id']) || ($_SESSION['role'] ?? '') === 'admin'): ?>
                    <div class="review-actions">
                        <form method="post">
                            <input type="hidden" name="review_id" value="<?= $review['id'] ?>">
                            <button type="submit" name="delete_review" class="button delete-button"
                                    onclick="return confirm('Czy na pewno chcesz usunąć tę recenzję?')">
                                Usuń recenzję
                            </button>
                        </form>
                    </div>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>

    </div>
  </main>

</body>
</html>