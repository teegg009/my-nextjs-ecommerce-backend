<?php
require_once '../../config/database.php';

header("Access-Control-Allow-Origin: http://localhost:3000");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }

$data = json_decode(file_get_contents("php://input"), true);

// Validate
if (empty($data['name'])) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Name is required"]);
    exit();
}
if (empty($data['email']) || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Valid email is required"]);
    exit();
}
if (empty($data['password']) || strlen($data['password']) < 6) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Password must be at least 6 characters"]);
    exit();
}

// เช็ค email ซ้ำ
$check = $conn->prepare("SELECT id FROM users WHERE email = ?");
$check->bind_param("s", $data['email']);
$check->execute();
if ($check->get_result()->num_rows > 0) {
    http_response_code(409);
    echo json_encode(["success" => false, "message" => "This email is already registered"]);
    exit();
}

// บันทึก
$name   = htmlspecialchars(trim($data['name']));
$email  = trim($data['email']);
$hashed = password_hash($data['password'], PASSWORD_BCRYPT);

$stmt = $conn->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
$stmt->bind_param("sss", $name, $email, $hashed);

if ($stmt->execute()) {
    http_response_code(201);
    echo json_encode(["success" => true, "message" => "Account created successfully"]);
} else {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Registration failed, please try again"]);
}