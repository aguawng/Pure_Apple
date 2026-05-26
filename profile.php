<?php
session_start();
include 'connect.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$message = '';
$message_type = '';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION['csrf_token'];

$stmt = mysqli_prepare($connection, 'SELECT full_name, email, phone, address_line1, address_line2, city, state, postal_code, special_notes FROM users WHERE id = ? LIMIT 1');
mysqli_stmt_bind_param($stmt, 'i', $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result) ?: [];
mysqli_stmt_close($stmt);

$orders = [];
$order_stmt = mysqli_prepare(
    $connection,
    'SELECT o.id AS order_id, o.total, o.status, o.created_at, oi.quantity, oi.unit_price, p.name AS product_name
     FROM orders o
     LEFT JOIN order_items oi ON oi.order_id = o.id
     LEFT JOIN products p ON p.id = oi.product_id
     WHERE o.user_id = ?
     ORDER BY o.created_at DESC, o.id DESC, oi.id ASC'
);

if ($order_stmt) {
    mysqli_stmt_bind_param($order_stmt, 'i', $user_id);
    mysqli_stmt_execute($order_stmt);
    $order_result = mysqli_stmt_get_result($order_stmt);

    while ($row = mysqli_fetch_assoc($order_result)) {
        $order_id = (int)$row['order_id'];

        if (!isset($orders[$order_id])) {
            $orders[$order_id] = [
                'id' => $order_id,
                'total' => (float)$row['total'],
                'status' => (string)$row['status'],
                'created_at' => (string)$row['created_at'],
                'items' => []
            ];
        }

        if (!is_null($row['quantity'])) {
            $orders[$order_id]['items'][] = [
                'name' => $row['product_name'] ?: 'Product removed',
                'quantity' => (int)$row['quantity'],
                'unit_price' => (float)$row['unit_price']
            ];
        }
    }

    mysqli_stmt_close($order_stmt);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $posted_csrf = $_POST['csrf_token'] ?? '';

    if (!hash_equals($csrf_token, (string)$posted_csrf)) {
        $message = 'Invalid request token. Please refresh and try again.';
        $message_type = 'error';
    }

    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address_line1 = trim($_POST['address_line1'] ?? '');
    $address_line2 = trim($_POST['address_line2'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $state = trim($_POST['state'] ?? '');
    $postal_code = trim($_POST['postal_code'] ?? '');
    $special_notes = trim($_POST['special_notes'] ?? '');

    if ($message === '' && ($full_name === '' || $email === '')) {
        $message = 'Name and email are required.';
        $message_type = 'error';
    } elseif ($message === '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Please enter a valid email address.';
        $message_type = 'error';
    } elseif ($message === '') {
        $check = mysqli_prepare($connection, 'SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1');
        mysqli_stmt_bind_param($check, 'si', $email, $user_id);
        mysqli_stmt_execute($check);
        $check_result = mysqli_stmt_get_result($check);
        $email_exists = $check_result && mysqli_num_rows($check_result) > 0;
        mysqli_stmt_close($check);

        if ($email_exists) {
            $message = 'That email is already in use.';
            $message_type = 'error';
        } else {
            $update = mysqli_prepare($connection, 'UPDATE users SET full_name = ?, email = ?, phone = ?, address_line1 = ?, address_line2 = ?, city = ?, state = ?, postal_code = ?, special_notes = ? WHERE id = ?');
            mysqli_stmt_bind_param($update, 'sssssssssi', $full_name, $email, $phone, $address_line1, $address_line2, $city, $state, $postal_code, $special_notes, $user_id);

            if (mysqli_stmt_execute($update)) {
                $_SESSION['user_name'] = $full_name;
                $_SESSION['user_email'] = $email;
                $_SESSION['user_phone'] = $phone;
                $_SESSION['user_address_line1'] = $address_line1;
                $_SESSION['user_address_line2'] = $address_line2;
                $_SESSION['user_city'] = $city;
                $_SESSION['user_state'] = $state;
                $_SESSION['user_postal_code'] = $postal_code;
                $_SESSION['user_special_notes'] = $special_notes;

                $user = [
                    'full_name' => $full_name,
                    'email' => $email,
                    'phone' => $phone,
                    'address_line1' => $address_line1,
                    'address_line2' => $address_line2,
                    'city' => $city,
                    'state' => $state,
                    'postal_code' => $postal_code,
                    'special_notes' => $special_notes
                ];
                $message = 'Profile updated successfully.';
                $message_type = 'success';
            } else {
                $message = 'Unable to update profile right now.';
                $message_type = 'error';
            }

            mysqli_stmt_close($update);
        }
    }
}

$cart_count = 0;
if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $cart_item) {
        $cart_count += (int)$cart_item['quantity'];
    }
}

$full_name = $user['full_name'] ?? ($_SESSION['user_name'] ?? '');
$email = $user['email'] ?? ($_SESSION['user_email'] ?? '');
$phone = $user['phone'] ?? ($_SESSION['user_phone'] ?? '');
$address_line1 = $user['address_line1'] ?? ($_SESSION['user_address_line1'] ?? '');
$address_line2 = $user['address_line2'] ?? ($_SESSION['user_address_line2'] ?? '');
$city = $user['city'] ?? ($_SESSION['user_city'] ?? '');
$state = $user['state'] ?? ($_SESSION['user_state'] ?? '');
$postal_code = $user['postal_code'] ?? ($_SESSION['user_postal_code'] ?? '');
$special_notes = $user['special_notes'] ?? ($_SESSION['user_special_notes'] ?? '');

$order_count = count($orders);
$order_total_spent = 0;
$order_statuses = [];

foreach ($orders as $order) {
    $order_total_spent += (float)$order['total'];
    $status_key = preg_replace('/[^a-z0-9]+/', '-', strtolower(trim((string)$order['status'])));
    $status_key = trim((string)$status_key, '-');
    if ($status_key !== '') {
        $status_label = str_replace('-', ' ', (string)$status_key);
        $order_statuses[$status_key] = ucwords($status_label);
    }
}

ksort($order_statuses);

$profile_fields = [
    $full_name,
    $email,
    $phone,
    $address_line1,
    $city,
    $state,
    $postal_code
];

$completed_profile_fields = 0;
foreach ($profile_fields as $field_value) {
    if (trim((string)$field_value) !== '') {
        $completed_profile_fields++;
    }
}

$profile_completion = (int)round(($completed_profile_fields / count($profile_fields)) * 100);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - Pure Apple</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css?v=20260422b">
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
                    <?php if($cart_count > 0): ?>
                        <span class="cart-count-badge"><?php echo $cart_count; ?></span>
                    <?php endif; ?>
                </a>
                <a href="profile.php" class="icon-btn" aria-label="Profile"><i class="fas fa-user-circle"></i></a>
                <button id="theme-toggle" class="icon-btn" aria-label="Toggle Theme"><i class="fas fa-moon"></i></button>

                <?php if(isset($_SESSION['user_id'])): ?>
                    <span class="user-name">Hi, <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                    <a href="logout.php" class="signin-btn">Logout</a>
                <?php else: ?>
                    <a href="login.php" class="signin-btn">Sign In</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <main class="content">
        <section class="profile-page-header">
            <div class="profile-page-title">
                <h1>My Profile</h1>
                <p class="store-subtext">Manage your details and review your orders.</p>
            </div>
            <div class="profile-quick-stats">
                <article class="profile-stat-card">
                    <span class="profile-stat-label">Account</span>
                    <strong class="profile-stat-value"><?php echo htmlspecialchars($full_name !== '' ? $full_name : 'Customer'); ?></strong>
                    <p class="profile-stat-sub"><?php echo htmlspecialchars($email !== '' ? $email : 'No email found'); ?></p>
                </article>
                <article class="profile-stat-card">
                    <span class="profile-stat-label">Order History</span>
                    <strong class="profile-stat-value"><?php echo $order_count; ?> order(s)</strong>
                    <p class="profile-stat-sub">Latest purchases and status updates</p>
                </article>
                <article class="profile-stat-card">
                    <span class="profile-stat-label">Total Spent</span>
                    <strong class="profile-stat-value">$<?php echo number_format($order_total_spent, 2); ?></strong>
                    <p class="profile-stat-sub">Lifetime spend on your account.</p>
                </article>
                <article class="profile-stat-card">
                    <span class="profile-stat-label">Profile Completeness</span>
                    <strong class="profile-stat-value"><?php echo $profile_completion; ?>%</strong>
                    <div class="profile-progress" role="progressbar" aria-label="Profile completeness" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo $profile_completion; ?>">
                        <span class="profile-progress-fill" style="width: <?php echo $profile_completion; ?>%"></span>
                    </div>
                    <p class="profile-stat-sub">Complete profile for faster checkout.</p>
                </article>
            </div>
        </section>

        <div class="profile-layout">
            <section class="profile-card">
                <h3 class="profile-section-title">Account Details</h3>
                <form method="post" class="profile-form" id="profileForm">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Full Name</label>
                            <input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($full_name); ?>" maxlength="255" autocomplete="name" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($email); ?>" maxlength="255" autocomplete="email" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Phone</label>
                            <input type="tel" name="phone" class="form-control" value="<?php echo htmlspecialchars($phone); ?>" maxlength="30" autocomplete="tel">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Postal Code</label>
                            <input type="text" name="postal_code" class="form-control" value="<?php echo htmlspecialchars($postal_code); ?>" maxlength="20" autocomplete="postal-code">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Address Line 1</label>
                            <input type="text" name="address_line1" class="form-control" value="<?php echo htmlspecialchars($address_line1); ?>" maxlength="255" autocomplete="address-line1">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Address Line 2</label>
                            <input type="text" name="address_line2" class="form-control" value="<?php echo htmlspecialchars($address_line2); ?>" maxlength="255" autocomplete="address-line2">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">City</label>
                            <input type="text" name="city" class="form-control" value="<?php echo htmlspecialchars($city); ?>" maxlength="100" autocomplete="address-level2">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">State</label>
                            <input type="text" name="state" class="form-control" value="<?php echo htmlspecialchars($state); ?>" maxlength="100" autocomplete="address-level1">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Country / Notes</label>
                            <input type="text" name="special_notes" class="form-control" value="<?php echo htmlspecialchars($special_notes); ?>" maxlength="500" placeholder="Delivery notes or other needs" autocomplete="off">
                        </div>
                    </div>
                    <div class="mt-4 d-flex gap-3 flex-wrap">
                        <button type="submit" class="btn btn-primary" id="saveProfileBtn">Save Profile</button>
                        <a href="index.php" class="btn btn-outline-secondary">Back to Store</a>
                        <span class="profile-form-hint" id="profileDirtyHint" hidden>Unsaved changes</span>
                    </div>
                </form>

                <?php if ($message !== ''): ?>
                    <p class="profile-message profile-message--<?php echo $message_type === 'success' ? 'success' : 'error'; ?>"><?php echo htmlspecialchars($message); ?></p>
                <?php endif; ?>
            </section>

            <section class="profile-card profile-orders-card">
                <div class="profile-orders-header">
                    <h3 class="profile-section-title">My Orders</h3>
                    <span class="profile-order-count" id="visibleOrderCount" aria-live="polite"><?php echo $order_count; ?> order(s)</span>
                </div>

                <?php if (!empty($orders)): ?>
                    <div class="profile-orders-toolbar" role="region" aria-label="Order tools">
                        <div class="profile-field-wrap">
                            <label for="orderSearch" class="profile-tool-label">Search</label>
                            <input type="search" id="orderSearch" class="profile-tool-input" placeholder="Order ID or item name">
                        </div>
                        <div class="profile-field-wrap">
                            <label for="orderStatusFilter" class="profile-tool-label">Status</label>
                            <select id="orderStatusFilter" class="profile-tool-select">
                                <option value="all">All status</option>
                                <?php foreach ($order_statuses as $status_key => $status_label): ?>
                                    <option value="<?php echo htmlspecialchars($status_key); ?>"><?php echo htmlspecialchars($status_label); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="profile-field-wrap">
                            <label for="orderSort" class="profile-tool-label">Sort</label>
                            <select id="orderSort" class="profile-tool-select">
                                <option value="newest">Newest first</option>
                                <option value="oldest">Oldest first</option>
                                <option value="high-total">Highest total</option>
                                <option value="low-total">Lowest total</option>
                            </select>
                        </div>
                        <button type="button" class="profile-tool-reset" id="resetOrderTools">Reset</button>
                    </div>
                <?php endif; ?>

                <?php if (!empty($orders)): ?>
                    <div class="profile-order-list" id="profileOrderList">
                        <?php foreach ($orders as $order): ?>
                            <?php
                                $status_value = (string)$order['status'];
                                $status_filter_key = preg_replace('/[^a-z0-9]+/', '-', strtolower(trim($status_value)));
                                $status_filter_key = trim((string)$status_filter_key, '-');

                                $status_slug = $status_filter_key;
                                $status_slug = trim((string)$status_slug, '-');
                                if ($status_slug === '') {
                                    $status_slug = 'pending';
                                    $status_filter_key = 'pending';
                                }
                                if ($status_slug === 'placed') {
                                    $status_slug = 'pending';
                                    $status_filter_key = 'pending';
                                }

                                $known_status_slugs = [
                                    'pending',
                                    'placed',
                                    'packed',
                                    'processing',
                                    'shipped',
                                    'out-for-delivery',
                                    'delivered',
                                    'completed',
                                    'cancelled',
                                    'canceled',
                                    'failed'
                                ];

                                if (!in_array($status_slug, $known_status_slugs, true)) {
                                    $status_slug = 'unknown';
                                }

                                $item_search_text = '';
                                if (!empty($order['items'])) {
                                    $item_names = [];
                                    foreach ($order['items'] as $order_item) {
                                        $item_names[] = strtolower((string)$order_item['name']);
                                    }
                                    $item_search_text = implode(' ', $item_names);
                                }
                            ?>
                            <article
                                class="profile-order-card"
                                data-order-id="<?php echo (int)$order['id']; ?>"
                                data-status="<?php echo htmlspecialchars($status_filter_key); ?>"
                                data-date="<?php echo (int)strtotime($order['created_at']); ?>"
                                data-total="<?php echo number_format((float)$order['total'], 2, '.', ''); ?>"
                                data-search="<?php echo htmlspecialchars($item_search_text); ?>"
                            >
                                <div class="profile-order-meta">
                                    <div>
                                        <strong>Order #<?php echo (int)$order['id']; ?></strong>
                                        <div class="profile-order-date"><?php echo htmlspecialchars(date('d M Y, h:i A', strtotime($order['created_at']))); ?></div>
                                    </div>
                                    <div class="profile-order-summary">
                                        <?php
                                            $badge_class = 'badge bg-secondary';
                                            if ($status_slug === 'pending') { $badge_class = 'badge bg-warning text-dark'; }
                                            elseif ($status_slug === 'processing') { $badge_class = 'badge bg-primary'; }
                                            elseif ($status_slug === 'delivered') { $badge_class = 'badge bg-danger text-white'; }
                                        ?>
                                        <span class="<?php echo $badge_class; ?>"><?php echo htmlspecialchars($order['status']); ?></span>
                                        <div class="profile-order-total">$<?php echo number_format($order['total'], 2); ?></div>
                                    </div>
                                </div>

                                <?php if (!empty($order['items'])): ?>
                                    <ul class="profile-order-items">
                                        <?php foreach ($order['items'] as $item): ?>
                                            <li class="profile-order-item">
                                                <span class="profile-order-item-name"><?php echo htmlspecialchars($item['name']); ?> x <?php echo (int)$item['quantity']; ?></span>
                                                <span class="profile-order-item-price">$<?php echo number_format($item['unit_price'] * $item['quantity'], 2); ?></span>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php else: ?>
                                    <p class="profile-empty-note">No item details available for this order.</p>
                                <?php endif; ?>

                                <div class="profile-order-actions">
                                    <button type="button" class="profile-copy-order" data-order-id="<?php echo (int)$order['id']; ?>">Copy Order ID</button>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                    <p class="profile-empty-note profile-empty-note--tools" id="ordersNoMatch" role="status" aria-live="polite" hidden>No orders match your filters.</p>
                <?php else: ?>
                    <p class="profile-empty-note">You have not placed any orders yet.</p>
                <?php endif; ?>
            </section>
        </div>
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

        const profileForm = document.getElementById('profileForm');
        const saveProfileBtn = document.getElementById('saveProfileBtn');
        const profileDirtyHint = document.getElementById('profileDirtyHint');

        if (profileForm && saveProfileBtn && profileDirtyHint) {
            const initialFormState = new FormData(profileForm);
            let hasUnsavedChanges = false;

            const checkFormDirtyState = () => {
                const currentFormState = new FormData(profileForm);
                hasUnsavedChanges = false;

                for (const [key, value] of currentFormState.entries()) {
                    if ((initialFormState.get(key) || '') !== value) {
                        hasUnsavedChanges = true;
                        break;
                    }
                }

                saveProfileBtn.disabled = !hasUnsavedChanges;
                profileDirtyHint.hidden = !hasUnsavedChanges;
            };

            saveProfileBtn.disabled = true;
            profileForm.addEventListener('input', checkFormDirtyState);
            profileForm.addEventListener('change', checkFormDirtyState);

            window.addEventListener('beforeunload', (event) => {
                if (hasUnsavedChanges) {
                    event.preventDefault();
                    event.returnValue = '';
                }
            });
        }

        const orderList = document.getElementById('profileOrderList');
        const orderSearch = document.getElementById('orderSearch');
        const orderStatusFilter = document.getElementById('orderStatusFilter');
        const orderSort = document.getElementById('orderSort');
        const resetOrderTools = document.getElementById('resetOrderTools');
        const visibleOrderCount = document.getElementById('visibleOrderCount');
        const ordersNoMatch = document.getElementById('ordersNoMatch');

        if (orderList && orderSearch && orderStatusFilter && orderSort && resetOrderTools && visibleOrderCount && ordersNoMatch) {
            const orderCards = Array.from(orderList.querySelectorAll('.profile-order-card'));

            const updateOrdersView = () => {
                const searchTerm = orderSearch.value.trim().toLowerCase();
                const statusFilter = orderStatusFilter.value;

                const visibleCards = orderCards.filter((card) => {
                    const orderId = (card.dataset.orderId || '').toLowerCase();
                    const status = (card.dataset.status || '').toLowerCase();
                    const itemSearch = (card.dataset.search || '').toLowerCase();

                    const matchesSearch = searchTerm === '' || orderId.includes(searchTerm) || itemSearch.includes(searchTerm);
                    const matchesStatus = statusFilter === 'all' || status === statusFilter;

                    const isVisible = matchesSearch && matchesStatus;
                    card.hidden = !isVisible;
                    return isVisible;
                });

                const sortMode = orderSort.value;
                const sortedCards = [...visibleCards].sort((a, b) => {
                    const dateA = Number(a.dataset.date || '0');
                    const dateB = Number(b.dataset.date || '0');
                    const totalA = Number(a.dataset.total || '0');
                    const totalB = Number(b.dataset.total || '0');

                    if (sortMode === 'oldest') return dateA - dateB;
                    if (sortMode === 'high-total') return totalB - totalA;
                    if (sortMode === 'low-total') return totalA - totalB;
                    return dateB - dateA;
                });

                sortedCards.forEach((card) => orderList.appendChild(card));

                visibleOrderCount.textContent = `${visibleCards.length} order(s)`;
                ordersNoMatch.hidden = visibleCards.length !== 0;
                resetOrderTools.disabled = searchTerm === '' && statusFilter === 'all' && orderSort.value === 'newest';
            };

            orderSearch.addEventListener('input', updateOrdersView);
            orderStatusFilter.addEventListener('change', updateOrdersView);
            orderSort.addEventListener('change', updateOrdersView);

            resetOrderTools.addEventListener('click', () => {
                orderSearch.value = '';
                orderStatusFilter.value = 'all';
                orderSort.value = 'newest';
                updateOrdersView();
            });

            updateOrdersView();
        }

        document.querySelectorAll('.profile-copy-order').forEach((button) => {
            button.addEventListener('click', async () => {
                const orderId = button.getAttribute('data-order-id') || '';
                if (!orderId) return;

                try {
                    await navigator.clipboard.writeText(`#${orderId}`);
                    const oldText = button.textContent;
                    button.textContent = 'Copied';
                    setTimeout(() => {
                        button.textContent = oldText;
                    }, 1200);
                } catch (error) {
                    button.textContent = 'Copy failed';
                    setTimeout(() => {
                        button.textContent = 'Copy Order ID';
                    }, 1200);
                }
            });
        });
    </script>
</body>
</html>
