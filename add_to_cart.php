<?php
session_start();
require_once __DIR__ . '/connect.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed'
    ]);
    exit;
}

$payload = json_decode(file_get_contents('php://input'), true);
$product_id = 0;

if (is_array($payload) && isset($payload['product_id'])) {
    $product_id = (int)$payload['product_id'];
} elseif (isset($_POST['product_id'])) {
    $product_id = (int)$_POST['product_id'];
}

if ($product_id <= 0) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid product id'
    ]);
    exit;
}

$stmt = mysqli_prepare($connection, "SELECT id, name, price, image_url, COALESCE(stock_quantity, 0) AS stock_quantity, COALESCE(NULLIF(availability_status, ''), IF(COALESCE(stock_quantity, 0) <= 0, 'inactive', 'active')) AS availability_status FROM products WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, 'i', $product_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$product = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$product) {
    http_response_code(404);
    echo json_encode([
        'success' => false,
        'message' => 'Product not found'
    ]);
    exit;
}

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$cart_key = (string)$product['id'];
$available_stock = (int)($product['stock_quantity'] ?? 0);
$availability_status = strtolower(trim((string)($product['availability_status'] ?? 'active')));
$existing_quantity = isset($_SESSION['cart'][$cart_key]) ? (int)$_SESSION['cart'][$cart_key]['quantity'] : 0;

if ($available_stock <= 0 || $availability_status !== 'active') {
    http_response_code(409);
    echo json_encode([
        'success' => false,
        'message' => 'This product is out of stock right now.'
    ]);
    exit;
}

if (($existing_quantity + 1) > $available_stock) {
    http_response_code(409);
    echo json_encode([
        'success' => false,
        'message' => 'No more stock available for this product.'
    ]);
    exit;
}

if (isset($_SESSION['cart'][$cart_key])) {
    $_SESSION['cart'][$cart_key]['quantity'] += 1;
} else {
    $_SESSION['cart'][$cart_key] = [
        'id' => (int)$product['id'],
        'name' => $product['name'],
        'price' => (float)$product['price'],
        'image_url' => $product['image_url'],
        'quantity' => 1
    ];
}

$cart_count = 0;
foreach ($_SESSION['cart'] as $item) {
    $cart_count += (int)$item['quantity'];
}

echo json_encode([
    'success' => true,
    'message' => $product['name'] . ' added to cart',
    'cart_count' => $cart_count
]);
