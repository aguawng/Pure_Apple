<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
include 'connect.php';

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $name = mysqli_real_escape_string($connection, $_POST['name']);
    $email = mysqli_real_escape_string($connection, $_POST['email']);
    $phone = mysqli_real_escape_string($connection, $_POST['phone'] ?? '');
    $address_line1 = mysqli_real_escape_string($connection, $_POST['address_line1'] ?? '');
    $address_line2 = mysqli_real_escape_string($connection, $_POST['address_line2'] ?? '');
    $city = mysqli_real_escape_string($connection, $_POST['city'] ?? '');
    $state = mysqli_real_escape_string($connection, $_POST['state'] ?? '');
    $postal_code = mysqli_real_escape_string($connection, $_POST['postal_code'] ?? '');
    $special_notes = mysqli_real_escape_string($connection, $_POST['special_notes'] ?? '');
    $password = $_POST['password'];

    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    $check = "SELECT * FROM users WHERE email='$email'";
    $result = mysqli_query($connection, $check);

    if (mysqli_num_rows($result) > 0) {
        $message = "Email already exists!";
    } else {
        $query = "INSERT INTO users (full_name, email, password, phone, address_line1, address_line2, city, state, postal_code, special_notes)
                  VALUES ('$name', '$email', '$hashed_password', '$phone', '$address_line1', '$address_line2', '$city', '$state', '$postal_code', '$special_notes')";

        if (mysqli_query($connection, $query)) {
            header("Location: login.php");
            exit();
        } else {
            $message = "Error creating account.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up - Pure Apple</title>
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
            <h2>Create your account</h2>
            <p class="store-subtext" style="text-align: center; margin-bottom: 30px;">Join Pure Apple for the best experience.</p>

            <form method="POST">
                <input type="text" name="name" placeholder="Full Name" required>
                <input type="email" name="email" placeholder="Email" required>
                <input type="tel" name="phone" placeholder="Phone">
                <input type="text" name="address_line1" placeholder="Address">
                <input type="text" name="city" placeholder="City">
                <input type="password" name="password" placeholder="Password" required>

                <button type="submit">Sign Up</button>
            </form>

            <p style="color: var(--text-secondary); text-align: center; margin-top: 20px;"><?php echo $message; ?></p>

            <p class="auth-switch">
                Already have an account?
                <a href="login.php">Sign in</a>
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