<?php
session_start();
require_once __DIR__ . '/config/db.php';

$errors = [];
$success = '';

// Handle registration form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username   = trim($_POST['username'] ?? '');
    $password   = $_POST['password'] ?? '';
    $password2  = $_POST['password2'] ?? '';

    // Validate input
    if ($username === '') {
        $errors[] = 'Nazwa użytkownika jest wymagana.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Hasło musi mieć przynajmniej 6 znaków.';
    }
    if ($password !== $password2) {
        $errors[] = 'Hasła nie są identyczne.';
    }

    // Check if username is already taken
    if (empty($errors)) {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ?');
        $stmt->execute([$username]);
        
        if ($stmt->fetch()) {
            $errors[] = 'Użytkownik o takiej nazwie już istnieje.';
        }
    }

    // Insert new user into database
    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('
            INSERT INTO users (username, password, role, created_at)
            VALUES (:username, :password, "user", NOW())
        ');
        $stmt->execute([
            ':username' => $username,
            ':password' => $hash
        ]);
        $success = 'Rejestracja zakończona pomyślnie. Możesz się teraz zalogować.';
    }
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Rejestracja – Moje Kino</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <!-- HEADER -->
  <header>
    <div class="header-container">
      <h1>Moje Kino</h1>
      <nav class="user-nav">
        <a href="login.php" class="button">Zaloguj się</a>
      </nav>
    </div>
  </header>

  <!-- MAIN NAV -->
  <nav class="main-nav">
    <a href="index.php">Strona główna</a>
    <a href="movies.php">Filmy</a>
    <a href="reviews.php">Recenzje</a>
  </nav>

  <!-- FORMULARZ REJESTRACJI -->
  <main>
    <section class="admin-form">
      <h2>Rejestracja</h2>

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

      <form method="post">
        <label class="full-width">
          Nazwa użytkownika:
          <input type="text" name="username" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required>
        </label>

        <label class="full-width">
          Hasło:
          <input type="password" name="password" required>
        </label>

        <label class="full-width">
          Powtórz hasło:
          <input type="password" name="password2" required>
        </label>

        <button type="submit">Zarejestruj się</button>
      </form>
    </section>
  </main>
</body>
</html>
