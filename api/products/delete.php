<?php
require_once '../../config/database.php';

header("Access-Control-Allow-Origin: http://localhost:3000");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: DELETE, OPTIONS");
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

$stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    if ($stmt->affected_rows === 0) {
        http_response_code(404);
        echo json_encode(["success" => false, "message" => "Product not found"]);
        exit();
    }
    echo json_encode(["success" => true, "message" => "Product deleted"]);
} else {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Failed to delete product"]);
}
