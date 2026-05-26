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

$product_id = intval($_GET['id'] ?? 0);
if ($product_id <= 0) {
    header('Location: dashboard.php');
    exit();
}

$message = '';
$success = '';

function inventory_badge_class(string $status, int $stock_quantity): string {
    $status = strtolower(trim($status));
    if ($stock_quantity <= 0) {
        return 'inventory-status-badge-out';
    }
    if ($status === 'inactive') {
        return 'inventory-status-badge-inactive';
    }
    if ($stock_quantity <= 3) {
        return 'inventory-status-badge-low';
    }
    return 'inventory-status-badge-active';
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

$categories = mysqli_query($connection, "SELECT * FROM categories ORDER BY name ASC");
$product_result = mysqli_query($connection, "SELECT * FROM products WHERE id=$product_id LIMIT 1");
if (!$product_result || mysqli_num_rows($product_result) !== 1) {
    header('Location: dashboard.php');
    exit();
}
$product = mysqli_fetch_assoc($product_result);
$current_stock = (int)($product['stock_quantity'] ?? 0);
$current_status = strtolower(trim((string)($product['availability_status'] ?? ($current_stock <= 0 ? 'inactive' : 'active'))));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_product') {
        $name = mysqli_real_escape_string($connection, trim($_POST['name']));
        $product_name = mysqli_real_escape_string($connection, trim($_POST['product_name'] ?? $_POST['name'] ?? ''));
        $phone_model = mysqli_real_escape_string($connection, trim($_POST['phone_model'] ?? $_POST['name'] ?? ''));
        $category_id = intval($_POST['category_id']);
        $description = mysqli_real_escape_string($connection, trim($_POST['description']));
        $price = floatval($_POST['price']);
        $stock_quantity = max(0, intval($_POST['stock_quantity'] ?? 0));
        $availability_status = strtolower(trim((string)($_POST['availability_status'] ?? 'active')));
        if ($stock_quantity <= 0) {
            $availability_status = 'inactive';
        } elseif (!in_array($availability_status, ['active', 'inactive'], true)) {
            $availability_status = 'active';
        }
        $slug = preg_replace('~[^\pL\d]+~u', '-', $name);
        $slug = iconv('utf-8', 'us-ascii//TRANSLIT', $slug);
        $slug = preg_replace('~[^-\w]+~', '', $slug);
        $slug = trim($slug, '-');
        $slug = preg_replace('~-+~', '-', $slug);
        $slug = strtolower($slug);
        if (empty($slug)) {
            $slug = 'product-' . time();
        }

        $image_url = $product['image_url'];
        $uploaded_images = upload_product_images($_FILES['images'] ?? [], $slug);
        if (!empty($uploaded_images)) {
            $image_url = implode(',', $uploaded_images);
        }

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
            $message = 'Product name and category are required.';
        } else {
            $update = "UPDATE products SET category_id=$category_id, name='$name', product_name='$product_name', phone_model='$phone_model', slug='$slug', description='$description', price=$price, image_url='$image_url', specs='$specs_json', stock_quantity=$stock_quantity, availability_status='$availability_status' WHERE id=$product_id";
            if (mysqli_query($connection, $update)) {
                $success = 'Product updated successfully.';
            } else {
                $message = 'Unable to update product: ' . mysqli_error($connection);
            }
        }
    }

    $product_result = mysqli_query($connection, "SELECT * FROM products WHERE id=$product_id LIMIT 1");
    $product = mysqli_fetch_assoc($product_result);
    $current_stock = (int)($product['stock_quantity'] ?? 0);
    $current_status = strtolower(trim((string)($product['availability_status'] ?? ($current_stock <= 0 ? 'inactive' : 'active'))));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Product - Pure Apple Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css?v=20260517a">
    <script>
        const savedTheme = localStorage.getItem('theme');
        const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
        const theme = savedTheme || (prefersDark ? 'dark' : 'light');
        document.documentElement.setAttribute('data-theme', theme);
    </script>
</head>
<body>
    <nav class="navbar premium" style="position: sticky; top:0; z-index:1000;">
        <div class="nav-container" style="padding: 12px 24px;">
            <a href="dashboard.php" class="logo"><i class="fa-solid fa-chevron-left me-2"></i><span>Back to Dashboard</span></a>
            <div class="nav-actions">
                <span class="inventory-status-badge <?php echo inventory_badge_class($current_status, $current_stock); ?>"><?php echo $current_stock <= 0 ? 'Out of Stock' : ($current_stock <= 3 ? 'Low Stock' : 'In Stock'); ?></span>
                <a href="dashboard.php#products" class="admin-action-btn">Products</a>
            </div>
        </div>
    </nav>

    <main class="content admin-main" style="padding-top: 24px;">
        <div class="container-fluid">
            <header class="admin-topbar" style="margin-bottom: 18px; align-items: flex-end;">
                <div>
                    <p class="admin-kicker">Product editor</p>
                    <h1>Edit product</h1>
                    <p class="store-subtext">Update inventory, availability, images, and product details in one place.</p>
                </div>
                <div class="admin-topbar-actions">
                    <a href="dashboard.php" class="admin-action-btn">Dashboard</a>
                    <a href="dashboard.php#products" class="admin-action-btn admin-action-btn-primary">All products</a>
                </div>
            </header>

            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>
            <?php if ($message): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <section class="admin-analytics-grid" style="grid-template-columns:minmax(0,1.15fr) minmax(300px,0.85fr); margin-bottom: 18px;">
                <article class="admin-panel">
                    <div class="admin-panel-header">
                        <div>
                            <p class="admin-panel-eyebrow">Edit form</p>
                            <h2>Update product</h2>
                        </div>
                    </div>
                    <form method="POST" enctype="multipart/form-data" id="edit-product-form" class="admin-form">
                        <input type="hidden" name="action" value="update_product">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Category</label>
                                <select name="category_id" class="form-select" required>
                                    <option value="">Choose category</option>
                                    <?php
                                    mysqli_data_seek($categories, 0);
                                    while ($cat = mysqli_fetch_assoc($categories)): ?>
                                        <option value="<?php echo $cat['id']; ?>" <?php echo $cat['id'] == $product['category_id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($cat['name']); ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label">Product Name</label>
                                <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($product['name']); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Display Product Name</label>
                                <input type="text" name="product_name" class="form-control" value="<?php echo htmlspecialchars($product['product_name'] ?? $product['name']); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Phone Model</label>
                                <input type="text" name="phone_model" class="form-control" value="<?php echo htmlspecialchars($product['phone_model'] ?? $product['name']); ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Price</label>
                                <input type="number" step="0.01" name="price" class="form-control" value="<?php echo htmlspecialchars($product['price']); ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Stock Quantity</label>
                                <input type="number" min="0" name="stock_quantity" class="form-control" value="<?php echo $current_stock; ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Availability</label>
                                <select name="availability_status" class="form-select">
                                    <option value="active" <?php echo $current_status === 'active' ? 'selected' : ''; ?>>Active</option>
                                    <option value="inactive" <?php echo $current_status === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Current Images</label>
                                <?php $current_images = array_filter(array_map('trim', preg_split('/[\r\n,;|]+/', (string)$product['image_url']))); ?>
                                <?php if (!empty($current_images)): ?>
                                    <div class="d-flex flex-wrap gap-2">
                                        <?php foreach ($current_images as $current_image): ?>
                                            <?php $current_image = normalize_image_path($current_image); ?>
                                            <?php if ($current_image): ?>
                                                <div style="width:92px;">
                                                    <img src="../<?php echo htmlspecialchars($current_image); ?>" style="width:100%; height:92px; object-fit:cover; border-radius:14px;" alt="Product image">
                                                </div>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="admin-inventory-subtext">No image uploaded yet.</div>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Upload New Images</label>
                                <input type="file" name="images[]" id="edit_product_images" class="form-control" accept="image/*" multiple>
                                <small class="form-text text-muted">Upload up to 5 photos. New files replace the current image set.</small>
                                <div id="edit-product-image-preview" class="d-flex flex-wrap gap-2 mt-3"></div>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Description</label>
                                <textarea name="description" class="form-control" rows="4"><?php echo htmlspecialchars($product['description']); ?></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Specifications</label>
                                <div id="spec-rows">
                                    <?php
                                    $specs = json_decode($product['specs'], true);
                                    if (is_array($specs) && count($specs) > 0) {
                                        foreach ($specs as $spec) {
                                            echo '<div class="row g-2 align-items-end mb-2 spec-row">
                                                <div class="col-md-5">
                                                    <input type="text" name="spec_title[]" class="form-control" placeholder="Specification title" value="' . htmlspecialchars($spec['title']) . '">
                                                </div>
                                                <div class="col-md-5">
                                                    <input type="text" name="spec_value[]" class="form-control" placeholder="Specification value" value="' . htmlspecialchars($spec['value']) . '">
                                                </div>
                                                <div class="col-md-2">
                                                    <button type="button" class="btn btn-outline-secondary btn-sm w-100 remove-spec">Remove</button>
                                                </div>
                                            </div>';
                                        }
                                    } else {
                                        echo '<div class="row g-2 align-items-end mb-2 spec-row">
                                            <div class="col-md-5">
                                                <input type="text" name="spec_title[]" class="form-control" placeholder="Specification title">
                                            </div>
                                            <div class="col-md-5">
                                                <input type="text" name="spec_value[]" class="form-control" placeholder="Specification value">
                                            </div>
                                            <div class="col-md-2">
                                                <button type="button" class="btn btn-outline-secondary btn-sm w-100 remove-spec">Remove</button>
                                            </div>
                                        </div>';
                                    }
                                    ?>
                                </div>
                                <button type="button" id="add-spec-btn" class="admin-action-btn">Add another specification</button>
                            </div>
                        </div>
                        <div class="mt-4 d-flex flex-wrap gap-2">
                            <button type="submit" class="admin-action-btn admin-action-btn-primary">Save Changes</button>
                            <a href="dashboard.php#products" class="admin-action-btn">Cancel</a>
                        </div>
                    </form>
                </article>

                <aside class="admin-panel">
                    <div class="admin-panel-header">
                        <div>
                            <p class="admin-panel-eyebrow">Inventory snapshot</p>
                            <h2>Current state</h2>
                        </div>
                    </div>
                    <div class="admin-inventory-meta mb-3">
                        <strong><?php echo htmlspecialchars($product['name']); ?></strong>
                        <span class="admin-inventory-subtext"><?php echo htmlspecialchars($product['product_name'] ?? $product['name']); ?></span>
                    </div>
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <span class="inventory-status-badge <?php echo inventory_badge_class($current_status, $current_stock); ?>">
                            <?php echo $current_stock <= 0 ? 'Out of Stock' : ($current_stock <= 3 ? 'Low Stock' : 'In Stock'); ?>
                        </span>
                        <span class="inventory-status-badge inventory-status-badge-<?php echo $current_status === 'inactive' ? 'inactive' : 'active'; ?>">
                            <?php echo ucfirst($current_status); ?>
                        </span>
                    </div>
                    <div class="admin-kpi-card" style="padding:16px; margin-bottom:16px;">
                        <span class="admin-kpi-label">Stock quantity</span>
                        <strong style="font-size:2rem; line-height:1.05;"><?php echo $current_stock; ?></strong>
                        <p style="margin-top:4px;">Inventory displayed on the storefront and used for checkout checks.</p>
                    </div>
                    <div class="admin-kpi-card" style="padding:16px; background: linear-gradient(135deg, rgba(134, 181, 255, 0.12), rgba(255,255,255,0.35));">
                        <span class="admin-kpi-label">Quick note</span>
                        <p style="margin-top:8px; margin-bottom:0;">Set stock to 0 to automatically mark the product inactive for buyers.</p>
                    </div>
                </aside>
            </section>
        </div>
    </main>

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

        createImagePreviewManager('edit_product_images', 'edit-product-image-preview', 5);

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
    </script>
</body>
</html>
