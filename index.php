<?php
session_start();
require_once __DIR__ . '/connect.php';
$cart_count = 0;
if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $cart_item) {
        $cart_count += (int)$cart_item['quantity'];
    }
}

// Fetch featured products for front page (latest 6 active products)
$featured_products = [];
$fp_res = mysqli_query($connection, "SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE COALESCE(NULLIF(p.availability_status, ''), IF(COALESCE(p.stock_quantity, 0) <= 0, 'inactive', 'active')) = 'active' AND COALESCE(p.stock_quantity, 0) > 0 ORDER BY p.id DESC LIMIT 6");
if (is_object($fp_res)) {
    while ($fp = mysqli_fetch_assoc($fp_res)) {
        $featured_products[] = $fp;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pure Apple</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css?v=20260517b">
    <link rel="stylesheet" href="css/index.css?v=20260517b">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="js/support-menu.js" defer></script>
    <script src="js/storefront-handlers.js" defer></script>
    <script>
        (() => {
            const initialSavedTheme = localStorage.getItem('theme');
            const initialPrefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            const initialTheme = initialSavedTheme || (initialPrefersDark ? 'dark' : 'light');
            document.documentElement.setAttribute('data-theme', initialTheme);
        })();
    </script>
</head>
<body id="top">
    <nav class="navbar premium">
        <div class="nav-container">
            <?php include __DIR__ . '/includes/support-shell.php'; ?>
            <a href="#top" class="logo">
                <i class="fab fa-apple logo-icon"></i>
                <span>Pure Apple</span>
            </a>
            <ul class="nav-links">
                <li><a href="index.php" class="active">Store</a></li>
                <li><a href="mac.php">Mac</a></li>
                <li><a href="iphone.php">iPhone</a></li>
                <li><a href="ipad.php">iPad</a></li>
                <li><a href="accessories.php">Accessories</a></li>
            </ul>
            <div class="nav-actions">
                <a href="cart.php" class="icon-btn cart-link" aria-label="Cart">
                    <i class="fas fa-shopping-bag"></i>
                    <?php if ($cart_count > 0): ?>
                        <span class="cart-count-badge"><?php echo $cart_count; ?></span>
                    <?php endif; ?>
                </a>
                <a href="<?php echo isset($_SESSION['user_id']) ? 'profile.php' : 'login.php'; ?>" class="icon-btn" aria-label="Profile">
                    <i class="fas fa-user-circle"></i>
                </a>
                <button id="theme-toggle" class="icon-btn" aria-label="Toggle Theme"><i class="fas fa-moon"></i></button>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <span class="user-name">Hi, <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                    <a href="logout.php" class="signin-btn">Logout</a>
                <?php else: ?>
                    <a href="login.php" class="signin-btn">Sign In</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <main class="content index-content">
        <section class="hero-banner">
            <div class="hero-copy">
                <h1 class="hero-title">Welcome to <span>Pure Apple</span></h1>
                <p class="hero-subtitle">Designed for how you shop. Built for what you love.</p>
                <p>Explore the latest products, customize your experience, and make it yours.</p>
            </div>
            <div class="hero-cards">
                <a href="iphone.php" class="hero-card dark card-iphone">
                    <div class="hero-card-media">
                        <img src="images/products/iphone-15-pro_1778609345.webp" alt="iPhone 17 Pro" class="hero-card-img">
                    </div>
                    <div class="hero-card-text">
                        <h3>iPhone 17 Series</h3>
                        <p>Titanium. Reimagined for the next generation.</p>
                    </div>
                </a>
                <a href="mac.php" class="hero-card light card-mac">
                    <div class="hero-card-media">
                        <img src="images/products/macbook-air-15-inch_1778609873.png" alt="MacBook Air" class="hero-card-img">
                    </div>
                    <div class="hero-card-text">
                        <h3>MacBook Air</h3>
                        <p>lightweight laptopho.</p>
                    </div>
                </a>
                <a href="accessories.php" class="hero-card dark card-watch">
                    <div class="hero-card-media">
                        <img src="images/products/apple-pencil-2nd-gen_1778609464.png" alt="Apple Pencil" class="hero-card-img">
                    </div>
                    <div class="hero-card-text">
                        <h3>Apple Pencil</h3>
                        <p>Pixel-perfect precision.</p>
                    </div>
                </a>
            </div>
        </section>

        <?php if (!empty($featured_products)): ?>
        <section class="featured-section catalog-container">
            <div class="section-title">
                <h2>Featured Products. <span>Picked for you.</span></h2>
            </div>
            <section class="showcase-row category-row">
                <?php foreach ($featured_products as $product):
                    $popup_specs = json_decode($product['specs'] ?? '[]', true);
                    $popup_specs_json = htmlspecialchars(json_encode($popup_specs), ENT_QUOTES, 'UTF-8');
                    $image = '';
                    if (!empty($product['image_url'])) {
                        $image = preg_match('~^(https?:)?/~i', $product['image_url']) ? $product['image_url'] : ('images/products/' . ltrim($product['image_url'], '/'));
                    }
                ?>
                    <div class="showcase-item product-card"
                        data-product-id="<?php echo (int)$product['id']; ?>"
                        data-name="<?php echo htmlspecialchars($product['name'], ENT_QUOTES); ?>"
                        data-price="<?php echo number_format($product['price'], 2); ?>"
                        data-description="<?php echo htmlspecialchars($product['description'] ?? '', ENT_QUOTES); ?>"
                        data-image="<?php echo htmlspecialchars($image, ENT_QUOTES); ?>"
                        data-specs="<?php echo $popup_specs_json; ?>">
                        <div class="card-thumb">
                            <?php if ($image): ?>
                                <img src="<?php echo htmlspecialchars($image, ENT_QUOTES); ?>" alt="<?php echo htmlspecialchars($product['name'], ENT_QUOTES); ?>">
                            <?php else: ?>
                                <div style="display:flex; min-height:160px; align-items:center; justify-content:center; color:var(--text-secondary);">No image</div>
                            <?php endif; ?>
                        </div>
                        <div class="item-content">
                            <h4><?php echo htmlspecialchars($product['name']); ?></h4>
                            <p class="price">$<?php echo number_format($product['price'], 2); ?></p>
                            <p class="item-desc"><?php echo htmlspecialchars(substr($product['description'] ?? '', 0, 120)); ?>...</p>
                            <div class="product-actions">
                                <button type="button" class="btn btn-sm btn-outline-secondary btn-quick-view">See details</button>
                                <button type="button" class="btn btn-sm btn-primary btn-add-cart">Add to Cart</button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </section>
        </section>
        <?php endif; ?>

        <section class="category-scroller-container">
            <ul class="category-scroller">
                <li class="category-item" data-category="mac"><div class="cat-circle">💻</div><span>Mac</span></li>
                <li class="category-item" data-category="iphone"><div class="cat-circle">📱</div><span>iPhone</span></li>
                <li class="category-item" data-category="ipad"><div class="cat-circle">📝</div><span>iPad</span></li>
                <li class="category-item" data-category="accessories"><div class="cat-circle">🧲</div><span>Accessories</span></li>
            </ul>
        </section>

        <section class="latest-section">
            <div class="section-title">
                <h2>The Latest. <span>Take a look at what's new.</span></h2>
            </div>
            <div class="latest-scroll-wrap">
                <button type="button" class="scroll-btn scroll-left" aria-label="Scroll left"><i class="fas fa-chevron-left"></i></button>
                <div class="latest-row" id="latestRow"> 
                    <a href="iphone.php" class="showcase-item latest-item">
                        <div class="latest-card-media">
                            <img src="images/products/iphone-15-pro_1778609345.webp" alt="iPhone 17 Pro">
                        </div>
                        <div class="item-content">
                            <h4>iPhone 17 Pro</h4>
                            <p>Advanced camera tools, titanium styling, and all-day speed.</p>
                        </div>
                    </a>
                    <a href="mac.php" class="showcase-item latest-item">
                        <div class="latest-card-media">
                            <img src="images/products/macbook-pro-14-inch_1778609906.png" alt="MacBook Pro 14">
                        </div>
                        <div class="item-content">
                            <h4>MacBook Pro 14"</h4>
                            <p>Pro-level speed for video editing, code, and creative workflows.</p>
                        </div>
                    </a>
                    <a href="mac.php" class="showcase-item latest-item">
                        <div class="latest-card-media">
                            <img src="images/products/macbook-air-15-inch_1778609873.png" alt="MacBook Air 15">
                        </div>
                        <div class="item-content">
                            <h4>MacBook Air 15"</h4>
                            <p>Thin, light, and ready for everything with long battery life.</p>
                        </div>
                    </a>
                    <a href="ipad.php" class="showcase-item latest-item">
                        <div class="latest-card-media">
                            <img src="images/products/ipad-pro-12-9-inch_1778609729.webp" alt="iPad Pro 12.9">
                        </div>
                        <div class="item-content">
                            <h4>iPad Pro 12.9"</h4>
                            <p>Large Liquid Retina XDR display for pro-level creativity.</p>
                        </div>
                    </a>
                    <a href="ipad.php" class="showcase-item latest-item">
                        <div class="latest-card-media">
                            <img src="images/products/ipad-pro-11-inch_1778609692.png" alt="iPad Pro 11">
                        </div>
                        <div class="item-content">
                            <h4>iPad Pro 11"</h4>
                            <p>Portable pro performance with Apple Pencil support.</p>
                        </div>
                    </a>
                    <a href="accessories.php" class="showcase-item latest-item">
                        <div class="latest-card-media">
                            <img src="images/products/apple-pencil-2nd-gen_1778609464.png" alt="Apple Pencil 2nd Gen">
                        </div>
                        <div class="item-content">
                            <h4>Apple Pencil (2nd Gen)</h4>
                            <p>Precision drawing and note-taking for iPad Pro.</p>
                        </div>
                    </a>
                </div>
                <button type="button" class="scroll-btn scroll-right" aria-label="Scroll right"><i class="fas fa-chevron-right"></i></button>
            </div>
        </section>

        <section class="mac-section category-section" data-category="mac">
            <div class="section-title">
                <h2>Mac. <span>Mind-blowing. Head-turning.</span></h2>
                <a href="mac.php" class="see-more-btn">See more</a>
            </div>
            <div class="mac-row">
                <a href="mac.php" class="mac-item">
                    <div class="mac-media">
                        <img src="images/products/macbook-air-13-inch_1778609836.png" alt="MacBook Air 13">
                    </div>
                    <div class="mac-content">
                        <h4>MacBook Air 13"</h4>
                        <p>Supercharged by M2 chip. Up to 18 hours battery life.</p>
                        <p class="price">From $1099</p>
                    </div>
                </a>
                <a href="mac.php" class="mac-item">
                    <div class="mac-media">
                        <img src="images/products/macbook-pro-14-inch_1778609906.png" alt="MacBook Pro 14">
                    </div>
                    <div class="mac-content">
                        <h4>MacBook Pro 14"</h4>
                        <p>Powered by M3 chip. Pro performance in a portable design.</p>
                        <p class="price">From $1599</p>
                    </div>
                </a>
                <a href="mac.php" class="mac-item">
                    <div class="mac-media">
                        <img src="images/products/macbook-air-15-inch_1778609873.png" alt="MacBook Air 15">
                    </div>
                    <div class="mac-content">
                        <h4>MacBook Air 15"</h4>
                        <p>Larger display, same thin design. All-day battery life.</p>
                        <p class="price">From $1299</p>
                    </div>
                </a>
            </div>
        </section>

        <section class="product-section category-section" data-category="iphone">
            <div class="section-title">
                <h2>iPhone. <span>Fast, sharp, and pro-ready.</span></h2>
                <a href="iphone.php" class="see-more-btn">See more</a>
            </div>
            <div class="product-row">
                <a href="iphone.php" class="product-item">
                    <div class="product-media">
                        <img src="images/products/iphone-15-pro_1778609345.webp" alt="iPhone 15 Pro">
                    </div>
                    <div class="product-content">
                        <h4>iPhone 15 Pro</h4>
                        <p>Titanium frame, pro camera system, and next-level performance.</p>
                        <p class="price">From $999</p>
                    </div>
                </a>
                <a href="iphone.php" class="product-item">
                    <div class="product-media">
                        <img src="images/products/iphone-15-pro_1778609345.webp" alt="iPhone 15">
                    </div>
                    <div class="product-content">
                        <h4>iPhone 15</h4>
                        <p>All-day battery, powerful chipset, and vibrant display.</p>
                        <p class="price">From $799</p>
                    </div>
                </a>
                <a href="iphone.php" class="product-item">
                    <div class="product-media">
                        <img src="images/products/iphone-11_1778609274.webp" alt="iPhone 14">
                    </div>
                    <div class="product-content">
                        <h4>iPhone 14</h4>
                        <p>Reliable performance with great camera and battery life.</p>
                        <p class="price">From $699</p>
                    </div>
                </a>
            </div>
        </section>

        <section class="product-section category-section" data-category="ipad">
            <div class="section-title">
                <h2>iPad. <span>Powerful. Portable. Perfect.</span></h2>
                <a href="ipad.php" class="see-more-btn">See more</a>
            </div>
            <div class="product-row">
                <a href="ipad.php" class="product-item">
                    <div class="product-media">
                        <img src="images/products/ipad-pro-12-9-inch_1778609729.webp" alt="iPad Pro 12.9">
                    </div>
                    <div class="product-content">
                        <h4>iPad Pro 12.9"</h4>
                        <p>Big Liquid Retina XDR display for pro creativity and productivity.</p>
                        <p class="price">From $1099</p>
                    </div>
                </a>
                <a href="ipad.php" class="product-item">
                    <div class="product-media">
                        <img src="images/products/ipad-pro-11-inch_1778609692.png" alt="iPad Pro 11">
                    </div>
                    <div class="product-content">
                        <h4>iPad Pro 11"</h4>
                        <p>Portable performance, Apple Pencil support, and pro apps.</p>
                        <p class="price">From $799</p>
                    </div>
                </a>
                <a href="ipad.php" class="product-item">
                    <div class="product-media">
                        <img src="images/products/ipad-air_1778609666.png" alt="iPad Air">
                    </div>
                    <div class="product-content">
                        <h4>iPad Air</h4>
                        <p>Everyday power in a colorful, slim design.</p>
                        <p class="price">From $599</p>
                    </div>
                </a>
            </div>
        </section>

        <section class="product-section category-section" data-category="accessories">
            <div class="section-title">
                <h2>Accessories. <span>Complete your setup.</span></h2>
                <a href="accessories.php" class="see-more-btn">See more</a>
            </div>
            <div class="product-row">
                <a href="accessories.php" class="product-item">
                    <div class="product-media">
                        <img src="images/products/apple-pencil-2nd-gen_1778609464.png" alt="Apple Pencil 2nd Gen">
                    </div>
                    <div class="product-content">
                        <h4>Apple Pencil 2nd Gen</h4>
                        <p>Precision drawing and natural note-taking for iPad.</p>
                        <p class="price">From $129</p>
                    </div>
                </a>
                <a href="accessories.php" class="product-item">
                    <div class="product-media">
                        <img src="images/products/magsafe-charger_1778609536.webp" alt="MagSafe Charger">
                    </div>
                    <div class="product-content">
                        <h4>MagSafe Charger</h4>
                        <p>Fast wireless charging for iPhone and AirPods.</p>
                        <p class="price">From $49</p>
                    </div>
                </a>
                <a href="accessories.php" class="product-item">
                    <div class="product-media">
                        <img src="images/products/airpods-3rd-gen_1778609591.png" alt="AirPods 3rd Gen">
                    </div>
                    <div class="product-content">
                        <h4>AirPods 3rd Gen</h4>
                        <p>Spatial audio, all-day comfort, and rich sound.</p>
                        <p class="price">From $179</p>
                    </div>
                </a>
            </div>
        </section>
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
                        <li><a href="contact.php">Contact Support</a></li>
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

        const latestRow = document.getElementById('latestRow');
        const btnLeft = document.querySelector('.scroll-left');
        const btnRight = document.querySelector('.scroll-right');
        const categoryItems = document.querySelectorAll('.category-item');
        const categorySections = document.querySelectorAll('.category-section');

        function scrollLatest(amount) {
            if (!latestRow) return;
            if (typeof latestRow.scrollBy === 'function') {
                latestRow.scrollBy({ left: amount, behavior: 'smooth' });
            } else {
                latestRow.scrollLeft += amount;
            }
        }

        if (btnLeft && btnRight && latestRow) {
            btnLeft.type = 'button';
            btnRight.type = 'button';

            btnLeft.addEventListener('click', (event) => {
                event.preventDefault();
                scrollLatest(-latestRow.offsetWidth * 0.72);
            });

            btnRight.addEventListener('click', (event) => {
                event.preventDefault();
                scrollLatest(latestRow.offsetWidth * 0.72);
            });
        }

        function resetCategoryFilter() {
            categoryItems.forEach((item) => item.classList.remove('active'));
            categorySections.forEach((section) => {
                section.style.display = '';
            });
        }

        categoryItems.forEach((item) => {
            item.addEventListener('click', () => {
                const selected = item.dataset.category;
                const isActive = item.classList.contains('active');

                if (isActive) {
                    resetCategoryFilter();
                    return;
                }

                categoryItems.forEach((other) => other.classList.toggle('active', other === item));
                categorySections.forEach((section) => {
                    section.style.display = section.dataset.category === selected ? '' : 'none';
                });
            });
        });
        
        // Quick-view handled inline; add-to-cart is centralized in js/storefront-handlers.js
    </script>
</body>
</html>