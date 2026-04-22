<?php
session_start();
require_once __DIR__ . '/config/db.php';

// 1) Przekieruj niezalogowanych
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// 2) Build list of unique countries (individual values)
$allCountriesCsv = $pdo
    ->query('SELECT country FROM movies')
    ->fetchAll(PDO::FETCH_COLUMN);

$countrySet = [];
foreach ($allCountriesCsv as $csv) {
    foreach (array_map('trim', explode(',', $csv)) as $c) {
        if ($c !== '') {
            $countrySet[$c] = true;
        }
    }
}
$availableCountries = array_keys($countrySet);
sort($availableCountries);

// 3) Fetch available genres from database
$availableGenres = $pdo->query('SELECT id, name FROM genres ORDER BY name')
    ->fetchAll(PDO::FETCH_ASSOC);

// 4) Lata i typy
$availableYears = $pdo
    ->query('SELECT DISTINCT year FROM movies ORDER BY year DESC')
    ->fetchAll(PDO::FETCH_COLUMN);

$availableTypes = $pdo
    ->query('SELECT DISTINCT type FROM movies ORDER BY type')
    ->fetchAll(PDO::FETCH_COLUMN);

// 5) Odczytaj GET
$selectedGenre   = $_GET['genre']   ?? '';
$selectedYear    = $_GET['year']    ?? '';
$selectedCountry = $_GET['country'] ?? '';
$selectedType    = $_GET['type']    ?? '';

// 6) Buduj WHERE
$where  = [];
$params = [];

if ($selectedGenre !== '') {
    $where[] = "EXISTS (
        SELECT 1 FROM movie_genres mg 
        WHERE mg.movie_id = m.id 
        AND mg.genre_id = :genre_id
    )";
    $params[':genre_id'] = (int)$selectedGenre;
}
if ($selectedYear !== '') {
    $where[]             = 'year = :year';
    $params[':year']     = (int)$selectedYear;
}
if ($selectedCountry !== '') {
    $where[]                  = 'country LIKE :countryFilter';
    $params[':countryFilter'] = '%'.$selectedCountry.'%';
}
if ($selectedType !== '') {
    $where[]            = 'type = :type';
    $params[':type']    = $selectedType;
}

// 7) Wykonaj zapytanie
$sql = "
    SELECT m.id, m.title, m.img, m.description, m.year, m.country, m.type, m.trailer_url, m.created_at,
           GROUP_CONCAT(g.name SEPARATOR ', ') as genre_names
    FROM movies m
    LEFT JOIN movie_genres mg ON m.id = mg.movie_id
    LEFT JOIN genres g ON mg.genre_id = g.id
";
if ($where) {
    $sql .= " WHERE " . implode(' AND ', $where);
}
$sql .= " GROUP BY m.id ORDER BY m.created_at DESC";

$stmt   = $pdo->prepare($sql);
$stmt->execute($params);
$movies = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Filmy – Moje Kino</title>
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
    <a href="movies.php" class="active">Filmy</a>
    <a href="reviews.php">Recenzje</a>
  </nav>

  <main>
    <div class="movies-container">
      <!-- SIDEBAR: FILTRY -->
      <aside class="filter">
        <h3>Filtruj filmy</h3>
        <form method="get" action="movies.php">
          <label>
            Gatunek:
            <select name="genre">
              <option value="">Wszystkie</option>
              <?php foreach ($availableGenres as $genre): ?>
                <option value="<?= $genre['id'] ?>" 
                        <?= $selectedGenre == $genre['id'] ? 'selected' : '' ?>>
                  <?= htmlspecialchars($genre['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </label>

          <label>
            Rok:
            <select name="year">
              <option value="">Wszystkie</option>
              <?php foreach ($availableYears as $y): ?>
                <option value="<?= (int)$y ?>" <?= (string)$y === $selectedYear ? 'selected' : '' ?>>
                  <?= (int)$y ?>
                </option>
              <?php endforeach; ?>
            </select>
          </label>

          <label>
            Państwo:
            <select name="country">
              <option value="">Wszystkie</option>
              <?php foreach ($availableCountries as $c): ?>
                <option value="<?= htmlspecialchars($c) ?>" <?= $c === $selectedCountry ? 'selected' : '' ?>>
                  <?= htmlspecialchars($c) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </label>

          <label>
            Typ:
            <select name="type">
              <option value="">Wszystkie</option>
              <?php foreach ($availableTypes as $t): ?>
                <option value="<?= htmlspecialchars($t) ?>" <?= $t === $selectedType ? 'selected' : '' ?>>
                  <?= htmlspecialchars($t) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </label>

          <button type="submit">Filtruj</button>
        </form>
      </aside>

      <!-- SEKCJA LISTY FILMÓW -->
      <section class="movie-list">
        <?php if (empty($movies)): ?>
          <p>Brak filmów dla wybranych kryteriów.</p>
        <?php else: ?>
          <?php foreach ($movies as $movie): ?>
            <div class="movie-card">
              <div class="movie-thumb">
                <a href="movie.php?id=<?= (int)$movie['id'] ?>">
                  <img
                    src="images/<?= htmlspecialchars($movie['img']) ?>"
                    alt="<?= htmlspecialchars($movie['title']) ?>">
                </a>
              </div>
              <div class="movie-info">
                <h2>
                  <a href="movie.php?id=<?= (int)$movie['id'] ?>">
                    <?= htmlspecialchars($movie['title']) ?>
                  </a>
                </h2>
                <ul class="movie-meta">
                  <li><strong>Gatunek:</strong> <?= htmlspecialchars($movie['genre_names'] ?: '—') ?></li>
                  <li><strong>Rok:</strong>     <?= (int)$movie['year'] ?></li>
                  <li><strong>Kraj:</strong>    <?= htmlspecialchars($movie['country']) ?></li>
                  <li><strong>Typ:</strong>     <?= htmlspecialchars($movie['type']) ?></li>
                </ul>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </section>
    </div>
  </main>
</body>
</html>
