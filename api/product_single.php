<?php
require_once '../config/database.php';

if(isset($_GET['id'])) {
    $id = $_GET['id'];
    $query = "SELECT * FROM products WHERE id = ? LIMIT 0,1";
    $stmt = $conn->prepare($query);
    $stmt->execute([$id]);
    
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    echo json_encode($product ? $product : ["message" => "Product not found"]);
}
?>
