<?php
session_start();
require_once __DIR__ . '/config/db.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit;
}

$errors = [];
$success = '';

// Get user ID from URL
$userId = (int)($_GET['id'] ?? 0);
if ($userId < 1) {
    header('Location: admin_users.php');
    exit;
}

// Fetch user data
$stmt = $pdo->prepare('SELECT id, username, role FROM users WHERE id = ?');
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    header('Location: admin_users.php');
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $role = trim($_POST['role'] ?? '');
    
    // Validate input
    if (empty($username)) {
        $errors[] = 'Nazwa użytkownika jest wymagana.';
    }
    if (!in_array($role, ['user', 'admin'])) {
        $errors[] = 'Nieprawidłowa rola.';
    }
    
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare('UPDATE users SET username = ?, role = ? WHERE id = ?');
            $stmt->execute([$username, $role, $userId]);
            $success = 'Dane użytkownika zostały zaktualizowane.';
            
            // Refresh user data after update
            $stmt = $pdo->prepare('SELECT id, username, role FROM users WHERE id = ?');
            $stmt->execute([$userId]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $errors[] = 'Wystąpił błąd podczas aktualizacji danych.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Edycja użytkownika - Panel Admina</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header>
        <div class="header-container">
            <h1>Edycja użytkownika</h1>
            <nav class="user-nav">
                <a href="admin_users.php" class="button">Powrót do listy</a>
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
            <h2>Edytuj użytkownika</h2>
            <form method="post">
                <label class="full-width">
                    Nazwa użytkownika:
                    <input type="text" name="username" 
                           value="<?= htmlspecialchars($user['username']) ?>" required>
                </label>

                <label class="full-width">
                    Rola:
                    <select name="role" required>
                        <option value="user" <?= $user['role'] === 'user' ? 'selected' : '' ?>>
                            Użytkownik
                        </option>
                        <option value="admin" <?= $user['role'] === 'admin' ? 'selected' : '' ?>>
                            Administrator
                        </option>
                    </select>
                </label>

                <button type="submit" name="edit_user">Zapisz zmiany</button>
            </form>
        </section>
    </main>
</body>
</html>
