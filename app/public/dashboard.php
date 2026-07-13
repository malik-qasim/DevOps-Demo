<?php
require_once __DIR__ . '/../src/bootstrap.php';
sleep(10);
if (($_GET['slow'] ?? '') === '1') {
    sleep((int) ($_ENV['DEMO_DELAY_SECONDS'] ?? 4));
}

require_login();

$user = current_user();
$status = $_GET['status'] ?? 'all';
$allowedStatuses = ['all', 'open', 'in_progress', 'resolved'];
$status = in_array($status, $allowedStatuses, true) ? $status : 'all';

$params = [$user['id']];
$sql = 'SELECT * FROM tickets WHERE user_id = ?';
if ($status !== 'all') {
    $sql .= ' AND status = ?';
    $params[] = $status;
}
$sql .= ' ORDER BY created_at DESC';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$tickets = $stmt->fetchAll();

$counts = db()->prepare('SELECT status, COUNT(*) total FROM tickets WHERE user_id = ? GROUP BY status');
$counts->execute([$user['id']]);
$summary = ['open' => 0, 'in_progress' => 0, 'resolved' => 0];
foreach ($counts->fetchAll() as $row) {
    $summary[$row['status']] = (int) $row['total'];
}

$title = 'Dashboard';
require __DIR__ . '/../src/views/header.php';
?>
<main class="layout">
    <section class="toolbar">
        <div>
            <p class="eyebrow">Welcome, <?= e($user['name']) ?></p>
            <h1>Helpdesk Tickets</h1>
        </div>
        <a class="button primary" href="/ticket_new.php">New ticket</a>
    </section>

    <?php require __DIR__ . '/../src/views/flash.php'; ?>

    <section class="metrics">
        <div><strong><?= $summary['open'] ?></strong><span>Open</span></div>
        <div><strong><?= $summary['in_progress'] ?></strong><span>In progress</span></div>
        <div><strong><?= $summary['resolved'] ?></strong><span>Resolved</span></div>
    </section>

    <nav class="filters">
        <?php foreach ($allowedStatuses as $item): ?>
            <a class="<?= $status === $item ? 'active' : '' ?>" href="/dashboard.php?status=<?= e($item) ?>"><?= e(status_label($item)) ?></a>
        <?php endforeach; ?>
        <a href="/dashboard.php?slow=1">Slow demo page</a>
    </nav>

    <section class="ticket-list">
        <?php if (!$tickets): ?>
            <div class="empty">No tickets yet. Create one to start the demo flow.</div>
        <?php endif; ?>
        <?php foreach ($tickets as $ticket): ?>
            <article class="ticket">
                <div>
                    <span class="badge <?= e($ticket['status']) ?>"><?= e(status_label($ticket['status'])) ?></span>
                    <h2><?= e($ticket['title']) ?></h2>
                    <p><?= e($ticket['description']) ?></p>
                </div>
                <a class="button secondary" href="/ticket.php?id=<?= (int) $ticket['id'] ?>">View</a>
            </article>
        <?php endforeach; ?>
    </section>
</main>
<?php require __DIR__ . '/../src/views/footer.php'; ?>
