<?php
session_start();
require_once __DIR__ . '/connect.php';

if (!isset($connection)) {
    header('Location: index.php');
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    header('Location: index.php');
    exit;
}

$stmt = mysqli_prepare($connection, "SELECT p.*, c.name AS category_name, COALESCE(p.stock_quantity, 0) AS stock_quantity_display, COALESCE(NULLIF(p.availability_status, ''), IF(COALESCE(p.stock_quantity, 0) <= 0, 'inactive', 'active')) AS availability_status_display FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
if (!$res || mysqli_num_rows($res) === 0) {
    header('Location: index.php');
    exit;
}

$product = mysqli_fetch_assoc($res);
$product_stock_quantity = (int)($product['stock_quantity_display'] ?? 0);
$product_availability_status = strtolower(trim((string)($product['availability_status_display'] ?? 'active')));
$product_is_buy_disabled = $product_stock_quantity <= 0 || $product_availability_status !== 'active';

function slugify($text) {
    $text = preg_replace('/[^A-Za-z0-9]+/', '-', $text);
    $text = trim($text, '-');
    $text = strtolower($text);
    if ($text === '') return 'product';
    return $text;
}

function normalize_image_path($path) {
    $path = trim((string)$path);
    if ($path === '') {
        return '';
    }

    if (!preg_match('~^(https?:)?/~i', $path) && strpos($path, 'images/') !== 0) {
        $path = 'images/products/' . ltrim($path, '/');
    }

    return $path;
}

function fallback_product_image(string $product_name): string {
    $lookup_key = strtolower(trim($product_name));

    if (strpos($lookup_key, 'iphone 17 pro max') !== false) {
        return 'images/products/iphone-17-pro_1778696526.jpeg';
    }

    if (strpos($lookup_key, 'iphone 17 pro') !== false) {
        return 'images/products/iphone-17-pro_1778696895.webp';
    }

    if (strpos($lookup_key, 'iphone 17 air') !== false) {
        return 'images/products/iphone-12_1778609308.webp';
    }

    if (strpos($lookup_key, 'iphone 17') !== false) {
        return 'images/products/iphone-15_1778696982.webp';
    }

    if (strpos($lookup_key, 'iphone 16 pro max') !== false) {
        return 'images/products/iphone-16-pro-max_1778699308.jpg';
    }

    if (strpos($lookup_key, 'iphone 16 pro') !== false) {
        return 'images/products/iphone-16-pro_1778699372.jpg';
    }

    if (strpos($lookup_key, 'iphone 16 plus') !== false) {
        return 'images/products/iphone-16-plus_1778699027.webp';
    }

    if (strpos($lookup_key, 'iphone 16') !== false) {
        return 'images/products/iphone-16_1778699003.webp';
    }

    if (strpos($lookup_key, 'iphone 15') !== false) {
        return 'images/products/iphone-15_1778696982.webp';
    }

    if (strpos($lookup_key, 'iphone 14') !== false) {
        return 'images/products/iphone-14_1778617583.webp';
    }

    if (strpos($lookup_key, 'iphone 12') !== false) {
        return 'images/products/iphone-12_1778609308.webp';
    }

    if (strpos($lookup_key, 'iphone 11') !== false) {
        return 'images/products/iphone-11_1778609274.webp';
    }

    return '';
}

function find_product_images(array $product) {
    $images = [];

    if (!empty($product['image_url'])) {
        $candidates = preg_split('/[\r\n,;|]+/', (string)$product['image_url']);
        foreach ($candidates as $candidate) {
            $candidate = normalize_image_path($candidate);
            if ($candidate !== '') {
                $full = __DIR__ . '/' . ltrim($candidate, '/');
                if (file_exists($full) && !in_array($candidate, $images, true)) {
                    $images[] = $candidate;
                }
            }
        }
    }

    if (empty($images)) {
        $fallback = fallback_product_image($product['name'] ?? '');
        if ($fallback !== '' && file_exists(__DIR__ . '/' . $fallback)) {
            $images[] = $fallback;
        }
    }

    return $images;
}

$images = find_product_images($product);
$main_image = $images[0] ?? ($product['image_url'] ?: '');

function resolve_product_specs(string $product_name, $existing_specs_json): array {
    $existing = [];
    if (!empty($existing_specs_json)) {
        $decoded = json_decode($existing_specs_json, true);
        if (is_array($decoded) && count($decoded) > 0) {
            return $decoded;
        }
    }

    $lookup = strtolower(trim($product_name));

    $defaults = [
        'iphone 17 pro max' => [
            ['title' => 'Display', 'value' => '6.7‑inch Super Retina XDR'],
            ['title' => 'Chip', 'value' => 'A18 Pro'],
            ['title' => 'Camera', 'value' => '48MP triple-camera system'],
            ['title' => 'Battery', 'value' => 'All‑day battery life'],
        ],
        'iphone 17 pro' => [
            ['title' => 'Display', 'value' => '6.1‑inch Super Retina XDR'],
            ['title' => 'Chip', 'value' => 'A18 Pro'],
            ['title' => 'Camera', 'value' => '48MP dual/tri-camera (model)'],
            ['title' => 'Battery', 'value' => 'Up to all‑day battery life'],
        ],
        'iphone 17' => [
            ['title' => 'Display', 'value' => '6.1‑inch Super Retina XDR'],
            ['title' => 'Chip', 'value' => 'A17/A18 (varies)'],
            ['title' => 'Camera', 'value' => 'Main camera with advanced imaging'],
            ['title' => 'Battery', 'value' => 'All‑day battery life'],
        ],
        'iphone 16' => [
            ['title' => 'Display', 'value' => '6.1‑inch OLED'],
            ['title' => 'Chip', 'value' => 'A16 series'],
            ['title' => 'Camera', 'value' => 'Improved low‑light performance'],
            ['title' => 'Battery', 'value' => 'All‑day battery life'],
        ],
        'iphone 15' => [
            ['title' => 'Display', 'value' => '6.1‑inch OLED'],
            ['title' => 'Chip', 'value' => 'A16'],
            ['title' => 'Camera', 'value' => '48MP main sensor'],
            ['title' => 'Battery', 'value' => 'All‑day battery life'],
        ],
        'iphone 14' => [
            ['title' => 'Display', 'value' => '6.1‑inch Super Retina XDR'],
            ['title' => 'Chip', 'value' => 'A15 Bionic'],
            ['title' => 'Camera', 'value' => '12MP dual-camera system'],
            ['title' => 'Battery', 'value' => 'All‑day battery life'],
        ],
        'iphone 12' => [
            ['title' => 'Display', 'value' => '6.1‑inch Super Retina XDR'],
            ['title' => 'Chip', 'value' => 'A14 Bionic'],
            ['title' => 'Camera', 'value' => '12MP dual-camera system'],
            ['title' => 'Battery', 'value' => 'Long battery life'],
        ],
        'iphone 11' => [
            ['title' => 'Display', 'value' => '6.1‑inch Liquid Retina'],
            ['title' => 'Chip', 'value' => 'A13 Bionic'],
            ['title' => 'Camera', 'value' => '12MP dual-camera system'],
            ['title' => 'Battery', 'value' => 'All‑day battery life'],
        ],
    ];

    foreach ($defaults as $key => $specs) {
        if (strpos($lookup, $key) !== false) {
            return $specs;
        }
    }

    return [];
}

$product_specs = resolve_product_specs($product['name'] ?? '', $product['specs'] ?? '');

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?php echo htmlspecialchars($product['name'] ?? 'Product'); ?> - Pure Apple</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css?v=20260514a">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .product-detail-shell {
            max-width: 1180px;
            margin: 0 auto;
            padding-top: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: calc(100vh - 220px);
        }

        .product-detail-shell .row {
            max-width: 980px;
            width: 100%;
            margin: 0;
        }

        .product-gallery-card {
            background: var(--surface-strong);
            border: 1px solid var(--surface-border);
            border-radius: 18px;
            padding: 12px;
            box-shadow: var(--shadow-soft);
            display: flex;
            flex-direction: column;
            gap: 12px;
            align-items: center;
        }

        [data-theme="dark"] .product-gallery-card {
            background: rgba(24, 24, 24, 0.82);
            border-color: rgba(255, 255, 255, 0.08);
        }

        .product-main-image {
            width: 100%;
            aspect-ratio: 4 / 3;
            max-height: 420px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            border-radius: 12px;
            background: linear-gradient(180deg, rgba(255,255,255,0.98), rgba(250,250,250,0.96));
            padding: 8px;
            grid-column: auto;
        }

        .product-main-image img {
            width: auto;
            height: auto;
            max-width: 78%;
            max-height: 78%;
            display: block;
            margin: 0 auto;
            transition: transform 0.18s ease, opacity 0.18s ease;
        }

        .main-placeholder {
            width: 100%;
            height: 100%;
            min-height: 280px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: var(--text-secondary);
            gap: 8px;
            background: linear-gradient(180deg, rgba(0,0,0,0.02), rgba(255,255,255,0.02));
            border-radius: 10px;
            padding: 12px;
        }

        .main-placeholder .placeholder-text {
            font-size: 0.95rem;
            color: var(--text-secondary);
        }

        .product-thumb.placeholder-thumb {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: var(--text-secondary);
            background: transparent;
        }

        [data-theme="dark"] .product-main-image {
            background: linear-gradient(180deg, rgba(32,32,32,0.95), rgba(20,20,20,0.92));
        }

        .product-main-image img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            padding: 12px;
        }

        .product-thumb {
            width: 72px;
            height: 72px;
            border-radius: 12px;
            border: 1px solid var(--surface-border);
            background: var(--surface-strong);
            padding: 6px;
            overflow: hidden;
            transition: transform 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .product-thumb:hover {
            transform: translateY(-2px);
            border-color: #0d6efd;
            box-shadow: 0 10px 24px rgba(13, 110, 253, 0.18);
        }

        .product-thumb img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            border-radius: 10px;
        }

        .product-info-card {
            padding-top: 18px;
            display: flex;
            flex-direction: column;
            justify-content: flex-start;
            position: relative;
        }

        /* Ensure model name and specs sit visually balanced near the top */
        .product-info-card h1 {
            margin: 0 0 6px 0;
            padding-top: 4px;
            font-size: 1.6rem;
            line-height: 1.04;
            font-weight: 700;
            color: var(--text-main);
        }

        .product-info-card .price {
            margin-top: 6px;
            font-size: 1.05rem;
            font-weight: 700;
            color: var(--text-secondary);
            letter-spacing: 0.01em;
        }

        .product-specs {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 8px 14px;
            margin-top: 12px;
            padding-top: 10px;
            border-top: 1px solid var(--surface-border);
            align-items: start;
            background: transparent;
        }

        .product-specs .spec-row {
            color: var(--text-secondary);
            font-size: 0.95rem;
            display: flex;
            gap: 8px;
            align-items: baseline;
        }

        .product-specs .spec-row strong {
            color: var(--text-main);
            font-weight: 600;
            min-width: 90px;
            display: inline-block;
        }

        @media (max-width: 768px) {
            .product-specs {
                grid-template-columns: 1fr;
            }
            .product-main-image { max-height: 320px; }
            .product-thumb { width: 64px; height: 64px; }
        }

        /* thumbnails row layout (centered below main image) */
        .thumbnails {
            display: flex;
            flex-direction: row;
            gap: 12px;
            align-items: center;
            justify-content: center;
            flex-wrap: wrap;
            padding: 6px 4px;
        }

        .product-thumb.active {
            border-color: #0b61ff;
            box-shadow: 0 8px 24px rgba(11,97,255,0.12);
            transform: translateY(-4px);
        }

        .product-actions .btn-primary {
            background: linear-gradient(180deg,#0b61ff,#044ed1);
            border: none;
            color: #fff;
            padding: 12px 16px;
            font-weight: 700;
            box-shadow: 0 14px 40px rgba(4,78,209,0.12);
        }

        .product-info-actions {
            display: flex;
            gap: 12px;
            margin-top: 18px;
            align-items: center;
        }
    </style>
    <script src="js/support-menu.js" defer></script>
    <script src="js/storefront-handlers.js" defer></script>
    <script>
        const savedTheme = localStorage.getItem('theme');
        const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
        const theme = savedTheme || (prefersDark ? 'dark' : 'light');
        document.documentElement.setAttribute('data-theme', theme);
    </script>
</head>
<body>
    <nav class="navbar premium">
        <div class="nav-container">
            <?php include __DIR__ . '/includes/support-shell.php'; ?>
            <a href="index.php" class="logo"><i class="fab fa-apple me-2"></i><span>Pure Apple</span></a>
            <ul class="nav-links">
                <li><a href="index.php">Store</a></li>
                <li><a href="mac.php">Mac</a></li>
                <li><a href="iphone.php">iPhone</a></li>
                <li><a href="ipad.php">iPad</a></li>
                <li><a href="accessories.php">Accessories</a></li>
            </ul>
        </div>
    </nav>

    <main class="content container py-5 product-detail-shell">
        <div class="row g-4 align-items-start">
            <div class="col-12">
                <div class="product-gallery-card">
                    <div class="main-image mb-3 product-main-image">
                        <?php if ($main_image): ?>
                            <img id="mainImage" src="<?php echo htmlspecialchars($main_image); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                        <?php else: ?>
                            <div class="main-placeholder" aria-hidden="true">
                                <svg width="64" height="64" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                    <rect x="3" y="5" width="18" height="14" rx="2" stroke="currentColor" stroke-width="1.2" fill="none" opacity="0.12"/>
                                    <path d="M8 11l2 2 3-3 5 5" stroke="currentColor" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round" opacity="0.18"/>
                                </svg>
                                <div class="placeholder-text">Image coming soon</div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="thumbnails">
                        <?php if (!empty($images)): ?>
                            <?php foreach ($images as $img): ?>
                                <div class="product-thumb" title="Open photo">
                                    <img src="<?php echo htmlspecialchars($img); ?>" alt="thumb">
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="product-thumb placeholder-thumb" title="No photo">
                                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                    <rect x="3" y="5" width="18" height="14" rx="2" stroke="currentColor" stroke-width="1.2" fill="none" opacity="0.14"/>
                                </svg>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="col-12 product-info-card">
                <h1><?php echo htmlspecialchars($product['name']); ?></h1>
                <p class="price">$<?php echo number_format($product['price'], 2); ?></p>
                <p><?php echo nl2br(htmlspecialchars($product['description'] ?: 'No description available.')); ?></p>

                <?php if (!empty($product_specs)): ?>
                    <div class="product-specs" aria-label="Product specifications">
                        <?php foreach ($product_specs as $spec): ?>
                            <div class="spec-row"><strong><?php echo htmlspecialchars($spec['title']); ?>:</strong> <?php echo htmlspecialchars($spec['value']); ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <?php if ($product_is_buy_disabled): ?>
                    <p class="mt-3 mb-0"><span class="inventory-status-badge inventory-status-badge-out">Out of Stock</span></p>
                <?php elseif ($product_stock_quantity <= 3): ?>
                    <p class="mt-3 mb-0"><span class="inventory-status-badge inventory-status-badge-low">Only <?php echo $product_stock_quantity; ?> left - Low Stock!</span></p>
                <?php else: ?>
                    <p class="mt-3 mb-0"><span class="inventory-status-badge inventory-status-badge-active"><?php echo $product_stock_quantity; ?> available</span></p>
                <?php endif; ?>
                <div class="product-info-actions">
                    <button id="addCartBtn" class="btn btn-primary" <?php echo $product_is_buy_disabled ? 'disabled aria-disabled="true"' : ''; ?>><?php echo $product_is_buy_disabled ? 'Unavailable' : 'Add to Cart'; ?></button>
                    <a href="javascript:history.back()" class="btn btn-outline-secondary">Back</a>
                </div>
            </div>
        </div>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const addCartButton = document.getElementById('addCartBtn');
            const thumbEls = Array.from(document.querySelectorAll('.product-thumb'));
            thumbEls.forEach((thumb) => {
                thumb.addEventListener('click', () => {
                    const img = thumb.querySelector('img');
                    const main = document.getElementById('mainImage');
                    if (main && img) main.src = img.src;
                    thumbEls.forEach(t => t.classList.remove('active'));
                    thumb.classList.add('active');
                });
            });
            // initialize first thumbnail as active
            if (thumbEls.length > 0) {
                thumbEls[0].classList.add('active');
            }

            addCartButton?.addEventListener('click', async () => {
                if (addCartButton.disabled) return;
                if (typeof window.storefrontAddToCart === 'function') {
                    await window.storefrontAddToCart(<?php echo (int)$product['id']; ?>, '<?php echo addslashes($product['name']); ?>');
                    return;
                }
                // fallback: original behavior
                try {
                    const res = await fetch('add_to_cart.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ product_id: Number(<?php echo (int)$product['id']; ?>) })
                    });
                    const data = await res.json();
                    if (res.ok && data.success) {
                        alert(data.message || 'Added to cart');
                        window.location.reload();
                    } else {
                        alert(data.message || 'Could not add to cart');
                    }
                } catch (e) {
                    alert('Unable to add to cart right now');
                }
            });
        });
    </script>
    
</body>
</html>
