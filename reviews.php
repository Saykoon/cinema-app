<?php
session_start();
require_once __DIR__ . '/config/db.php';

// 1) Redirect unauthenticated users
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$errors = [];
$success = '';

// Handle review deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_review'])) {
    $review_id = (int)$_POST['review_id'];
    
    // Verify the user is allowed to delete this review
    $stmt = $pdo->prepare('SELECT user_id FROM reviews WHERE id = :review_id');
    $stmt->execute([':review_id' => $review_id]);
    $review = $stmt->fetch();
    
    if ($review && ($review['user_id'] === $_SESSION['user_id'] || $_SESSION['role'] === 'admin')) {
        $stmt = $pdo->prepare('DELETE FROM reviews WHERE id = :review_id');
        $stmt->execute([':review_id' => $review_id]);
        $success = 'Recenzja została usunięta.';
    }
}

// 2) Handle adding a new review
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_review'])) {
    $movie_id = isset($_POST['movie_id']) ? (int)$_POST['movie_id'] : 0;
    $rating = isset($_POST['rating']) ? (int)$_POST['rating'] : 0;
    $comment = trim($_POST['comment'] ?? '');
    
    // Validate input
    if ($movie_id <= 0) {
        $errors[] = 'Wybierz film.';
    }
    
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
            ':movie_id' => $movie_id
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
            ':movie_id' => $movie_id,
            ':user_id' => $_SESSION['user_id'],
            ':rating' => $rating,
            ':comment' => $comment
        ]);
        
        $success = 'Twoja recenzja została dodana pomyślnie.';
    }
}

// 3) Pobierz wszystkie filmy do wyboru w formularzu
$movies = $pdo->query('
    SELECT id, title, year 
    FROM movies 
    ORDER BY title ASC
')->fetchAll(PDO::FETCH_ASSOC);

// 4) Fetch recent reviews with movie and user info
$reviews = $pdo->query('
    SELECT r.id, r.rating, r.comment, r.created_at, 
           m.id AS movie_id, m.title AS movie_title, m.img AS movie_img, 
           u.username, u.id AS user_id
    FROM reviews r
    JOIN movies m ON r.movie_id = m.id
    JOIN users u ON r.user_id = u.id
    ORDER BY r.created_at DESC
    LIMIT 20
')->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Recenzje – Moje Kino</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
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
    <a href="movies.php">Filmy</a>
    <a href="reviews.php" class="active">Recenzje</a>
  </nav>

  <main class="reviews-container">
    <!-- SEKCJA DODAWANIA RECENZJI -->
    <section class="add-review">
      <h2>Dodaj nową recenzję</h2>
      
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
      
      <form method="post" class="review-form">
        <div class="form-group">
          <label for="movie">Wybierz film:</label>
          <select name="movie_id" id="movie" required>
            <option value="">-- Wybierz film --</option>
            <?php foreach ($movies as $movie): ?>
              <option value="<?= (int)$movie['id'] ?>">
                <?= htmlspecialchars($movie['title']) ?> (<?= (int)$movie['year'] ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        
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
          <textarea name="comment" id="comment" rows="6" required></textarea>
        </div>
        
        <button type="submit" name="add_review" class="button">Dodaj recenzję</button>
      </form>
    </section>
    
    <!-- SEKCJA LISTY RECENZJI -->
    <section class="reviews-list">
      <h2>Ostatnie recenzje</h2>
      
      <?php if (empty($reviews)): ?>
        <p class="no-reviews">Nie ma jeszcze żadnych recenzji.</p>
      <?php else: ?>
        <?php foreach ($reviews as $review): ?>
          <div class="review-card">
            <div class="review-meta">
              <div class="review-movie">
                <a href="movie.php?id=<?= (int)$review['movie_id'] ?>">
                  <img src="images/<?= htmlspecialchars($review['movie_img']) ?>" alt="<?= htmlspecialchars($review['movie_title']) ?>">
                  <h3><?= htmlspecialchars($review['movie_title']) ?></h3>
                </a>
              </div>
              <div class="review-info">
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
                  Autor: <strong><?= htmlspecialchars($review['username']) ?></strong>
                </p>
                <p class="review-date">
                  <?= date('d.m.Y H:i', strtotime($review['created_at'])) ?>
                </p>
              </div>
            </div>
            <div class="review-content">
              <?= nl2br(htmlspecialchars($review['comment'])) ?>
            </div>
            <?php if ($_SESSION['user_id'] === $review['user_id'] || $_SESSION['role'] === 'admin'): ?>
              <form method="post" class="delete-review-form" style="margin-top: 10px;">
                <input type="hidden" name="review_id" value="<?= $review['id'] ?>">
                <button type="submit" name="delete_review" class="button delete-button" 
                        onclick="return confirm('Czy na pewno chcesz usunąć tę recenzję?')">
                  Usuń recenzję
                </button>
              </form>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </section>
  </main>
 </body>
</html>