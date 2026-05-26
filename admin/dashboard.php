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

if (empty($_SESSION['csrf_token_admin'])) {
    try {
        $_SESSION['csrf_token_admin'] = bin2hex(random_bytes(32));
    } catch (Exception $e) {
        $_SESSION['csrf_token_admin'] = substr(md5(uniqid('', true)), 0, 32);
    }
}
$admin_csrf = $_SESSION['csrf_token_admin'];

$message = '';
$message_type = 'error';
$category_message = '';
$product_message = '';
$spec_message = '';

if (!isset($_SESSION['admin_notification_seen_keys']) || !is_array($_SESSION['admin_notification_seen_keys'])) {
    $_SESSION['admin_notification_seen_keys'] = [];
}

function make_slug($text) {
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    $text = preg_replace('~[^-\w]+~', '', $text);
    $text = trim($text, '-');
    $text = preg_replace('~-+~', '-', $text);
    $text = strtolower($text);
    return empty($text) ? 'item-' . time() : $text;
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

function upload_product_images(array $files, string $slug): array {
    $saved = [];
    if (empty($files['name']) || !is_array($files['name'])) {
        return $saved;
    }

    $upload_dir = '../images/products/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }

    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $count = min(count($files['name']), 5);

    for ($i = 0; $i < $count; $i++) {
        if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== 0) {
            continue;
        }

        $original_name = $files['name'][$i] ?? '';
        $tmp_name = $files['tmp_name'][$i] ?? '';
        $file_extension = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
        if (!in_array($file_extension, $allowed_extensions, true) || $tmp_name === '') {
            continue;
        }

        $file_name = $slug . '_' . ($i + 1) . '_' . time() . '.' . $file_extension;
        $target_file = $upload_dir . $file_name;
        if (move_uploaded_file($tmp_name, $target_file)) {
            $saved[] = 'images/products/' . $file_name;
        }
    }

    return $saved;
}

function first_image_from_url($image_url) {
    $parts = preg_split('/[\r\n,;|]+/', (string)$image_url);
    foreach ($parts as $part) {
        $part = normalize_image_path($part);
        if ($part !== '') {
            return $part;
        }
    }
    return '';
}

function build_notification_key(array $notification): string {
    return (string)($notification['key'] ?? '');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'mark_notifications_seen') {
        $posted_csrf = $_POST['csrf_token_admin'] ?? '';
        if (!hash_equals($admin_csrf, (string)$posted_csrf)) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Invalid request token.']);
            exit();
        }

        $posted_keys = $_POST['notification_keys'] ?? [];
        if (!is_array($posted_keys)) {
            $posted_keys = [$posted_keys];
        }

        $clean_keys = [];
        foreach ($posted_keys as $posted_key) {
            $posted_key = trim((string)$posted_key);
            if ($posted_key !== '') {
                $clean_keys[] = $posted_key;
            }
        }

        if (!empty($clean_keys)) {
            $_SESSION['admin_notification_seen_keys'] = array_values(array_unique(array_merge($_SESSION['admin_notification_seen_keys'], $clean_keys)));

            // If any support message keys were marked, update their status in DB to 'read'
            $support_ids = [];
            foreach ($clean_keys as $ck) {
                if (strpos($ck, 'support-') === 0) {
                    $id = (int)substr($ck, strlen('support-'));
                    if ($id > 0) $support_ids[] = $id;
                }
            }
            if (!empty($support_ids)) {
                $ids_safe = implode(',', array_map('intval', $support_ids));
                mysqli_query($connection, "UPDATE support_messages SET status='read' WHERE id IN ($ids_safe)");
            }
        }

        header('Content-Type: application/json');
        echo json_encode(['success' => true]);
        exit();
    }

    if ($action === 'add_category') {
        $name = mysqli_real_escape_string($connection, trim($_POST['name']));
        $description = mysqli_real_escape_string($connection, trim($_POST['description']));
        $slug = make_slug($name);

        if ($name === '') {
            $category_message = 'Category name is required.';
        } else {
            $insert = "INSERT INTO categories (name, slug, description) VALUES ('$name', '$slug', '$description')";
            if (mysqli_query($connection, $insert)) {
                $category_message = 'Category added successfully.';
            } else {
                $category_message = 'Unable to add category: ' . mysqli_error($connection);
            }
        }
    }

if ($action === 'add_product') {
    $name = mysqli_real_escape_string($connection, trim($_POST['name']));
    $product_name = mysqli_real_escape_string($connection, trim($_POST['product_name'] ?? $_POST['name'] ?? ''));
    $phone_model = mysqli_real_escape_string($connection, trim($_POST['phone_model'] ?? $_POST['name'] ?? ''));
    $stock_quantity = max(0, intval($_POST['stock_quantity'] ?? 0));
    $category_id = intval($_POST['category_id']);
    $description = mysqli_real_escape_string($connection, trim($_POST['description']));
    $price = floatval($_POST['price']);
    $slug = make_slug($name);
    $availability_status = $stock_quantity <= 0 ? 'inactive' : 'active';

    $uploaded_images = upload_product_images($_FILES['images'] ?? [], $slug);
    $image_url = implode(',', $uploaded_images);

    // Collect specifications
    $specs = [];
    $spec_titles = $_POST['spec_title'] ?? [];
    $spec_values = $_POST['spec_value'] ?? [];
    for ($i = 0; $i < count($spec_titles); $i++) {
        $title = trim($spec_titles[$i]);
        $value = trim($spec_values[$i]);
        if ($title !== '' && $value !== '') {
            $specs[] = ['title' => $title, 'value' => $value];
        }
    }
    $specs_json = json_encode($specs);

    if ($name === '' || $category_id <= 0) {
        $product_message = 'Product name and category are required.';
    } else {
        $insert = "INSERT INTO products (category_id, name, product_name, phone_model, slug, description, price, image_url, specs, stock_quantity, availability_status) VALUES ($category_id, '$name', '$product_name', '$phone_model', '$slug', '$description', $price, '$image_url', '$specs_json', $stock_quantity, '$availability_status')";
        if (mysqli_query($connection, $insert)) {
            $product_message = 'Product added successfully.';
        } else {
            $product_message = 'Unable to add product: ' . mysqli_error($connection);
        }
    }
}

    if ($action === 'delete_product') {
        $product_id = intval($_POST['product_id']);
        if ($product_id > 0) {
            mysqli_query($connection, "DELETE FROM products WHERE id=$product_id");
            $product_message = 'Product deleted.';
        }
    }

    if ($action === 'delete_category') {
        $category_id = intval($_POST['category_id']);
        if ($category_id > 0) {
            mysqli_query($connection, "DELETE FROM categories WHERE id=$category_id");
            $category_message = 'Category deleted.';
        }
    }

    if ($action === 'update_product_stock') {
        $posted_csrf = $_POST['csrf_token_admin'] ?? '';
        if (!hash_equals($admin_csrf, (string)$posted_csrf)) {
            $product_message = 'Invalid inventory update token.';
        } else {
            $product_id = intval($_POST['product_id'] ?? 0);
            $stock_quantity = max(0, intval($_POST['stock_quantity'] ?? 0));

            if ($product_id <= 0) {
                $product_message = 'Invalid product for stock update.';
            } else {
                $status_for_stock = $stock_quantity <= 0 ? 'inactive' : 'active';
                $stmt_stock = mysqli_prepare($connection, 'UPDATE products SET stock_quantity = ?, availability_status = ? WHERE id = ?');
                if ($stmt_stock) {
                    mysqli_stmt_bind_param($stmt_stock, 'isi', $stock_quantity, $status_for_stock, $product_id);
                    if (mysqli_stmt_execute($stmt_stock)) {
                        $product_message = 'Stock updated successfully.';
                    } else {
                        $product_message = 'Unable to update stock right now.';
                    }
                    mysqli_stmt_close($stmt_stock);
                } else {
                    $product_message = 'Unable to update stock right now.';
                }
            }
        }
    }

    if ($action === 'toggle_product_availability') {
        $posted_csrf = $_POST['csrf_token_admin'] ?? '';
        if (!hash_equals($admin_csrf, (string)$posted_csrf)) {
            $product_message = 'Invalid availability update token.';
        } else {
            $product_id = intval($_POST['product_id'] ?? 0);
            $requested_status = strtolower(trim((string)($_POST['availability_status'] ?? '')));
            $allowed_status = ['active', 'inactive'];

            if ($product_id <= 0 || !in_array($requested_status, $allowed_status, true)) {
                $product_message = 'Invalid product availability update.';
            } else {
                $stmt_toggle = mysqli_prepare($connection, 'UPDATE products SET availability_status = ? WHERE id = ?');
                if ($stmt_toggle) {
                    mysqli_stmt_bind_param($stmt_toggle, 'si', $requested_status, $product_id);
                    if (mysqli_stmt_execute($stmt_toggle)) {
                        $product_message = 'Availability status updated.';
                    } else {
                        $product_message = 'Unable to update availability status right now.';
                    }
                    mysqli_stmt_close($stmt_toggle);
                } else {
                    $product_message = 'Unable to update availability status right now.';
                }
            }
        }
    }

    if ($action === 'update_order_status') {
        $posted_csrf = $_POST['csrf_token_admin'] ?? '';
        if (!hash_equals($admin_csrf, (string)$posted_csrf)) {
            $message = 'Invalid request token.';
        } else {
            $order_id = intval($_POST['order_id'] ?? 0);
            $new_status = strtolower(trim((string)($_POST['order_status'] ?? '')));

            $allowed = ['pending', 'processing', 'delivered'];
            if ($order_id <= 0 || !in_array($new_status, $allowed, true)) {
                $message = 'Invalid status update.';
            } else {
                // Fetch current status from the existing `status` column
                $cur = mysqli_prepare($connection, 'SELECT status FROM orders WHERE id = ? LIMIT 1');

                if ($cur) {
                    mysqli_stmt_bind_param($cur, 'i', $order_id);
                    mysqli_stmt_execute($cur);
                    $res = mysqli_stmt_get_result($cur);
                    $row = $res ? mysqli_fetch_assoc($res) : null;
                    mysqli_stmt_close($cur);
                } else {
                    $row = null;
                }

                $current = strtolower(preg_replace('/[^a-z0-9]+/', '-', trim((string)($row['status'] ?? 'pending'))));
                $current = trim($current, '-');
                if ($current === 'placed') {
                    $current = 'pending';
                }

                $next = [
                    'pending' => 'processing',
                    'processing' => 'delivered',
                    'delivered' => null,
                ];

                $allowed_transition = ($new_status === $current) || ($next[$current] !== null && $new_status === $next[$current]);

                if (!$allowed_transition) {
                    $message = 'Status change not allowed. Follow the workflow: Pending → Processing → Delivered.';
                } else {
                    // Update the existing `status` column only
                    $updated = false;
                    $stmt3 = @mysqli_prepare($connection, 'UPDATE orders SET status = ? WHERE id = ?');
                    if ($stmt3) {
                        mysqli_stmt_bind_param($stmt3, 'si', $new_status, $order_id);
                        if (@mysqli_stmt_execute($stmt3)) {
                            $updated = true;
                        }
                        mysqli_stmt_close($stmt3);
                    }

                    if ($updated) {
                        $message = 'Order status updated successfully.';
                        $message_type = 'success';
                    } else {
                        $mysqli_err = mysqli_error($connection);
                        $message = 'Unable to update order status right now.' . ($mysqli_err ? ' DB: ' . $mysqli_err : '');
                        $message_type = 'error';

                        // Debug: write a safe log entry for investigation (exclude CSRF tokens)
                        $logDir = __DIR__ . '/logs';
                        if (!is_dir($logDir)) {
                            @mkdir($logDir, 0755, true);
                        }
                        $logFile = $logDir . '/status_debug.log';
                        $post_copy = $_POST;
                        if (isset($post_copy['csrf_token_admin'])) { unset($post_copy['csrf_token_admin']); }
                        if (isset($post_copy['action'])) { unset($post_copy['action']); }
                        $logEntry = [
                            'time' => date('c'),
                            'order_id' => $order_id,
                            'attempted_status' => $new_status,
                            'post' => $post_copy,
                            'mysqli_error' => $mysqli_err,
                            'errno' => mysqli_errno($connection),
                        ];
                        @file_put_contents($logFile, json_encode($logEntry, JSON_UNESCAPED_SLASHES) . PHP_EOL, FILE_APPEND | LOCK_EX);
                    }
                }
            }
        }
    }
}

$default_categories = ['iPhone', 'iPad', 'Mac', 'Accessories'];
foreach ($default_categories as $default_category) {
    $existing = mysqli_query($connection, "SELECT id FROM categories WHERE name='$default_category' LIMIT 1");
    if ($existing && mysqli_num_rows($existing) === 0) {
        $slug = make_slug($default_category);
        mysqli_query($connection, "INSERT INTO categories (name, slug) VALUES ('$default_category', '$slug')");
    }
}

$categories_result = mysqli_query($connection, "SELECT * FROM categories ORDER BY name ASC");
$products_result = mysqli_query($connection, "SELECT p.*, c.name AS category_name, COALESCE(NULLIF(p.product_name, ''), p.name) AS product_name_display, COALESCE(NULLIF(p.phone_model, ''), COALESCE(NULLIF(p.product_name, ''), p.name)) AS phone_model_display, COALESCE(p.stock_quantity, 0) AS stock_quantity_display, COALESCE(NULLIF(p.availability_status, ''), IF(COALESCE(p.stock_quantity, 0) <= 0, 'inactive', 'active')) AS availability_status_display FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.id DESC");
$orders_result = mysqli_query($connection, "SELECT o.id, o.total, o.status, o.created_at, u.full_name AS user_name, COALESCE(SUM(oi.quantity), 0) AS item_count FROM orders o LEFT JOIN users u ON o.user_id = u.id LEFT JOIN order_items oi ON o.id = oi.order_id GROUP BY o.id ORDER BY o.id ASC, o.created_at ASC");

$category_rows = [];
if (is_object($categories_result)) {
    while ($category = mysqli_fetch_assoc($categories_result)) {
        $category_rows[] = $category;
    }
}

$product_rows = [];
if (is_object($products_result)) {
    while ($product = mysqli_fetch_assoc($products_result)) {
        $product_rows[] = $product;
    }
}

$order_rows = [];
if (is_object($orders_result)) {
    while ($order = mysqli_fetch_assoc($orders_result)) {
        $order_rows[] = $order;
    }
}

$total_products = count($product_rows);
$total_categories = count($category_rows);
$total_orders = count($order_rows);
$total_revenue = 0.0;
$pending_orders = 0;
$completed_orders = 0;
$notification_items = [];
$latest_order_date = null;
$daily_sales = [];

for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $daily_sales[$date] = [
        'label' => date('D', strtotime("-$i days")),
        'value' => 0,
    ];
}

foreach ($order_rows as $order) {
    $order_total = floatval($order['total'] ?? 0);
    $total_revenue += $order_total;

    $status = strtolower(trim((string)($order['status'] ?? '')));
    if (in_array($status, ['pending', 'placed', 'processing'], true)) {
        $pending_orders++;
    }
    if (in_array($status, ['pending', 'placed'], true)) {
        $notification_items[] = [
            'type' => 'order',
            'key' => 'order-' . (int)$order['id'] . '-received',
            'message' => 'New Order #' . (int)$order['id'] . ' received!',
        ];
    }
    if (in_array($status, ['delivered', 'completed'], true)) {
        $completed_orders++;
    }

    $order_date = $order['created_at'] ?? '';
    $date_key = $order_date ? date('Y-m-d', strtotime($order_date)) : '';
    if ($date_key !== '' && isset($daily_sales[$date_key])) {
        $daily_sales[$date_key]['value'] += $order_total;
    }

    if ($order_date && ($latest_order_date === null || strtotime($order_date) > strtotime($latest_order_date))) {
        $latest_order_date = $order_date;
    }
}

foreach ($product_rows as $product) {
    $stock_quantity = (int)($product['stock_quantity_display'] ?? 0);
    if ($stock_quantity <= 3) {
        $product_name = trim((string)($product['phone_model_display'] ?? $product['product_name_display'] ?? $product['name'] ?? 'Product'));
        if ($product_name === '') {
            $product_name = 'Product';
        }

        $notification_items[] = [
            'type' => 'stock',
            'key' => 'stock-' . (int)($product['id'] ?? 0) . '-' . $stock_quantity,
            'message' => $stock_quantity <= 0
                ? 'Warning: ' . $product_name . ' is out of stock!'
                : 'Warning: ' . $product_name . ' is low in stock!',
        ];
    }
}

// Add support message notifications (new messages)
$support_notifications = [];
$res_msgs = mysqli_query($connection, "SELECT id, full_name, subject FROM support_messages WHERE status = 'new' ORDER BY created_at DESC LIMIT 10");
if (is_object($res_msgs)) {
    while ($m = mysqli_fetch_assoc($res_msgs)) {
        $support_notifications[] = [
            'type' => 'support',
            'key' => 'support-' . (int)$m['id'],
            'message' => 'New message from ' . trim((string)($m['full_name'] ?? '')) . ': ' . trim((string)($m['subject'] ?? 'No subject')),
        ];
    }
}

// Prepend support notifications so they show first in the dropdown
if (!empty($support_notifications)) {
    $notification_items = array_merge($support_notifications, $notification_items);
}

$seen_notification_keys = array_fill_keys($_SESSION['admin_notification_seen_keys'], true);
$unread_notification_items = [];
foreach ($notification_items as $notification) {
    $notification_key = build_notification_key($notification);
    if ($notification_key !== '' && !isset($seen_notification_keys[$notification_key])) {
        $unread_notification_items[] = $notification;
    }
}

$notification_count = count($unread_notification_items);

$chart_max = 0;
foreach ($daily_sales as $sales_point) {
    if ($sales_point['value'] > $chart_max) {
        $chart_max = $sales_point['value'];
    }
}
if ($chart_max <= 0) {
    $chart_max = 1;
}

$latest_order_label = $latest_order_date ? date('M j, Y', strtotime($latest_order_date)) : 'No recent orders';
$completion_rate = $total_orders > 0 ? round(($completed_orders / $total_orders) * 100) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Pure Apple</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css?v=20260517b">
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

            <nav class="admin-nav" aria-label="Admin dashboard navigation">
                <a class="admin-nav-link is-active" href="#overview"><i class="fa-solid fa-grid-2"></i><span>Overview</span></a>
                <a class="admin-nav-link" href="#add-product"><i class="fa-solid fa-box-open"></i><span>Add product</span></a>
                <a class="admin-nav-link" href="#products"><i class="fa-solid fa-table-list"></i><span>Products</span></a>
                <a class="admin-nav-link" href="#orders"><i class="fa-solid fa-receipt"></i><span>Orders</span></a>
                <a class="admin-nav-link" href="support_messages.php"><i class="fa-solid fa-envelope"></i><span>Messages</span></a>
            </nav>

            <div class="admin-sidebar-card">
                <p class="admin-sidebar-label">Logged in as</p>
                <strong><?php echo htmlspecialchars($_SESSION['admin_name']); ?></strong>
                <p class="admin-sidebar-note">Manage the catalog and track sales from one place.</p>
                <a href="logout.php" class="admin-sidebar-logout">Logout</a>
            </div>
        </aside>

        <main class="admin-main">
            <header class="admin-topbar" id="overview">
                <div>
                    <p class="admin-kicker">Sales dashboard</p>
                    <h1>Admin Dashboard</h1>
                    <p class="store-subtext">Monitor revenue, update products, and review the latest orders in a single control room.</p>
                </div>
                <?php if (!empty($message)): ?>
                    <div style="width:100%; padding:0 1rem; margin-top:0.75rem;">
                        <div class="alert <?php echo ($message_type === 'success') ? 'alert-success' : 'alert-danger'; ?>" role="alert">
                            <?php echo htmlspecialchars($message); ?>
                        </div>
                    </div>
                <?php endif; ?>
                <div class="admin-topbar-actions">
                    <div class="admin-notification-shell" data-admin-notification-shell>
                        <button type="button" class="admin-notification-btn" id="adminNotificationToggle" aria-haspopup="true" aria-expanded="false" aria-controls="adminNotificationDropdown">
                            <i class="fa-regular fa-bell"></i>
                            <span class="visually-hidden">Notifications</span>
                            <?php if ($notification_count > 0): ?>
                                <span class="admin-notification-badge"><?php echo (int)$notification_count; ?></span>
                            <?php endif; ?>
                        </button>
                        <div class="admin-notification-dropdown" id="adminNotificationDropdown" role="menu" aria-label="Admin notifications">
                            <div class="admin-notification-list">
                                <?php if (!empty($unread_notification_items)): ?>
                                    <?php foreach ($unread_notification_items as $notification): ?>
                                        <div class="admin-notification-item" role="menuitem" data-notification-key="<?php echo htmlspecialchars(build_notification_key($notification)); ?>">
                                            <?php
                                                $dotClass = 'admin-notification-dot-stock';
                                                if (($notification['type'] ?? '') === 'order') $dotClass = 'admin-notification-dot-order';
                                                if (($notification['type'] ?? '') === 'support') $dotClass = 'admin-notification-dot-message';
                                            ?>
                                            <span class="admin-notification-dot <?php echo $dotClass; ?>"></span>
                                            <p><?php echo htmlspecialchars($notification['message']); ?></p>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="admin-notification-empty">No unread alerts right now.</div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <a href="#add-product" class="admin-action-btn admin-action-btn-primary">Add product</a>
                    <a href="#orders" class="admin-action-btn">View orders</a>
                </div>
            </header>

            <section class="admin-kpi-grid" aria-label="Key metrics">
                <article class="admin-kpi-card admin-kpi-card-revenue">
                    <span class="admin-kpi-label">Revenue</span>
                    <strong>$<?php echo number_format($total_revenue, 2); ?></strong>
                    <p><?php echo $total_orders; ?> orders tracked</p>
                </article>
                <article class="admin-kpi-card">
                    <span class="admin-kpi-label">Products</span>
                    <strong><?php echo $total_products; ?></strong>
                    <p><?php echo $total_categories; ?> categories available</p>
                </article>
                <article class="admin-kpi-card">
                    <span class="admin-kpi-label">Pending orders</span>
                    <strong><?php echo $pending_orders; ?></strong>
                    <p><?php echo $completion_rate; ?>% completion rate</p>
                </article>
                <article class="admin-kpi-card">
                    <span class="admin-kpi-label">Latest order</span>
                    <strong><?php echo htmlspecialchars($latest_order_label); ?></strong>
                    <p><?php echo $completed_orders; ?> completed orders</p>
                </article>
            </section>

            <section class="admin-analytics-grid">
                <article class="admin-panel admin-chart-panel">
                    <div class="admin-panel-header">
                        <div>
                            <p class="admin-panel-eyebrow">Weekly trend</p>
                            <h2>Revenue activity</h2>
                        </div>
                        <span class="admin-panel-chip">Last 7 days</span>
                    </div>

                    <div class="admin-chart">
                        <?php foreach ($daily_sales as $sales_point):
                            $height = round(($sales_point['value'] / $chart_max) * 100);
                            $height = max($height, $sales_point['value'] > 0 ? 16 : 6);
                        ?>
                            <div class="admin-chart-bar-wrap">
                                <div class="admin-chart-bar" style="height: <?php echo $height; ?>%;"></div>
                                <span class="admin-chart-value">$<?php echo number_format($sales_point['value'], 0); ?></span>
                                <span class="admin-chart-label"><?php echo htmlspecialchars($sales_point['label']); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </article>

                <article class="admin-panel admin-activity-panel">
                    <div class="admin-panel-header">
                        <div>
                            <p class="admin-panel-eyebrow">At a glance</p>
                            <h2>Dashboard snapshot</h2>
                        </div>
                    </div>
                    <ul class="admin-activity-list">
                        <li>
                            <span class="admin-activity-dot admin-activity-dot-blue"></span>
                            <div>
                                <strong><?php echo $total_products; ?> products live</strong>
                                <p>Catalog items are ready for the storefront.</p>
                            </div>
                        </li>
                        <li>
                            <span class="admin-activity-dot admin-activity-dot-gold"></span>
                            <div>
                                <strong><?php echo $pending_orders; ?> orders need attention</strong>
                                <p>Orders waiting on processing or confirmation.</p>
                            </div>
                        </li>
                        <li>
                            <span class="admin-activity-dot admin-activity-dot-green"></span>
                            <div>
                                <strong><?php echo $completion_rate; ?>% completion</strong>
                                <p><?php echo $completed_orders; ?> orders have been completed or delivered.</p>
                            </div>
                        </li>
                    </ul>
                </article>
            </section>

            <section id="add-product" class="admin-panel admin-form-panel">
                <div class="admin-panel-header">
                    <div>
                        <p class="admin-panel-eyebrow">Product studio</p>
                        <h2>Add product</h2>
                    </div>
                </div>
                <form method="POST" enctype="multipart/form-data" id="product-form" class="admin-form">
                    <input type="hidden" name="action" value="add_product">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Category</label>
                            <select name="category_id" id="product_category" class="form-select" required>
                                <option value="">Choose category</option>
                                <?php foreach ($category_rows as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>" data-name="<?php echo htmlspecialchars($cat['name']); ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label">Product Name</label>
                            <input list="product_suggestions" name="name" id="product_name" class="form-control" placeholder="Enter product name" required>
                            <datalist id="product_suggestions"></datalist>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Display Product Name</label>
                            <input type="text" name="product_name" class="form-control" placeholder="Displayed product name">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Phone Model</label>
                            <input type="text" name="phone_model" class="form-control" placeholder="e.g. iPhone 16 Pro">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Price</label>
                            <input type="number" step="0.01" name="price" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Stock Quantity</label>
                            <input type="number" name="stock_quantity" class="form-control" min="0" value="0" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Product Images</label>
                            <input type="file" name="images[]" id="product_images" class="form-control" accept="image/*" multiple>
                            <small class="form-text text-muted">Upload up to 5 photos. The first image will be used as the main image.</small>
                            <div id="product-image-preview" class="d-flex flex-wrap gap-2 mt-3"></div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="3"></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Specifications</label>
                            <div id="spec-rows">
                                <div class="row g-2 align-items-end mb-2 spec-row">
                                    <div class="col-md-5">
                                        <input type="text" name="spec_title[]" class="form-control" placeholder="Specification title">
                                    </div>
                                    <div class="col-md-5">
                                        <input type="text" name="spec_value[]" class="form-control" placeholder="Specification value">
                                    </div>
                                    <div class="col-md-2">
                                        <button type="button" class="btn btn-outline-secondary btn-sm w-100 remove-spec">Remove</button>
                                    </div>
                                </div>
                            </div>
                            <button type="button" id="add-spec-btn" class="btn btn-outline-primary btn-sm">Add another specification</button>
                        </div>
                    </div>
                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary">Add Product</button>
                    </div>
                </form>
                <?php if ($product_message): ?><p class="admin-message admin-message-success"><?php echo htmlspecialchars($product_message); ?></p><?php endif; ?>
            </section>

            <section id="products" class="admin-panel admin-table-panel">
                <div class="admin-panel-header">
                    <div>
                        <p class="admin-panel-eyebrow">Catalog</p>
                        <h2>Products</h2>
                        <p class="admin-inventory-subtext">Track stock, spot low inventory, and control product availability from one place.</p>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table admin-table align-middle mb-0">
                        <thead>
                            <tr><th>Name</th><th>Product Name</th><th>Phone Model</th><th>Stock</th><th>Status</th><th>Category</th><th>Price</th><th>Image</th><th width="280">Actions</th></tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($product_rows)): ?>
                                <?php foreach ($product_rows as $prod):
                                    $stock_quantity = (int)($prod['stock_quantity_display'] ?? 0);
                                    $availability_status = strtolower(trim((string)($prod['availability_status_display'] ?? 'active')));
                                    $is_out_of_stock = ($stock_quantity <= 0);
                                    $is_low_stock = ($stock_quantity > 0 && $stock_quantity <= 3);
                                    $effective_status = ($availability_status === 'inactive' || $is_out_of_stock) ? 'inactive' : 'active';
                                    $next_status = $effective_status === 'active' ? 'inactive' : 'active';
                                    $next_status_label = $effective_status === 'active' ? 'Set Inactive' : 'Set Active';
                                    $stock_badge_class = $is_out_of_stock ? 'admin-inventory-badge-out' : ($is_low_stock ? 'admin-inventory-badge-low' : 'admin-inventory-badge-active');
                                    $status_badge_class = $is_out_of_stock ? 'admin-inventory-badge-out' : ($effective_status === 'inactive' ? 'admin-inventory-badge-inactive' : 'admin-inventory-badge-active');
                                    $preview_image = first_image_from_url($prod['image_url'] ?? '');
                                ?>
                                    <tr>
                                        <td>
                                            <div class="admin-inventory-meta">
                                                <strong><?php echo htmlspecialchars($prod['name']); ?></strong>
                                                <span class="admin-inventory-subtext"><?php echo htmlspecialchars($prod['category_name'] ?? 'Uncategorized'); ?></span>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="admin-inventory-meta">
                                                <strong><?php echo htmlspecialchars($prod['product_name_display']); ?></strong>
                                                <span class="admin-inventory-subtext">Display name</span>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="admin-inventory-meta">
                                                <strong><?php echo htmlspecialchars($prod['phone_model_display']); ?></strong>
                                                <span class="admin-inventory-subtext">Phone model</span>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="admin-inventory-badge <?php echo $stock_badge_class; ?>"><?php echo $is_out_of_stock ? '0' : $stock_quantity; ?><?php echo $is_out_of_stock ? ' Out of Stock' : ($is_low_stock ? ' Low Stock!' : ' in stock'); ?></span>
                                        </td>
                                        <td>
                                            <span class="admin-inventory-badge <?php echo $status_badge_class; ?>"><?php echo $is_out_of_stock ? 'Out of Stock' : ucfirst($effective_status); ?></span>
                                        </td>
                                        <td><?php echo htmlspecialchars($prod['category_name'] ?? 'Uncategorized'); ?></td>
                                        <td>$<?php echo number_format($prod['price'], 2); ?></td>
                                        <td><?php echo $preview_image ? '<img src="../' . htmlspecialchars($preview_image) . '" class="admin-thumb" alt="">' : 'No image'; ?></td>
                                        <td>
                                            <div class="admin-inventory-actions mb-2">
                                                <a href="edit_product.php?id=<?php echo $prod['id']; ?>" class="admin-action-btn admin-inventory-action-btn">Edit</a>
                                                <form method="POST" class="d-inline-block">
                                                    <input type="hidden" name="action" value="delete_product">
                                                    <input type="hidden" name="product_id" value="<?php echo $prod['id']; ?>">
                                                    <button type="submit" class="admin-action-btn admin-inventory-action-btn admin-inventory-action-btn-danger" onclick="return confirm('Delete this product?');">Delete</button>
                                                </form>
                                            </div>
                                            <form method="POST" class="admin-inventory-stock-form mb-2">
                                                <input type="hidden" name="action" value="update_product_stock">
                                                <input type="hidden" name="csrf_token_admin" value="<?php echo htmlspecialchars($admin_csrf); ?>">
                                                <input type="hidden" name="product_id" value="<?php echo (int)$prod['id']; ?>">
                                                <input type="number" name="stock_quantity" min="0" class="form-control form-control-sm" value="<?php echo $stock_quantity; ?>">
                                                <button type="submit" class="admin-action-btn admin-inventory-action-btn admin-inventory-action-btn-primary">Save Stock</button>
                                            </form>
                                            <form method="POST" class="d-inline-block">
                                                <input type="hidden" name="action" value="toggle_product_availability">
                                                <input type="hidden" name="csrf_token_admin" value="<?php echo htmlspecialchars($admin_csrf); ?>">
                                                <input type="hidden" name="product_id" value="<?php echo $prod['id']; ?>">
                                                <input type="hidden" name="availability_status" value="<?php echo $next_status; ?>">
                                                <button type="submit" class="admin-action-btn admin-inventory-action-btn"><?php echo $next_status_label; ?></button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="9" class="text-center py-4">No products found yet.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <section id="orders" class="admin-panel admin-table-panel admin-orders-panel">
                <div class="admin-panel-header">
                    <div>
                        <p class="admin-panel-eyebrow">Orders</p>
                        <h2>Recent orders</h2>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table admin-table align-middle mb-0">
                        <thead>
                            <tr><th>Order ID</th><th>User</th><th>Items</th><th>Total</th><th>Status</th><th>Date</th></tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($order_rows)): ?>
                                <?php foreach ($order_rows as $order): ?>
                                    <tr>
                                        <td>#<?php echo htmlspecialchars($order['id']); ?></td>
                                        <td><?php echo htmlspecialchars($order['user_name'] ?? 'Guest'); ?></td>
                                        <td><?php echo htmlspecialchars($order['item_count']); ?></td>
                                        <td>$<?php echo number_format($order['total'], 2); ?></td>
                                        <td>
                                            <form method="POST" class="d-flex align-items-center gap-2">
                                                <input type="hidden" name="action" value="update_order_status">
                                                <input type="hidden" name="order_id" value="<?php echo (int)$order['id']; ?>">
                                                <input type="hidden" name="csrf_token_admin" value="<?php echo htmlspecialchars($admin_csrf); ?>">
                                                <?php
                                                    $status_slug = strtolower(trim((string)$order['status']));
                                                    $status_slug = preg_replace('/[^a-z0-9]+/', '-', $status_slug);
                                                    $status_slug = trim($status_slug, '-');
                                                    if ($status_slug === '' || $status_slug === 'placed') { $status_slug = 'pending'; }
                                                    $status_label = ucfirst($status_slug);
                                                    $badge_class = 'badge bg-secondary';
                                                    if ($status_slug === 'pending') { $badge_class = 'badge bg-warning text-dark'; }
                                                    elseif ($status_slug === 'processing') { $badge_class = 'badge bg-primary'; }
                                                    elseif ($status_slug === 'delivered') { $badge_class = 'badge bg-danger text-white'; }
                                                    $next_status_options = [
                                                        'pending' => ['pending' => 'Pending', 'processing' => 'Processing'],
                                                        'processing' => ['processing' => 'Processing', 'delivered' => 'Delivered'],
                                                        'delivered' => ['delivered' => 'Delivered']
                                                    ];
                                                    $current_options = $next_status_options[$status_slug] ?? ['pending' => 'Pending'];
                                                ?>
                                                <span class="<?php echo $badge_class; ?>"><?php echo htmlspecialchars($status_label); ?></span>
                                                <select name="order_status" class="form-select form-select-sm" onchange="this.form.submit()">
                                                    <?php foreach ($current_options as $option_value => $option_label): ?>
                                                        <option value="<?php echo htmlspecialchars($option_value); ?>" <?php if ($status_slug === $option_value) echo 'selected'; ?>><?php echo htmlspecialchars($option_label); ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </form>
                                        </td>
                                        <td><?php echo htmlspecialchars(date('M j, Y', strtotime($order['created_at']))); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="6" class="text-center py-4">No orders found or database not set up.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>

    <script>
        function createImagePreviewManager(inputId, previewId, maxFiles) {
            const input = document.getElementById(inputId);
            const preview = document.getElementById(previewId);
            if (!input || !preview) {
                return;
            }

            let selectedFiles = [];

            function syncInputFiles() {
                const dataTransfer = new DataTransfer();
                selectedFiles.slice(0, maxFiles).forEach((file) => dataTransfer.items.add(file));
                input.files = dataTransfer.files;
            }

            function renderPreviews() {
                preview.innerHTML = '';
                selectedFiles.slice(0, maxFiles).forEach((file, index) => {
                    const reader = new FileReader();
                    reader.onload = function(event) {
                        const item = document.createElement('div');
                        item.style.width = '96px';
                        item.style.cursor = 'pointer';
                        item.innerHTML = `
                            <div style="position:relative; border:2px solid ${index === 0 ? '#0d6efd' : '#ddd'}; border-radius:12px; padding:6px; background:#fff;">
                                <button type="button" class="btn btn-sm btn-danger" data-remove="${index}" style="position:absolute; top:4px; right:4px; width:24px; height:24px; padding:0; line-height:1; border-radius:999px;">&times;</button>
                                <img src="${event.target.result}" alt="preview" style="width:100%; height:90px; object-fit:cover; border-radius:8px; display:block;">
                                <div style="font-size:12px; text-align:center; margin-top:4px; color:${index === 0 ? '#0d6efd' : '#666'};">${index === 0 ? 'Main' : 'Photo ' + (index + 1)}</div>
                            </div>
                        `;
                        item.addEventListener('click', () => {
                            if (index > 0) {
                                const [clicked] = selectedFiles.splice(index, 1);
                                selectedFiles.unshift(clicked);
                                syncInputFiles();
                                renderPreviews();
                            }
                        });
                        item.querySelector('[data-remove]')?.addEventListener('click', (event) => {
                            event.stopPropagation();
                            const removeIndex = Number(event.currentTarget.getAttribute('data-remove'));
                            selectedFiles.splice(removeIndex, 1);
                            syncInputFiles();
                            renderPreviews();
                        });
                        preview.appendChild(item);
                    };
                    reader.readAsDataURL(file);
                });
            }

            input.addEventListener('change', () => {
                selectedFiles = Array.from(input.files || []).slice(0, maxFiles);
                syncInputFiles();
                renderPreviews();
            });
        }

        createImagePreviewManager('product_images', 'product-image-preview', 5);

        const productOptions = {
            'iPhone': [
                'iPhone 13',
                'iPhone 13 mini',
                'iPhone 13 Pro',
                'iPhone 13 Pro Max',
                'iPhone 14',
                'iPhone 14 Plus',
                'iPhone 14 Pro',
                'iPhone 14 Pro Max',
                'iPhone 15',
                'iPhone 15 Plus',
                'iPhone 15 Pro',
                'iPhone 15 Pro Max',
                'iPhone 16',
                'iPhone 16 Plus',
                'iPhone 16 Pro',
                'iPhone 16 Pro Max',
                'iPhone 17',
                'iPhone 17 Air',
                'iPhone 17 Pro',
                'iPhone 17 Pro Max'
            ],
            'iPad': [
                'iPad (10th generation)',
                'iPad (9th generation)',
                'iPad Air (5th generation)',
                'iPad Air (4th generation)',
                'iPad Pro 12.9-inch (6th generation)',
                'iPad Pro 12.9-inch (5th generation)',
                'iPad Pro 11-inch (4th generation)',
                'iPad Pro 11-inch (3rd generation)',
                'iPad mini (6th generation)',
                'iPad mini (5th generation)'
            ],
            'Mac': [
                'MacBook Air 13-inch (M3, 2024)',
                'MacBook Air 15-inch (M3, 2024)',
                'MacBook Air 13-inch (M2, 2022)',
                'MacBook Air 13-inch (M1, 2020)',
                'MacBook Pro 14-inch (M3, 2023)',
                'MacBook Pro 14-inch (M1, 2021)',
                'MacBook Pro 16-inch (M3, 2023)',
                'MacBook Pro 16-inch (M1, 2021)',
                'iMac 24-inch (M3, 2023)',
                'iMac 24-inch (M1, 2021)',
                'Mac mini (M2, 2023)',
                'Mac mini (M1, 2020)',
                'Mac Studio (M2 Ultra, 2022)',
                'Mac Studio (M1 Ultra, 2022)',
                'Mac Pro (M2 Ultra, 2023)',
                'Mac Pro (Intel, 2019)'
            ],
            'Accessories': [
                'AirPods (3rd generation)',
                'AirPods (2nd generation)',
                'AirPods Pro (2nd generation)',
                'AirPods Pro (1st generation)',
                'AirPods Max',
                'Apple Watch Series 9',
                'Apple Watch Series 8',
                'Apple Watch SE (2nd generation)',
                'Apple Watch SE (1st generation)',
                'Apple Watch Ultra 2',
                'Apple Watch Ultra',
                'MagSafe Charger',
                'MagSafe Battery Pack',
                'USB-C to Lightning Cable (1m)',
                'USB-C to Lightning Cable (2m)',
                'Leather Case for iPhone',
                'Silicone Case for iPhone',
                'Clear Case for iPhone',
                'Smart Folio for iPad',
                'Magic Keyboard for iPad',
                'Apple Pencil Pro',
                'Apple Pencil (2nd generation)',
                'Apple Pencil (1st generation)'
            ]
        };

        const categorySelect = document.getElementById('product_category');
        const suggestionList = document.getElementById('product_suggestions');

        function updateProductSuggestions(categoryName) {
            suggestionList.innerHTML = '';
            if (!categoryName || !productOptions[categoryName]) {
                return;
            }
            productOptions[categoryName].forEach(function(product) {
                const option = document.createElement('option');
                option.value = product;
                suggestionList.appendChild(option);
            });
        }

        categorySelect.addEventListener('change', function() {
            const selectedOption = categorySelect.options[categorySelect.selectedIndex];
            const categoryName = selectedOption.getAttribute('data-name');
            updateProductSuggestions(categoryName);
        });

        document.getElementById('add-spec-btn').addEventListener('click', function() {
            const specRows = document.getElementById('spec-rows');
            const row = document.createElement('div');
            row.className = 'row g-2 align-items-end mb-2 spec-row';
            row.innerHTML = `
                <div class="col-md-5">
                    <input type="text" name="spec_title[]" class="form-control" placeholder="Specification title">
                </div>
                <div class="col-md-5">
                    <input type="text" name="spec_value[]" class="form-control" placeholder="Specification value">
                </div>
                <div class="col-md-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm w-100 remove-spec">Remove</button>
                </div>
            `;
            specRows.appendChild(row);
        });

        document.getElementById('spec-rows').addEventListener('click', function(event) {
            if (event.target.classList.contains('remove-spec')) {
                const row = event.target.closest('.spec-row');
                if (row) {
                    row.remove();
                }
            }
        });

        const notificationShell = document.querySelector('[data-admin-notification-shell]');
        const notificationToggle = document.getElementById('adminNotificationToggle');
        const notificationDropdown = document.getElementById('adminNotificationDropdown');

        function closeNotificationDropdown() {
            if (!notificationShell || !notificationToggle || !notificationDropdown) {
                return;
            }
            notificationShell.classList.remove('is-open');
            notificationToggle.setAttribute('aria-expanded', 'false');
        }

        if (notificationShell && notificationToggle && notificationDropdown) {
            notificationToggle.addEventListener('click', function(event) {
                event.stopPropagation();
                const isOpen = notificationShell.classList.toggle('is-open');
                notificationToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');

                if (isOpen) {
                    const notificationKeys = Array.from(notificationDropdown.querySelectorAll('[data-notification-key]'))
                        .map((item) => item.getAttribute('data-notification-key'))
                        .filter(Boolean);

                    if (notificationKeys.length > 0) {
                        const body = new URLSearchParams();
                        body.append('action', 'mark_notifications_seen');
                        body.append('csrf_token_admin', <?php echo json_encode($admin_csrf); ?>);
                        notificationKeys.forEach((key) => body.append('notification_keys[]', key));

                        fetch(window.location.href, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
                            },
                            body: body.toString()
                        }).then(() => {
                            const badge = notificationToggle.querySelector('.admin-notification-badge');
                            if (badge) {
                                badge.remove();
                            }
                        }).catch(() => {
                            // Keep the current UI if the session update fails.
                        });
                    }
                }
            });

            notificationDropdown.addEventListener('click', function(event) {
                event.stopPropagation();
            });

            document.addEventListener('click', function() {
                closeNotificationDropdown();
            });

            document.addEventListener('keydown', function(event) {
                if (event.key === 'Escape') {
                    closeNotificationDropdown();
                }
            });
        }
    </script>
</body>
</html>
