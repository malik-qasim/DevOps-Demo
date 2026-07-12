<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'DevOps Helpdesk') ?></title>
    <link rel="stylesheet" href="/assets.css">
</head>
<body>
<header class="topbar">
    <a class="brand" href="/">DevOps Helpdesk</a>
    <nav class="nav">
        <?php if (current_user()): ?>
            <a href="/dashboard.php">Dashboard</a>
            <a href="/logout.php">Logout</a>
        <?php else: ?>
            <a href="/login.php">Login</a>
            <a href="/signup.php">Signup</a>
        <?php endif; ?>
    </nav>
</header>
