<?php
session_start();
include 'connect.php';

$category_name = 'iPad';
$query = "SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE c.name = '$category_name' ORDER BY p.id DESC";
$products = mysqli_query($connection, $query);
$cart_count = 0;
if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $cart_item) {
        $cart_count += (int)$cart_item['quantity'];
    }
}

function resolve_product_image_url(string $product_name, string $image_url): string {
    $image_url = trim($image_url);
    if ($image_url !== '' && stripos($image_url, 'placeholder.com') === false && stripos($image_url, 'via.placeholder.com') === false) {
        if (!preg_match('~^(https?:)?/~i', $image_url) && strpos($image_url, 'images/') !== 0) {
            $image_url = 'images/products/' . ltrim($image_url, '/');
        }
        $local_path = __DIR__ . '/' . ltrim($image_url, '/');
        if (file_exists($local_path)) {
            return $image_url;
        }
    }

    $lookup_key = strtolower(trim($product_name));

    if (strpos($lookup_key, 'ipad pro') !== false && strpos($lookup_key, '12.9') !== false) {
        return 'images/products/ipad-pro-12-9-inch_1778609729.webp';
    }

    if (strpos($lookup_key, 'ipad pro') !== false && strpos($lookup_key, '11') !== false) {
        return 'images/products/ipad-pro-11-inch_1778609692.png';
    }

    if (strpos($lookup_key, 'ipad air') !== false) {
        return 'images/products/ipad-air_1778609666.png';
    }

    if (strpos($lookup_key, 'ipad mini') !== false) {
        return 'images/products/ipad-mini_1778609632.png';
    }

    if (strpos($lookup_key, 'ipad') !== false && (strpos($lookup_key, '10th') !== false || strpos($lookup_key, '10 gen') !== false || strpos($lookup_key, '10th gen') !== false)) {
        return 'images/products/ipad-10th-gen_1778609427.png';
    }

    return '';
}

function resolve_product_description(string $product_name, string $description): string {
    $lookup_key = strtolower(trim($product_name));

    $descriptions = [
        'ipad pro 12.9-inch' => 'The largest iPad display with pro-level performance for design, editing, and serious multitasking.',
        'ipad pro 11-inch' => 'Pro performance in a more portable size, built for fast workflows and creative precision.',
        'ipad air' => 'Thin, light, and powerful enough for everything from note-taking to everyday creative work.',
        'ipad mini' => 'Pocket-sized portability with enough speed and flexibility to handle work, reading, and travel.',
        'ipad (10th gen)' => 'A colorful all-screen iPad with dependable performance for study, entertainment, and daily tasks.',
    ];

    if (isset($descriptions[$lookup_key])) {
        return $descriptions[$lookup_key];
    }

    $clean_description = trim(preg_replace('/\s+/', ' ', str_replace('INSERT', '', $description)));
    if ($clean_description !== '') {
        return $clean_description;
    }

    return 'Premium performance, thoughtful design, and everyday ease in one polished device.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>iPad - Pure Apple</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css?v=20260514a">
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
            <h1>iPad</h1>
            <span>Touch, draw, and type on one magical device.</span>
            <p class="store-subtext">
                Powerful creativity and productivity tools. All in the most portable design.
            </p>
        </header>

        <div class="catalog-container">
            <div class="section-title">
                <h2>All iPad Models. <span>Find your creative companion.</span></h2>
            </div>

            <?php if(mysqli_num_rows($products) > 0): ?>
                <section class="showcase-row category-row">
                    <?php while($product = mysqli_fetch_assoc($products)):
                        $popup_specs = json_decode($product['specs'] ?? '[]', true);
                        $popup_specs_json = htmlspecialchars(json_encode($popup_specs), ENT_QUOTES, 'UTF-8');
                        $product_image_url = resolve_product_image_url($product['name'] ?? '', $product['image_url'] ?? '');
                    ?>
                        <div class="showcase-item product-card"
                            data-product-id="<?php echo (int)$product['id']; ?>"
                            data-name="<?php echo htmlspecialchars($product['name'], ENT_QUOTES); ?>"
                            data-price="<?php echo number_format($product['price'], 2); ?>"
                            data-description="<?php echo htmlspecialchars(resolve_product_description($product['name'] ?? '', $product['description'] ?? ''), ENT_QUOTES); ?>"
                            data-image="<?php echo htmlspecialchars($product_image_url, ENT_QUOTES); ?>"
                            data-specs="<?php echo $popup_specs_json; ?>">
                            <div class="card-thumb">
                                <?php if($product_image_url): ?>
                                    <img src="<?php echo htmlspecialchars($product_image_url, ENT_QUOTES); ?>" alt="<?php echo htmlspecialchars($product['name'], ENT_QUOTES); ?>" onerror="this.closest('.card-thumb').classList.add('image-fallback'); this.remove();">
                                <?php else: ?>
                                    <div style="display:flex; min-height:220px; align-items:center; justify-content:center; color:var(--text-secondary);">No image available</div>
                                <?php endif; ?>
                            </div>
                            <div class="item-content">
                                <h4><?php echo htmlspecialchars($product['name']); ?></h4>
                                <p class="price">$<?php echo number_format($product['price'], 2); ?></p>
                                <p class="item-desc"><?php echo htmlspecialchars(resolve_product_description($product['name'] ?? '', $product['description'] ?? '')); ?></p>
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
                                    <button type="button" class="btn btn-sm btn-outline-secondary btn-quick-view" data-action="quick-view">See details</button>
                                    <button type="button" class="btn btn-sm btn-primary btn-add-cart" data-action="add-cart">Add to Cart</button>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </section>
            <?php else: ?>
                <div class="text-center py-5">
                    <p class="store-subtext">No iPad products available yet. Check back soon!</p>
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

    <script>
        document.addEventListener('DOMContentLoaded', () => {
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

        const cartToast = document.getElementById('cart-toast');
        let cartCountBadge = document.querySelector('.cart-count-badge');

        function showToast(message) {
            cartToast.textContent = message;
            cartToast.classList.add('show');
            setTimeout(() => cartToast.classList.remove('show'), 2200);
        }

        function setCartBadge(count) {
            if (count <= 0) {
                if (cartCountBadge) {
                    cartCountBadge.remove();
                    cartCountBadge = null;
                }
                return;
            }

            if (cartCountBadge) {
                cartCountBadge.textContent = count;
                return;
            }

            const cartLink = document.querySelector('.cart-link');
            if (!cartLink) {
                return;
            }

            cartCountBadge = document.createElement('span');
            cartCountBadge.className = 'cart-count-badge';
            cartCountBadge.textContent = count;
            cartLink.appendChild(cartCountBadge);
        }

        async function addToCart(productId, fallbackName) {
            if (!productId) {
                return;
            }

            try {
                const response = await fetch('add_to_cart.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ product_id: Number(productId) })
                });

                const data = await response.json();
                if (response.ok && data.success) {
                    showToast(data.message || (fallbackName + ' added to cart'));
                    setCartBadge(Number(data.cart_count || 0));
                } else {
                    showToast(data.message || 'Failed to add item to cart');
                }
            } catch (error) {
                showToast('Unable to add item to cart right now');
            }
        }

        document.querySelector('.catalog-container')?.addEventListener('click', (event) => {
            const actionButton = event.target.closest('button[data-action]');
            if (!actionButton) {
                return;
            }

            const card = actionButton.closest('.product-card');
            if (!card) {
                return;
            }

            if (actionButton.dataset.action === 'quick-view') {
                const id = card.dataset.productId;
                if (id) {
                    window.location.href = 'product.php?id=' + encodeURIComponent(id);
                }
            }
        });

        });
    </script>

    <div id="product-popup-overlay" class="product-popup-overlay hidden">
        <div class="product-popup">
            <header>
                <button type="button" class="popup-close"><i class="fas fa-times"></i></button>
            </header>
            <div class="product-popup-body">
                <div class="popup-image">
                    <img id="popup-image" src="" alt="Product image">
                </div>
                <div class="popup-details">
                    <span class="badge">Quick View</span>
                    <h2 id="popup-name"></h2>
                    <p class="popup-price" id="popup-price"></p>
                    <p id="popup-description"></p>
                    <div id="popup-specs" class="popup-specs"></div>
                    <button type="button" class="btn btn-primary add-cart-popup">Add to Cart</button>
                </div>
            </div>
        </div>
    </div>
    <div id="cart-toast" class="cart-toast hidden"></div>
</body>
</html>