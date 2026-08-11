<?php
require_once '../config/database.php';

$search   = isset($_GET['search'])   ? '%' . $_GET['search'] . '%' : '%';
$category = isset($_GET['category']) ? $_GET['category'] : '';
$page     = isset($_GET['page'])     ? max(1, (int)$_GET['page'])  : 1;
$limit    = 50;
$offset   = ($page - 1) * $limit;

// ── Build query ──
if (!empty($category) && $category !== 'All') {
    // มี category filter
    $sql = "SELECT * FROM products WHERE name LIKE ? AND category = ? ORDER BY created_at DESC LIMIT ? OFFSET ?";
    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        http_response_code(500);
        echo json_encode(["success" => false, "message" => "Query error: " . $conn->error]);
        exit();
    }

    $stmt->bind_param("ssii", $search, $category, $limit, $offset);

} else {
    
    $sql = "SELECT * FROM products WHERE name LIKE ? ORDER BY created_at DESC LIMIT ? OFFSET ?";
    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        http_response_code(500);
        echo json_encode(["success" => false, "message" => "Query error: " . $conn->error]);
        exit();
    }

    $stmt->bind_param("sii", $search, $limit, $offset);
}

$stmt->execute();
$result = $stmt->get_result();

$products = [];
while ($row = $result->fetch_assoc()) {
    $row['price']          = (float)$row['price'];
    $row['original_price'] = $row['original_price'] ? (float)$row['original_price'] : null;
    $row['stock']          = (int)$row['stock'];
    $row['rating']         = (float)($row['rating'] ?? 4.5);
    $row['reviews']        = (int)($row['reviews']  ?? 0);
    $products[] = $row;
}


if (!empty($category) && $category !== 'All') {
    $countStmt = $conn->prepare("SELECT COUNT(*) FROM products WHERE name LIKE ? AND category = ?");
    $countStmt->bind_param("ss", $search, $category);
} else {
    $countStmt = $conn->prepare("SELECT COUNT(*) FROM products WHERE name LIKE ?");
    $countStmt->bind_param("s", $search);
}
$countStmt->execute();
$total = (int)$countStmt->get_result()->fetch_row()[0];

echo json_encode([
    "success" => true,
    "data"    => $products,
    "total"   => $total,
    "page"    => $page,
]);