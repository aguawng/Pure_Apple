<?php
session_start();
require_once __DIR__ . '/connect.php';

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
    $cart_key = (string)$product_id;

    if ($action === 'clear') {
        $_SESSION['cart'] = [];
    } elseif ($action === 'checkout') {
        if (empty($_SESSION['cart'])) {
            $_SESSION['checkout_message'] = 'Your cart is empty. Add products before checkout.';
            $_SESSION['checkout_message_success'] = false;
        } elseif (!isset($_SESSION['user_id'])) {
            $_SESSION['checkout_message'] = 'Please sign in to place your order.';
            $_SESSION['checkout_message_success'] = false;
        } else {
            $user_id = (int)$_SESSION['user_id'];
            $total = 0;

            foreach ($_SESSION['cart'] as $cart_item) {
                $total += ((int)$cart_item['quantity']) * ((float)$cart_item['price']);
            }

            $address_parts = [
                trim($_SESSION['user_address_line1'] ?? ''),
                trim($_SESSION['user_address_line2'] ?? ''),
                trim($_SESSION['user_city'] ?? ''),
                trim($_SESSION['user_state'] ?? ''),
                trim($_SESSION['user_postal_code'] ?? '')
            ];
            $address_parts = array_filter($address_parts, static function ($part) {
                return $part !== '';
            });
            $shipping_address = implode(', ', $address_parts);

            $order_saved = false;
            $inventory_error = '';
            mysqli_begin_transaction($connection);

            $order_stmt = mysqli_prepare($connection, 'INSERT INTO orders (user_id, total, status, shipping_address) VALUES (?, ?, ?, ?)');
            if ($order_stmt) {
                $status = 'pending';
                mysqli_stmt_bind_param($order_stmt, 'idss', $user_id, $total, $status, $shipping_address);

                if (mysqli_stmt_execute($order_stmt)) {
                    $order_id = (int)mysqli_insert_id($connection);
                    $item_stmt = mysqli_prepare($connection, 'INSERT INTO order_items (order_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)');

                    if ($item_stmt) {
                        $order_saved = true;

                        foreach ($_SESSION['cart'] as $cart_item) {
                            $product_id = (int)($cart_item['id'] ?? 0);
                            $quantity = (int)($cart_item['quantity'] ?? 0);
                            $unit_price = (float)($cart_item['price'] ?? 0);

                            if ($product_id <= 0 || $quantity <= 0) {
                                $order_saved = false;
                                break;
                            }

                            $stock_stmt = mysqli_prepare($connection, "SELECT name, COALESCE(stock_quantity, 0) AS stock_quantity, COALESCE(NULLIF(availability_status, ''), IF(COALESCE(stock_quantity, 0) <= 0, 'inactive', 'active')) AS availability_status FROM products WHERE id = ? LIMIT 1 FOR UPDATE");
                            if (!$stock_stmt) {
                                $order_saved = false;
                                $inventory_error = 'Unable to verify inventory right now.';
                                break;
                            }

                            mysqli_stmt_bind_param($stock_stmt, 'i', $product_id);
                            mysqli_stmt_execute($stock_stmt);
                            $stock_res = mysqli_stmt_get_result($stock_stmt);
                            $stock_row = $stock_res ? mysqli_fetch_assoc($stock_res) : null;
                            mysqli_stmt_close($stock_stmt);

                            if (!$stock_row) {
                                $order_saved = false;
                                $inventory_error = 'One item in your cart is no longer available.';
                                break;
                            }

                            $available_stock = (int)($stock_row['stock_quantity'] ?? 0);
                            $availability_status = strtolower(trim((string)($stock_row['availability_status'] ?? 'active')));

                            if ($availability_status !== 'active' || $available_stock < $quantity) {
                                $order_saved = false;
                                $inventory_error = (string)($stock_row['name'] ?? 'A product') . ' does not have enough stock for checkout.';
                                break;
                            }

                            mysqli_stmt_bind_param($item_stmt, 'iiid', $order_id, $product_id, $quantity, $unit_price);
                            if (!mysqli_stmt_execute($item_stmt)) {
                                $order_saved = false;
                                break;
                            }

                            $stock_update_stmt = mysqli_prepare($connection, "UPDATE products SET stock_quantity = stock_quantity - ?, availability_status = CASE WHEN (stock_quantity - ?) <= 0 THEN 'inactive' ELSE availability_status END WHERE id = ? AND stock_quantity >= ?");
                            if (!$stock_update_stmt) {
                                $order_saved = false;
                                $inventory_error = 'Unable to update inventory right now.';
                                break;
                            }

                            mysqli_stmt_bind_param($stock_update_stmt, 'iiii', $quantity, $quantity, $product_id, $quantity);
                            if (!mysqli_stmt_execute($stock_update_stmt) || mysqli_stmt_affected_rows($stock_update_stmt) <= 0) {
                                $order_saved = false;
                                $inventory_error = 'Stock changed during checkout. Please review your cart and try again.';
                                mysqli_stmt_close($stock_update_stmt);
                                break;
                            }
                            mysqli_stmt_close($stock_update_stmt);
                        }

                        mysqli_stmt_close($item_stmt);
                    }
                }

                mysqli_stmt_close($order_stmt);
            }

            if ($order_saved) {
                mysqli_commit($connection);
                $_SESSION['checkout_message'] = 'Order placed successfully! 🎉 We will deliver your items within 3-5 business days.';
                $_SESSION['checkout_message_success'] = true;
                $_SESSION['cart'] = [];
            } else {
                mysqli_rollback($connection);
                $_SESSION['checkout_message'] = $inventory_error !== '' ? $inventory_error : 'Checkout failed. Please try again.';
                $_SESSION['checkout_message_success'] = false;
            }
        }
    } elseif ($product_id > 0 && isset($_SESSION['cart'][$cart_key])) {
        if ($action === 'remove') {
            unset($_SESSION['cart'][$cart_key]);
        }

        if ($action === 'update') {
            $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;
            if ($quantity <= 0) {
                unset($_SESSION['cart'][$cart_key]);
            } else {
                $stock_stmt = mysqli_prepare($connection, "SELECT COALESCE(stock_quantity, 0) AS stock_quantity, COALESCE(NULLIF(availability_status, ''), IF(COALESCE(stock_quantity, 0) <= 0, 'inactive', 'active')) AS availability_status FROM products WHERE id = ? LIMIT 1");
                $available_stock = 0;
                $availability_status = 'inactive';

                if ($stock_stmt) {
                    mysqli_stmt_bind_param($stock_stmt, 'i', $product_id);
                    mysqli_stmt_execute($stock_stmt);
                    $stock_res = mysqli_stmt_get_result($stock_stmt);
                    $stock_row = $stock_res ? mysqli_fetch_assoc($stock_res) : null;
                    mysqli_stmt_close($stock_stmt);

                    if ($stock_row) {
                        $available_stock = (int)($stock_row['stock_quantity'] ?? 0);
                        $availability_status = strtolower(trim((string)($stock_row['availability_status'] ?? 'inactive')));
                    }
                }

                if ($availability_status !== 'active' || $available_stock <= 0) {
                    unset($_SESSION['cart'][$cart_key]);
                    $_SESSION['checkout_message'] = 'Item removed from cart because it is out of stock.';
                    $_SESSION['checkout_message_success'] = false;
                } else {
                    $_SESSION['cart'][$cart_key]['quantity'] = min($quantity, min($available_stock, 99));
                }
            }
        }
    }

    header('Location: cart.php');
    exit;
}

$cart = $_SESSION['cart'];
$checkout_message = $_SESSION['checkout_message'] ?? '';
$checkout_is_success = isset($_SESSION['checkout_message_success']) ? (bool)$_SESSION['checkout_message_success'] : false;
if ($checkout_message !== '') {
    unset($_SESSION['checkout_message']);
    unset($_SESSION['checkout_message_success']);
}

$cart_count = 0;
$subtotal = 0;

foreach ($cart as $item) {
    $qty = (int)$item['quantity'];
    $price = (float)$item['price'];
    $cart_count += $qty;
    $subtotal += ($qty * $price);
}

$is_logged_in = isset($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Cart - Pure Apple</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css?v=20260422a">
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
                <?php if ($is_logged_in): ?>
                    <a href="profile.php" class="icon-btn" aria-label="Profile"><i class="fas fa-user-circle"></i></a>
                <?php else: ?>
                    <a href="login.php" class="icon-btn" aria-label="Profile"><i class="fas fa-user-circle"></i></a>
                <?php endif; ?>
                <button id="theme-toggle" class="icon-btn" aria-label="Toggle Theme"><i class="fas fa-moon"></i></button>
            </div>
        </div>
    </nav>

    <main class="content">
        <header class="store-header">
            <h1>Your Cart</h1>
            <p class="store-subtext">Review your items and update quantity before checkout.</p>
        </header>

        <?php if ($checkout_message !== ''): ?>
            <div class="alert <?php echo $checkout_is_success ? 'alert-success' : 'alert-warning'; ?>" role="alert">
                <?php echo htmlspecialchars($checkout_message); ?>
            </div>
        <?php endif; ?>

        <?php if (count($cart) > 0): ?>
            <section class="cart-layout">
                <div class="cart-items-panel">
                    <?php foreach ($cart as $item):
                        $line_total = (float)$item['price'] * (int)$item['quantity'];
                    ?>
                        <article class="cart-item-row">
                            <div class="cart-item-image-wrap">
                                <?php if (!empty($item['image_url'])): ?>
                                    <img src="<?php echo htmlspecialchars($item['image_url']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>">
                                <?php else: ?>
                                    <div class="cart-no-image">No image</div>
                                <?php endif; ?>
                            </div>
                            <div class="cart-item-main">
                                <h4><?php echo htmlspecialchars($item['name']); ?></h4>
                                <p class="price mb-2">$<?php echo number_format((float)$item['price'], 2); ?></p>
                                <div class="cart-item-actions">
                                    <form method="post" class="cart-qty-form">
                                        <input type="hidden" name="action" value="update">
                                        <input type="hidden" name="product_id" value="<?php echo (int)$item['id']; ?>">
                                        <input type="number" class="form-control form-control-sm" name="quantity" min="1" max="99" value="<?php echo (int)$item['quantity']; ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-primary">Update</button>
                                    </form>
                                    <form method="post">
                                        <input type="hidden" name="action" value="remove">
                                        <input type="hidden" name="product_id" value="<?php echo (int)$item['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Remove</button>
                                    </form>
                                </div>
                            </div>
                            <div class="cart-line-total">$<?php echo number_format($line_total, 2); ?></div>
                        </article>
                    <?php endforeach; ?>
                </div>

                <aside class="cart-summary-panel">
                    <h3>Order Summary</h3>
                    <div class="summary-row">
                        <span>Items</span>
                        <strong><?php echo $cart_count; ?></strong>
                    </div>
                    <div class="summary-row">
                        <span>Subtotal</span>
                        <strong>$<?php echo number_format($subtotal, 2); ?></strong>
                    </div>
                    <div class="summary-row">
                        <span>Shipping</span>
                        <strong>Calculated at checkout</strong>
                    </div>
                    <hr>
                    <div class="summary-row total-row">
                        <span>Total</span>
                        <strong>$<?php echo number_format($subtotal, 2); ?></strong>
                    </div>
                    <form method="post" class="mt-3">
                        <input type="hidden" name="action" value="checkout">
                        <button type="submit" class="btn btn-primary w-100">Checkout</button>
                    </form>
                    <form method="post" class="mt-3">
                        <input type="hidden" name="action" value="clear">
                        <button type="submit" class="btn btn-outline-secondary w-100">Clear Cart</button>
                    </form>
                </aside>
            </section>
        <?php else: ?>
            <div class="text-center py-5">
                <p class="store-subtext">Your cart is empty.</p>
                <a href="index.php" class="btn btn-primary mt-2">Continue Shopping</a>
            </div>
        <?php endif; ?>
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
