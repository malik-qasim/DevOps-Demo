<?php
require_once __DIR__ . '/../src/bootstrap.php';
require_login();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $titleInput = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $priority = $_POST['priority'] ?? 'medium';

    $errors = validate_ticket($titleInput, $description, $priority);

    if (!$errors) {
        $stmt = db()->prepare('INSERT INTO tickets (user_id, title, description, priority) VALUES (?, ?, ?, ?)');
        $stmt->execute([current_user()['id'], $titleInput, $description, $priority]);
        flash('Ticket created.');
        redirect('/dashboard.php');
    }
}

$title = 'New Ticket';
require __DIR__ . '/../src/views/header.php';
?>
<main class="auth wide">
    <form method="post" class="panel">
        <h1>New ticket</h1>
        <?php require __DIR__ . '/../src/views/errors.php'; ?>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <label>Title <input name="title" required value="<?= e($_POST['title'] ?? '') ?>"></label>
        <label>Description <textarea name="description" rows="5" required><?= e($_POST['description'] ?? '') ?></textarea></label>
        <label>Priority
            <select name="priority">
                <option value="low">Low</option>
                <option value="medium" selected>Medium</option>
                <option value="high">High</option>
            </select>
        </label>
        <button class="button primary" type="submit">Create ticket</button>
    </form>
</main>
<?php require __DIR__ . '/../src/views/footer.php'; ?>
