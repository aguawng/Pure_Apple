<?php
session_start();
require_once __DIR__ . '/connect.php';

if (!isset($_SESSION['contact_flash'])) {
    $_SESSION['contact_flash'] = '';
}
if (!isset($_SESSION['contact_flash_type'])) {
    $_SESSION['contact_flash_type'] = '';
}

$contact_message = $_SESSION['contact_flash'];
$contact_message_type = $_SESSION['contact_flash_type'];
unset($_SESSION['contact_flash'], $_SESSION['contact_flash_type']);

$full_name = trim((string)($_SESSION['user_name'] ?? ''));
$email = trim((string)($_SESSION['user_email'] ?? ''));
$subject = '';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim((string)($_POST['full_name'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $subject = trim((string)($_POST['subject'] ?? ''));
    $message = trim((string)($_POST['message'] ?? ''));
    $user_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;

    if ($full_name === '' || $email === '' || $subject === '' || $message === '') {
        $_SESSION['contact_flash'] = 'Please fill in all fields before sending your message.';
        $_SESSION['contact_flash_type'] = 'error';
        header('Location: contact.php');
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['contact_flash'] = 'Please enter a valid email address.';
        $_SESSION['contact_flash_type'] = 'error';
        header('Location: contact.php');
        exit;
    }

    $stmt = mysqli_prepare($connection, 'INSERT INTO support_messages (user_id, full_name, email, subject, message) VALUES (?, ?, ?, ?, ?)');
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'issss', $user_id, $full_name, $email, $subject, $message);
        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['contact_flash'] = 'Your message was sent to support. We will reply as soon as possible.';
            $_SESSION['contact_flash_type'] = 'success';
            mysqli_stmt_close($stmt);
            header('Location: contact.php');
            exit;
        }
        mysqli_stmt_close($stmt);
    }

    $_SESSION['contact_flash'] = 'Unable to send your message right now. Please try again later.';
    $_SESSION['contact_flash_type'] = 'error';
    header('Location: contact.php');
    exit;
}

$cart_count = 0;
if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $cart_item) {
        $cart_count += (int)($cart_item['quantity'] ?? 0);
    }
}
$is_logged_in = isset($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Support - Pure Apple</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css?v=20260517c">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="js/support-menu.js" defer></script>
    <script>
        (() => {
            const savedTheme = localStorage.getItem('theme');
            const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            const theme = savedTheme || (prefersDark ? 'dark' : 'light');
            document.documentElement.setAttribute('data-theme', theme);
        })();
    </script>
</head>
<body class="contact-page">
    <nav class="navbar premium">
        <div class="nav-container">
            <?php include __DIR__ . '/includes/support-shell.php'; ?>
            <a href="index.php" class="logo">
                <i class="fab fa-apple logo-icon"></i>
                <span>Pure Apple</span>
            </a>
            <ul class="nav-links">
                <li><a href="index.php">Store</a></li>
                <li><a href="mac.php">Mac</a></li>
                <li><a href="iphone.php">iPhone</a></li>
                <li><a href="ipad.php">iPad</a></li>
                <li><a href="accessories.php">Accessories</a></li>
                <li><a href="contact.php" class="active">Contact</a></li>
            </ul>
            <div class="nav-actions">
                <a href="cart.php" class="icon-btn cart-link" aria-label="Cart">
                    <i class="fas fa-shopping-bag"></i>
                    <?php if ($cart_count > 0): ?>
                        <span class="cart-count-badge"><?php echo $cart_count; ?></span>
                    <?php endif; ?>
                </a>
                <a href="<?php echo $is_logged_in ? 'profile.php' : 'login.php'; ?>" class="icon-btn" aria-label="Profile">
                    <i class="fas fa-user-circle"></i>
                </a>
                <button id="theme-toggle" class="icon-btn" aria-label="Toggle Theme"><i class="fas fa-moon"></i></button>
                <?php if ($is_logged_in): ?>
                    <span class="user-name">Hi, <?php echo htmlspecialchars((string)($_SESSION['user_name'] ?? 'User')); ?></span>
                    <a href="logout.php" class="signin-btn">Logout</a>
                <?php else: ?>
                    <a href="login.php" class="signin-btn">Sign In</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <main class="content contact-content">
        <section class="contact-hero">
            <div class="contact-hero-copy">
                <p class="section-kicker">Contact support</p>
                <h1>Send us a message.</h1>
                <p>Need help with an order, product, or account issue? Tell us what you need and our support team will get back to you.</p>
            </div>
            <div class="contact-info-grid">
                <div class="contact-info-card">
                    <span>Support</span>
                    <strong>Reply within 24 hours</strong>
                    <p>We review every message in the order it arrives.</p>
                </div>
                <div class="contact-info-card">
                    <span>Email</span>
                    <strong>support@pureapple.local</strong>
                    <p>Use the form below and we’ll keep everything in one place.</p>
                </div>
                <div class="contact-info-card">
                    <span>Help topics</span>
                    <strong>Orders, products, and account help</strong>
                    <p>Share your order number or product name for a faster response.</p>
                </div>
            </div>
        </section>

        <section class="contact-layout">
            <div class="contact-form-card">
                <h2>Send a message</h2>
                <p class="contact-subtext">Fill out the form and describe your issue clearly.</p>

                <?php if ($contact_message !== ''): ?>
                    <div class="alert <?php echo $contact_message_type === 'success' ? 'alert-success' : 'alert-danger'; ?> contact-alert" role="alert">
                        <?php echo htmlspecialchars($contact_message); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" class="contact-form">
                    <div class="contact-form-grid">
                        <label>
                            <span>Full name</span>
                            <input type="text" name="full_name" value="<?php echo htmlspecialchars($full_name); ?>" placeholder="Your name" required>
                        </label>
                        <label>
                            <span>Email address</span>
                            <input type="email" name="email" value="<?php echo htmlspecialchars($email); ?>" placeholder="you@example.com" required>
                        </label>
                    </div>
                    <label>
                        <span>Subject</span>
                        <input type="text" name="subject" value="<?php echo htmlspecialchars($subject); ?>" placeholder="How can we help?" required>
                    </label>
                    <label>
                        <span>Message</span>
                        <textarea name="message" rows="7" placeholder="Write your message here..." required><?php echo htmlspecialchars($message); ?></textarea>
                    </label>
                    <button type="submit" class="contact-submit-btn">Send message</button>
                </form>
            </div>

            <aside class="contact-side-card">
                <p class="section-kicker">Quick help</p>
                <h2>Need support faster?</h2>
                <ul class="contact-help-list">
                    <li>Include your order number if you have one.</li>
                    <li>Mention the product name for stock or availability questions.</li>
                    <li>Use the same email address linked to your account when possible.</li>
                </ul>
                <a href="index.php" class="see-more-btn contact-back-btn">Back to store</a>
            </aside>
        </section>
    </main>

    <script>
        const themeToggle = document.getElementById('theme-toggle');
        const html = document.documentElement;

        function setTheme(theme) {
            html.setAttribute('data-theme', theme);
            localStorage.setItem('theme', theme);
            themeToggle.innerHTML = theme === 'dark' ? '<i class="fas fa-sun"></i>' : '<i class="fas fa-moon"></i>';
        }

        const savedTheme = localStorage.getItem('theme');
        const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

        if (savedTheme) {
            setTheme(savedTheme);
        } else {
            setTheme(prefersDark ? 'dark' : 'light');
        }

        themeToggle.addEventListener('click', () => {
            const currentTheme = html.getAttribute('data-theme');
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            setTheme(newTheme);
        });

        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', (e) => {
            if (!localStorage.getItem('theme')) {
                setTheme(e.matches ? 'dark' : 'light');
            }
        });
    </script>
</body>
</html>
