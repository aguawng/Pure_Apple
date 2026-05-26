<?php
// Seed default specs for iPhone products when `specs` is empty.
require_once __DIR__ . '/../connect.php';

if (!isset($connection)) {
    echo "No database connection available.\n";
    exit;
}

$mapping = [
    'iphone 17 pro max' => [
        ['title' => 'Display', 'value' => '6.7‑inch Super Retina XDR'],
        ['title' => 'Chip', 'value' => 'A18 Pro'],
        ['title' => 'Camera', 'value' => '48MP triple-camera system'],
        ['title' => 'Battery', 'value' => 'All‑day battery life'],
    ],
    'iphone 17 pro' => [
        ['title' => 'Display', 'value' => '6.1‑inch Super Retina XDR'],
        ['title' => 'Chip', 'value' => 'A18 Pro'],
        ['title' => 'Camera', 'value' => '48MP camera system'],
        ['title' => 'Battery', 'value' => 'All‑day battery life'],
    ],
    'iphone 17' => [
        ['title' => 'Display', 'value' => '6.1‑inch Super Retina XDR'],
        ['title' => 'Chip', 'value' => 'A17/A18 (varies)'],
        ['title' => 'Camera', 'value' => 'Advanced main camera'],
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

$q = "SELECT p.id, p.name, p.specs FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE c.name = 'iPhone'";
$res = mysqli_query($connection, $q);
if (!$res) {
    echo "Query failed: " . mysqli_error($connection) . "\n";
    exit;
}

$updated = 0;
while ($row = mysqli_fetch_assoc($res)) {
    $name = strtolower($row['name'] ?? '');
    $current = trim((string)$row['specs']);
    if ($current !== '') {
        continue; // do not overwrite existing specs
    }

    foreach ($mapping as $key => $specs) {
        if (strpos($name, $key) !== false) {
            $json = json_encode($specs, JSON_UNESCAPED_UNICODE);
            $id = (int)$row['id'];
            $u = "UPDATE products SET specs = '" . mysqli_real_escape_string($connection, $json) . "' WHERE id = $id LIMIT 1";
            if (mysqli_query($connection, $u)) {
                echo "Updated product id=$id name=\"{$row['name']}\"\n";
                $updated++;
            } else {
                echo "Failed to update id=$id: " . mysqli_error($connection) . "\n";
            }
            break;
        }
    }
}

echo "Done. Updated $updated product(s).\n";

?>
