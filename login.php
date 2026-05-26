<?php
session_start();
include 'connect.php';

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = mysqli_real_escape_string($connection, $_POST['email']);
    $password = $_POST['password'];

    $query = "SELECT * FROM users WHERE email='$email'";
    $result = mysqli_query($connection, $query);

    if (mysqli_num_rows($result) == 1) {

        $user = mysqli_fetch_assoc($result);

        if (password_verify($password, $user['password'])) {
            if (!empty($user['is_admin']) && $user['is_admin'] == 1) {
                $_SESSION['admin_id'] = $user['id'];
                $_SESSION['admin_name'] = $user['full_name'];
                $_SESSION['is_admin'] = 1;
                header("Location: admin/dashboard.php");
                exit();
            }

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_phone'] = $user['phone'] ?? '';
            $_SESSION['user_address_line1'] = $user['address_line1'] ?? '';
            $_SESSION['user_address_line2'] = $user['address_line2'] ?? '';
            $_SESSION['user_city'] = $user['city'] ?? '';
            $_SESSION['user_state'] = $user['state'] ?? '';
            $_SESSION['user_postal_code'] = $user['postal_code'] ?? '';
            $_SESSION['user_special_notes'] = $user['special_notes'] ?? '';

            header("Location: index.php");
            exit();

        } else {
            $message = "Wrong password!";
        }

    } else {
        $message = "No account found!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In - Pure Apple</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css?v=20260409e">
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="js/support-menu.js" defer></script>
</head>
<body>
    <nav class="navbar premium">
        <div class="nav-container">
            <?php include __DIR__ . '/includes/support-shell.php'; ?>
            <div class="logo">
                <i class="fab fa-apple me-2"></i>
                <span>Pure Apple</span>
            </div>
           
            <ul class="nav-links">
                <li><a href="index.php">Store</a></li>
                <li><a href="#">Mac</a></li>
                <li><a href="#">iPhone</a></li>
                <li><a href="#">iPad</a></li>
                <li><a href="#">Accessories</a></li>
            </ul>
            <div class="nav-actions">
                <button class="icon-btn" aria-label="Cart"><i class="fas fa-shopping-bag"></i></button>
                <?php if(isset($_SESSION['user_id'])): ?>
                    <a href="profile.php" class="icon-btn" aria-label="Profile"><i class="fas fa-user-circle"></i></a>
                <?php else: ?>
                    <a href="login.php" class="icon-btn" aria-label="Profile"><i class="fas fa-user-circle"></i></a>
                <?php endif; ?>
                <button id="theme-toggle" class="icon-btn" aria-label="Toggle Theme"><i class="fas fa-moon"></i></button>

                <?php if(isset($_SESSION['user_id'])): ?>
                    <span class="user-name">Hi, <?php echo $_SESSION['user_name']; ?></span>
                    <a href="logout.php" class="signin-btn">Logout</a>
                <?php else: ?>
                    <a href="login.php" class="signin-btn">Sign In</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <main class="content" style="margin-top: 120px; padding: 60px 24px; display: flex; justify-content: center; align-items: center; min-height: calc(100vh - 120px);">
        <div class="auth-container">
            <h2>Sign in</h2>
            <p class="store-subtext" style="text-align: center; margin-bottom: 30px;">Sign in for faster checkout.</p>

            <form method="POST">
                <input type="email" name="email" placeholder="Email" required>
                <input type="password" name="password" placeholder="Password" required>

                <button type="submit">Sign In</button>
            </form>

            <p style="color: var(--text-secondary); text-align: center; margin-top: 20px;"><?php echo $message; ?></p>

            <p class="auth-switch">
                Don’t have an account?
                <a href="signup.php">Create one</a>
            </p>
        </div>
    </main>

    <script>
        const themeToggle = document.getElementById('theme-toggle');
        const html = document.documentElement;

        // Function to set theme
        function setTheme(theme) {
            html.setAttribute('data-theme', theme);
            localStorage.setItem('theme', theme);
            themeToggle.innerHTML = theme === 'dark' ? '<i class="fas fa-sun"></i>' : '<i class="fas fa-moon"></i>';
        }

        // Check for saved theme or system preference
        const savedTheme = localStorage.getItem('theme');
        const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

        if (savedTheme) {
            setTheme(savedTheme);
        } else {
            setTheme(prefersDark ? 'dark' : 'light');
        }

        // Toggle theme on button click
        themeToggle.addEventListener('click', () => {
            const currentTheme = html.getAttribute('data-theme');
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            setTheme(newTheme);
        });

        // Listen for system theme changes
        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', (e) => {
            if (!localStorage.getItem('theme')) {
                setTheme(e.matches ? 'dark' : 'light');
            }
        });
    </script>
</body>
</html>