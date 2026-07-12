<?php
require_once __DIR__ . '/../src/bootstrap.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($name === '') {
        $errors[] = 'Name is required.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'A valid email is required.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters.';
    }

    if (!$errors) {
        try {
            $stmt = db()->prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)');
            $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
            flash('Account created. Please login.');
            redirect('/login.php');
        } catch (PDOException $e) {
            $errors[] = 'That email is already registered.';
        }
    }
}

$title = 'Signup';
require __DIR__ . '/../src/views/header.php';
?>
<main class="auth">
    <form method="post" class="panel">
        <h1>Create account</h1>
        <?php require __DIR__ . '/../src/views/errors.php'; ?>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <label>Name <input name="name" required value="<?= e($_POST['name'] ?? '') ?>"></label>
        <label>Email <input name="email" type="email" required value="<?= e($_POST['email'] ?? '') ?>"></label>
        <label>Password <input name="password" type="password" minlength="6" required></label>
        <button class="button primary" type="submit">Sign up</button>
        <p class="muted">Already registered? <a href="/login.php">Login</a></p>
    </form>
</main>
<?php require __DIR__ . '/../src/views/footer.php'; ?>
