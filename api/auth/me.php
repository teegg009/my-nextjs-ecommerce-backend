<?php
require_once '../../config/database.php';

header("Access-Control-Allow-Origin: http://localhost:3000");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }

$userId = getAuthenticatedUserId();
if (!$userId) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Invalid or expired token"]);
    exit();
}

$stmt = $conn->prepare("SELECT id, name, email, role FROM users WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $userId);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "User not found"]);
    exit();
}

echo json_encode([
    "success" => true,
    "user" => [
        "id"    => (int)$user['id'],
        "name"  => $user['name'],
        "email" => $user['email'],
        "role"  => $user['role'],
    ],
]);
