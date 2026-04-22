<?php
session_start();
require_once __DIR__ . '/config/db.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit;
}

$users = $pdo->query("
    SELECT id, username, created_at, role 
    FROM users 
    ORDER BY created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Zarządzanie użytkownikami – Panel Admina</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header>
        <div class="header-container">
            <h1>Zarządzanie użytkownikami</h1>
            <nav class="user-nav">
                <a href="admin.php" class="button">Powrót do panelu</a>
                <a href="logout.php" class="button">Wyloguj się</a>
            </nav>
        </div>
    </header>

    <main>
        <section class="admin-list">
            <h2>Lista użytkowników</h2>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nazwa użytkownika</th>
                        <th>Data utworzenia</th>
                        <th>Rola</th>
                        <th>Akcje</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?= (int)$user['id'] ?></td>
                            <td><?= htmlspecialchars($user['username']) ?></td>
                            <td><?= date('Y-m-d H:i', strtotime($user['created_at'])) ?></td>
                            <td><?= htmlspecialchars($user['role']) ?></td>
                            <td>
                                <?php if ($user['role'] !== 'admin'): ?>
                                    <a href="admin_edit_user.php?id=<?= $user['id'] ?>">Edytuj</a> |
                                    <a href="admin_delete_user.php?id=<?= $user['id'] ?>" 
                                       class="delete-link"
                                       onclick="return confirm('Czy na pewno chcesz usunąć tego użytkownika?')">
                                        Usuń
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    </main>
</body>
</html>
