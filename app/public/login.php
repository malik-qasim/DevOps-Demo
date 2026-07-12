<?php
require_once __DIR__ . '/../src/bootstrap.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = db()->prepare('SELECT * FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        $_SESSION['user_id'] = (int) $user['id'];
        redirect('/dashboard.php');
    }

    $errors[] = 'Invalid email or password.';
}

$title = 'Login';
require __DIR__ . '/../src/views/header.php';
?>
<main class="auth">
    <form method="post" class="panel">
        <h1>Login</h1>
        <?php require __DIR__ . '/../src/views/flash.php'; ?>
        <?php require __DIR__ . '/../src/views/errors.php'; ?>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <label>Email <input name="email" type="email" required value="<?= e($_POST['email'] ?? '') ?>"></label>
        <label>Password <input name="password" type="password" required></label>
        <button class="button primary" type="submit">Login</button>
        <p class="muted">Need an account? <a href="/signup.php">Sign up</a></p>
    </form>
</main>
<?php require __DIR__ . '/../src/views/footer.php'; ?>
