<?php
require_once __DIR__ . '/../src/bootstrap.php';

if (current_user()) {
    redirect('/dashboard.php');
}

$title = 'Campus Helpdesk';
require __DIR__ . '/../src/views/header.php';
?>
<section class="hero">
    <div>
        <p class="eyebrow">Training Demo App</p>
        <h1>DevOps Helpdesk</h1>
        <p class="hero-copy">A small ticket system built for demonstrating CI/CD, container deployment, monitoring, and alerting.</p>
        <div class="actions">
            <a class="button primary" href="/signup.php">Create account</a>
            <a class="button secondary" href="/login.php">Login</a>
        </div>
    </div>
    <div class="status-panel">
        <span class="status-dot"></span>
        <strong>Pipeline target</strong>
        <p>Commit, test, package, push, deploy, and monitor this page live.</p>
    </div>
</section>
<?php require __DIR__ . '/../src/views/footer.php'; ?>
