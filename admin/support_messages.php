<?php
session_start();
require_once __DIR__ . '/../connect.php';

if (!isset($connection)) {
    header('Location: login.php');
    exit();
}

if (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    header('Location: login.php');
    exit();
}

$messages = [];
$res = mysqli_query($connection, "SELECT * FROM support_messages ORDER BY created_at DESC");
if (is_object($res)) {
    while ($row = mysqli_fetch_assoc($res)) {
        $messages[] = $row;
    }
}
// Mark new messages as read when admin opens the inbox
mysqli_query($connection, "UPDATE support_messages SET status='read' WHERE status='new'");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Support Messages - Admin</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script>
        const savedTheme = localStorage.getItem('theme');
        const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
        const theme = savedTheme || (prefersDark ? 'dark' : 'light');
        document.documentElement.setAttribute('data-theme', theme);
    </script>
</head>
<body class="admin-dashboard-page">
    <div class="admin-shell">
        <aside class="admin-sidebar">
            <div class="admin-brand">
                <span class="admin-brand-mark"><i class="fa-solid fa-chart-line"></i></span>
                <div>
                    <strong>Pure Apple</strong>
                    <span>Sales dashboard</span>
                </div>
            </div>
            <nav class="admin-nav" aria-label="Admin navigation">
                <a class="admin-nav-link" href="dashboard.php"><i class="fa-solid fa-grid-2"></i><span>Overview</span></a>
                <a class="admin-nav-link" href="support_messages.php"><i class="fa-solid fa-envelope"></i><span>Messages</span></a>
                <a class="admin-nav-link" href="logout.php"><i class="fa-solid fa-right-from-bracket"></i><span>Logout</span></a>
            </nav>
        </aside>
        <main class="admin-main">
            <header class="admin-topbar">
                <div>
                    <p class="admin-kicker">Support inbox</p>
                    <h1>Support Messages</h1>
                    <p class="store-subtext">Messages submitted via the contact form.</p>
                </div>
            </header>

            <section class="admin-panel admin-table-panel mt-3">
                <div class="admin-panel-header">
                    <div>
                        <p class="admin-panel-eyebrow">Incoming</p>
                        <h2>Customer messages</h2>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table admin-table align-middle mb-0">
                        <thead>
                            <tr><th>ID</th><th>Name</th><th>Email</th><th>Subject</th><th>Message</th><th>Received</th></tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($messages)): ?>
                                <?php foreach ($messages as $m): ?>
                                    <tr>
                                        <td><?php echo (int)($m['id'] ?? 0); ?></td>
                                        <td><?php echo htmlspecialchars((string)($m['full_name'] ?? $m['name'] ?? '')); ?></td>
                                        <td><?php echo htmlspecialchars((string)($m['email'] ?? '')); ?></td>
                                        <td><?php echo htmlspecialchars((string)($m['subject'] ?? '')); ?></td>
                                        <td><?php echo nl2br(htmlspecialchars((string)($m['message'] ?? ''))); ?></td>
                                        <td><?php echo htmlspecialchars((string)($m['created_at'] ?? '')); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="6" class="text-center">No messages yet.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>
</body>
</html>
