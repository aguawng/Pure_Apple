<?php
$connection = mysqli_connect("localhost", "root", "", "TeamA");

if (!$connection) {
    die("Database connection failed: " . mysqli_connect_error());
}

mysqli_query($connection, "ALTER TABLE users ADD COLUMN IF NOT EXISTS phone VARCHAR(30) DEFAULT NULL");
mysqli_query($connection, "ALTER TABLE users ADD COLUMN IF NOT EXISTS address_line1 VARCHAR(255) DEFAULT NULL");
mysqli_query($connection, "ALTER TABLE users ADD COLUMN IF NOT EXISTS address_line2 VARCHAR(255) DEFAULT NULL");
mysqli_query($connection, "ALTER TABLE users ADD COLUMN IF NOT EXISTS city VARCHAR(100) DEFAULT NULL");
mysqli_query($connection, "ALTER TABLE users ADD COLUMN IF NOT EXISTS state VARCHAR(100) DEFAULT NULL");
mysqli_query($connection, "ALTER TABLE users ADD COLUMN IF NOT EXISTS postal_code VARCHAR(20) DEFAULT NULL");
mysqli_query($connection, "ALTER TABLE users ADD COLUMN IF NOT EXISTS special_notes TEXT");

mysqli_query($connection, "CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    total DECIMAL(10,2) NOT NULL DEFAULT 0,
    status VARCHAR(50) NOT NULL DEFAULT 'pending',
    shipping_address TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_orders_user_id (user_id),
    CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
)");

mysqli_query($connection, "CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NULL,
    quantity INT NOT NULL DEFAULT 1,
    unit_price DECIMAL(10,2) NOT NULL DEFAULT 0,
    INDEX idx_order_items_order_id (order_id),
    INDEX idx_order_items_product_id (product_id),
    CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_order_items_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
)");

mysqli_query($connection, "CREATE TABLE IF NOT EXISTS support_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    full_name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'new',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_support_messages_user_id (user_id),
    INDEX idx_support_messages_status (status),
    CONSTRAINT fk_support_messages_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
)");

mysqli_query($connection, "ALTER TABLE products ADD COLUMN IF NOT EXISTS product_name VARCHAR(255) NULL");
mysqli_query($connection, "ALTER TABLE products ADD COLUMN IF NOT EXISTS phone_model VARCHAR(255) NULL");
mysqli_query($connection, "ALTER TABLE products ADD COLUMN IF NOT EXISTS stock_quantity INT NOT NULL DEFAULT 0");
mysqli_query($connection, "ALTER TABLE products ADD COLUMN IF NOT EXISTS availability_status VARCHAR(20) NOT NULL DEFAULT 'active'");

mysqli_query($connection, "UPDATE products SET product_name = name WHERE COALESCE(product_name, '') = ''");
mysqli_query($connection, "UPDATE products SET phone_model = product_name WHERE COALESCE(phone_model, '') = ''");
mysqli_query($connection, "UPDATE products SET availability_status = 'inactive' WHERE stock_quantity <= 0");
mysqli_query($connection, "UPDATE products SET availability_status = 'active' WHERE stock_quantity > 0 AND availability_status NOT IN ('active', 'inactive')");
?>