<?php
require_once '../../config/database.php';

header("Access-Control-Allow-Origin: http://localhost:3000");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }

if (!requireAdmin($conn)) {
    http_response_code(403);
    echo json_encode(["success" => false, "message" => "Admin access required"]);
    exit();
}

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
    "INSERT INTO products (name, description, price, original_price, stock, image_url, category, badge)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
);
$stmt->bind_param("ssddisss", $name, $description, $price, $originalPrice, $stock, $imageUrl, $category, $badge);

if ($stmt->execute()) {
    http_response_code(201);
    echo json_encode(["success" => true, "message" => "Product created", "id" => $conn->insert_id]);
} else {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Failed to create product"]);
}
