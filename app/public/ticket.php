<?php
require_once __DIR__ . '/../src/bootstrap.php';
require_login();

$ticketId = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM tickets WHERE id = ? AND user_id = ?');
$stmt->execute([$ticketId, current_user()['id']]);
$ticket = $stmt->fetch();

if (!$ticket) {
    http_response_code(404);
    exit('Ticket not found.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $newStatus = $_POST['status'] ?? $ticket['status'];
    if (in_array($newStatus, ['open', 'in_progress', 'resolved'], true)) {
        $update = db()->prepare('UPDATE tickets SET status = ? WHERE id = ? AND user_id = ?');
        $update->execute([$newStatus, $ticketId, current_user()['id']]);
        flash('Ticket status updated.');
    }
    redirect('/ticket.php?id=' . $ticketId);
}

$title = 'Ticket';
require __DIR__ . '/../src/views/header.php';
?>
<main class="layout narrow">
    <?php require __DIR__ . '/../src/views/flash.php'; ?>
    <article class="panel detail">
        <span class="badge <?= e($ticket['status']) ?>"><?= e(status_label($ticket['status'])) ?></span>
        <h1><?= e($ticket['title']) ?></h1>
        <p><?= e($ticket['description']) ?></p>
        <dl>
            <div><dt>Priority</dt><dd><?= e(ucfirst($ticket['priority'])) ?></dd></div>
            <div><dt>Created</dt><dd><?= e($ticket['created_at']) ?></dd></div>
        </dl>
        <form method="post" class="inline-form">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <select name="status">
                <?php foreach (['open', 'in_progress', 'resolved'] as $item): ?>
                    <option value="<?= e($item) ?>" <?= $ticket['status'] === $item ? 'selected' : '' ?>><?= e(status_label($item)) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="button primary" type="submit">Update</button>
        </form>
    </article>
</main>
<?php require __DIR__ . '/../src/views/footer.php'; ?>
