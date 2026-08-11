<?php
require_once '../../config/database.php';

header("Access-Control-Allow-Origin: http://localhost:3000");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: PUT, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }

if (!requireAdmin($conn)) {
    http_response_code(403);
    echo json_encode(["success" => false, "message" => "Admin access required"]);
    exit();
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Missing or invalid product id"]);
    exit();
}
$id = (int)$_GET['id'];

$data = json_decode(file_get_contents("php://input"), true);

if (empty($data['name']) || !isset($data['price']) || !is_numeric($data['price'])) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Name and price are required"]);
    exit();
}

$name           = trim($data['name']);
$description    = $data['description'] ?? null;
$price          = (float)$data['price'];
$originalPrice  = isset($data['original_price']) && $data['original_price'] !== '' ? (float)$data['original_price'] : null;
$stock          = isset($data['stock']) ? (int)$data['stock'] : 0;
$imageUrl       = $data['image_url'] ?? '';
$category       = $data['category'] ?? '';
$badge          = in_array($data['badge'] ?? null, ['sale', 'new', 'hot'], true) ? $data['badge'] : null;

$stmt = $conn->prepare(
    "UPDATE products
     SET name = ?, description = ?, price = ?, original_price = ?, stock = ?, image_url = ?, category = ?, badge = ?
     WHERE id = ?"
);
$stmt->bind_param(
    "ssddisssi",
    $name, $description, $price, $originalPrice, $stock, $imageUrl, $category, $badge, $id
);

if ($stmt->execute()) {
    if ($stmt->affected_rows === 0) {
        // ค่าที่ update อาจเหมือนของเดิมทุกฟิลด์ก็ได้ (ไม่ใช่ error) เลยเช็คว่ามีสินค้านี้จริงไหมแทน
        $check = $conn->prepare("SELECT id FROM products WHERE id = ?");
        $check->bind_param("i", $id);
        $check->execute();
        if ($check->get_result()->num_rows === 0) {
            http_response_code(404);
            echo json_encode(["success" => false, "message" => "Product not found"]);
            exit();
        }
    }
    echo json_encode(["success" => true, "message" => "Product updated"]);
} else {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Failed to update product"]);
}
