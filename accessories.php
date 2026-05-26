<?php
session_start();
include 'connect.php';

$category_name = 'Accessories';
$query = "SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE c.name = '$category_name' ORDER BY p.id DESC";
$products = mysqli_query($connection, $query);
$cart_count = 0;
if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $cart_item) {
        $cart_count += (int)$cart_item['quantity'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Accessories - Pure Apple</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css?v=20260422e">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="js/support-menu.js" defer></script>
    <script src="js/storefront-handlers.js" defer></script>
    <script>
        const savedTheme = localStorage.getItem('theme');
        const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
        const theme = savedTheme || (prefersDark ? 'dark' : 'light');
        document.documentElement.setAttribute('data-theme', theme);
    </script>
</head>
<body id="top">
    <nav class="navbar premium">
        <div class="nav-container">
            <?php include __DIR__ . '/includes/support-shell.php'; ?>
            <a href="#top" class="logo">
                <i class="fab fa-apple me-2"></i>
                <span>Pure Apple</span>
            </a>

            <ul class="nav-links">
                <li><a href="index.php">Store</a></li>
                <li><a href="mac.php">Mac</a></li>
                <li><a href="iphone.php">iPhone</a></li>
                <li><a href="ipad.php">iPad</a></li>
                <li><a href="accessories.php">Accessories</a></li>
            </ul>
            <div class="nav-actions">
                <a href="cart.php" class="icon-btn cart-link" aria-label="Cart">
                    <i class="fas fa-shopping-bag"></i>
                    <?php if($cart_count > 0): ?>
                        <span class="cart-count-badge"><?php echo $cart_count; ?></span>
                    <?php endif; ?>
                </a>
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

    <main class="content">
        <header class="store-header">
            <h1>Accessories</h1>
            <span>Designed by Apple. Made for everything you love.</span>
            <p class="store-subtext">
                Essential accessories that enhance your Apple experience. From cases to cables to audio.
            </p>
        </header>

        <div class="catalog-container">
            <div class="section-title">
                <h2>All Accessories. <span>Complete your setup.</span></h2>
            </div>

            <?php if(mysqli_num_rows($products) > 0): ?>
                <section class="showcase-row category-row">
                    <?php while($product = mysqli_fetch_assoc($products)):
                        $popup_specs = json_decode($product['specs'] ?? '[]', true);
                        $popup_specs_json = htmlspecialchars(json_encode($popup_specs), ENT_QUOTES, 'UTF-8');
                    ?>
                        <div class="showcase-item product-card"
                            data-product-id="<?php echo (int)$product['id']; ?>"
                            data-name="<?php echo htmlspecialchars($product['name'], ENT_QUOTES); ?>"
                            data-price="<?php echo number_format($product['price'], 2); ?>"
                            data-description="<?php echo htmlspecialchars($product['description'], ENT_QUOTES); ?>"
                            data-image="<?php echo htmlspecialchars($product['image_url'], ENT_QUOTES); ?>"
                            data-specs="<?php echo $popup_specs_json; ?>">
                            <div class="card-thumb">
                                <?php if($product['image_url']): ?>
                                    <img src="<?php echo htmlspecialchars($product['image_url'], ENT_QUOTES); ?>" alt="<?php echo htmlspecialchars($product['name'], ENT_QUOTES); ?>">
                                <?php else: ?>
                                    <div style="display:flex; min-height:220px; align-items:center; justify-content:center; color:var(--text-secondary);">No image available</div>
                                <?php endif; ?>
                            </div>
                            <div class="item-content">
                                <h4><?php echo htmlspecialchars($product['name']); ?></h4>
                                <p class="price">$<?php echo number_format($product['price'], 2); ?></p>
                                <?php if($product['description']): ?>
                                    <p class="item-desc"><?php echo htmlspecialchars(substr($product['description'], 0, 110)); ?>...</p>
                                <?php endif; ?>
                                <?php if (!empty($popup_specs)): ?>
                                    <div class="item-specs">
                                        <?php foreach (array_slice($popup_specs, 0, 2) as $spec): ?>
                                            <span><?php echo htmlspecialchars($spec['title']); ?>: <?php echo htmlspecialchars($spec['value']); ?></span>
                                        <?php endforeach; ?>
                                        <?php if (count($popup_specs) > 2): ?>
                                            <span>+<?php echo count($popup_specs) - 2; ?> more specs</span>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                                <div class="product-actions">
                                    <button type="button" class="btn btn-sm btn-outline-secondary btn-quick-view">See details</button>
                                    <button type="button" class="btn btn-sm btn-primary btn-add-cart">Add to Cart</button>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </section>
            <?php else: ?>
                <div class="text-center py-5">
                    <p class="store-subtext">No accessories available yet. Check back soon!</p>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <footer class="footer">
        <div class="footer-container">
            <div class="footer-sections">
                <div class="footer-col">
                    <h4>Shop and Learn</h4>
                    <ul>
                        <li><a href="index.php">Store</a></li>
                        <li><a href="mac.php">Mac</a></li>
                        <li><a href="ipad.php">iPad</a></li>
                        <li><a href="iphone.php">iPhone</a></li>
                        <li><a href="#">Watch</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h4>Entertainment</h4>
                    <ul>
                        <li><a href="#">Apple One</a></li>
                        <li><a href="#">Apple TV+</a></li>
                        <li><a href="#">Apple Music</a></li>
                        <li><a href="#">Apple Arcade</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h4>Account</h4>
                    <ul>
                        <li><a href="#">Manage Your ID</a></li>
                        <li><a href="#">Pure Apple Store Account</a></li>
                        <li><a href="#">iCloud.com</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h4>Pure Apple Values</h4>
                    <ul>
                        <li><a href="#">Accessibility</a></li>
                        <li><a href="#">Education</a></li>
                        <li><a href="#">Environment</a></li>
                        <li><a href="#">Privacy</a></li>
                    </ul>
                </div>
            </div>

            <div class="footer-bottom">
                <p>Copyright © 2026 Pure Apple Inc. All rights reserved.</p>
                <div class="footer-legal">
                    <a href="#">Privacy Policy</a>
                    <a href="#">Terms of Use</a>
                    <a href="#">Sales and Refunds</a>
                    <a href="#">Site Map</a>
                </div>
            </div>
        </div>
    </footer>

    <div id="cart-toast" class="cart-toast hidden"></div>
</body>
</html>