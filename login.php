<?php
session_start();
require_once __DIR__ . '/config/db.php';

$errors = [];

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password']     ?? '';

    if ($username === '' || $password === '') {
        $errors[] = 'Wszystkie pola są wymagane.';
    } else {
        // Fetch user by username
        $stmt = $pdo->prepare('SELECT id, username, password, role FROM users WHERE username = :username');
        $stmt->execute([':username' => $username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || !password_verify($password, $user['password'])) {
            $errors[] = 'Nieprawidłowa nazwa użytkownika lub hasło.';
        } else {
            // Store user data in session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user']    = $user['username'];
            $_SESSION['role']    = $user['role'];
            header('Location: index.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Logowanie – Moje Kino</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <!-- HEADER -->
  <header>
    <div class="header-container">
      <h1>Moje Kino</h1>
      <nav class="user-nav">
        <a href="register.php" class="button">Zarejestruj się</a>
      </nav>
    </div>
  </header>

  <!-- MAIN NAV -->
  <nav class="main-nav">
    <a href="index.php">Strona główna</a>
    <a href="movies.php">Filmy</a>
    <a href="reviews.php">Recenzje</a>
  </nav>

  <!-- FORMULARZ LOGOWANIA -->
  <main>
    <section class="admin-form">
      <h2>Logowanie</h2>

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
          <input type="text" name="username"
                 value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                 required>
        </label>

        <label class="full-width">
          Hasło:
          <input type="password" name="password" required>
        </label>

        <button type="submit">Zaloguj się</button>
      </form>
    </section>
  </main>
</body>
</html>
