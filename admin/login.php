<?php
session_start();
include '../connect.php';

$message = "";

if (isset($_SESSION['is_admin']) && $_SESSION['is_admin']) {
    header('Location: dashboard.php');
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = mysqli_real_escape_string($connection, $_POST['email']);
    $password = $_POST['password'];

    $query = "SELECT * FROM users WHERE email='$email' AND is_admin=1";
    $result = mysqli_query($connection, $query);

    if (mysqli_num_rows($result) == 1) {
        $user = mysqli_fetch_assoc($result);

        if (password_verify($password, $user['password'])) {
            $_SESSION['admin_id'] = $user['id'];
            $_SESSION['admin_name'] = $user['full_name'];
            $_SESSION['is_admin'] = 1;

            header('Location: dashboard.php');
            exit();
        } else {
            $message = "Wrong password!";
        }
    } else {
        $message = "No admin account found.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Pure Apple</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css?v=20260517a">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script>
        const savedTheme = localStorage.getItem('theme');
        const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
        const theme = savedTheme || (prefersDark ? 'dark' : 'light');
        document.documentElement.setAttribute('data-theme', theme);
    </script>
</head>
<body>
    <main class="content" style="margin-top: 120px; padding: 60px 24px; display: flex; justify-content: center; align-items: center; min-height: calc(100vh - 120px);">
        <div class="auth-container">
            <h2>Admin Sign in</h2>
            <p class="store-subtext" style="text-align: center; margin-bottom: 30px;">Access the admin dashboard to manage products and orders.</p>

            <form method="POST">
                <input type="email" name="email" placeholder="Admin Email" required>
                <input type="password" name="password" placeholder="Password" required>
                <button type="submit">Sign In</button>
            </form>

            <p style="color: var(--text-secondary); text-align: center; margin-top: 20px;"><?php echo $message; ?></p>

            <p class="auth-switch" style="text-align: center; margin-top: 16px;">
                <a href="../index.php">Back to store</a>
            </p>
        </div>
    </main>
</body>
</html>
