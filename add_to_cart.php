<?php
require_once 'config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
    $quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 1;
    $user_id = $_SESSION['user_id'];
    
    if ($product_id == 0 || $quantity < 1) {
        echo json_encode(['success' => false, 'message' => 'Invalid product or quantity']);
        exit();
    }
    
    $product_check = $conn->query("SELECT stock FROM products WHERE id = $product_id");
    
    if ($product_check->num_rows == 0) {
        echo json_encode(['success' => false, 'message' => 'Product not found']);
        exit();
    }
    
    $product = $product_check->fetch_assoc();
    
    if ($product['stock'] < $quantity) {
        echo json_encode(['success' => false, 'message' => 'Not enough stock available']);
        exit();
    }
    
    $existing_cart = $conn->query("SELECT * FROM cart WHERE user_id = $user_id AND product_id = $product_id");
    
    if ($existing_cart->num_rows > 0) {
        $cart_item = $existing_cart->fetch_assoc();
        $new_quantity = $cart_item['quantity'] + $quantity;
        
        if ($new_quantity > $product['stock']) {
            echo json_encode(['success' => false, 'message' => 'Cannot add more than available stock']);
            exit();
        }
        
        $sql = "UPDATE cart SET quantity = $new_quantity WHERE user_id = $user_id AND product_id = $product_id";
    } else {
        $sql = "INSERT INTO cart (user_id, product_id, quantity) VALUES ($user_id, $product_id, $quantity)";
    }
    
    if ($conn->query($sql)) {
        $cart_result = $conn->query("SELECT SUM(quantity) as count FROM cart WHERE user_id = $user_id");
        $cart_data = $cart_result->fetch_assoc();
        $cart_count = $cart_data['count'];
        
        echo json_encode(['success' => true, 'message' => 'Product added to cart', 'cart_count' => $cart_count]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error adding to cart']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>