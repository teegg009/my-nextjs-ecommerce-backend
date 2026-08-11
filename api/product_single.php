<?php
require_once '../config/database.php';

if(isset($_GET['id'])) {
    $id = $_GET['id'];
    $query = "SELECT * FROM products WHERE id = ? LIMIT 0,1";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $id);
    $stmt->execute();

    $product = $stmt->get_result()->fetch_assoc();
    echo json_encode($product ? $product : ["message" => "Product not found"]);
} else {
    http_response_code(400);
    echo json_encode(["message" => "Missing product id"]);
}
?>
