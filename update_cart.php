<?php
require_once 'config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $cart_id = isset($_POST['cart_id']) ? intval($_POST['cart_id']) : 0;
    $quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 0;
    $user_id = $_SESSION['user_id'];
    
    if ($cart_id == 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid cart item']);
        exit();
    }
    
    if ($quantity < 1) {
        $sql = "DELETE FROM cart WHERE id = $cart_id AND user_id = $user_id";
    } else {
        $cart_check = $conn->query("SELECT c.*, p.stock FROM cart c JOIN products p ON c.product_id = p.id WHERE c.id = $cart_id AND c.user_id = $user_id");
        
        if ($cart_check->num_rows == 0) {
            echo json_encode(['success' => false, 'message' => 'Cart item not found']);
            exit();
        }
        
        $cart_item = $cart_check->fetch_assoc();
        
        if ($quantity > $cart_item['stock']) {
            echo json_encode(['success' => false, 'message' => 'Not enough stock available']);
            exit();
        }
        
        $sql = "UPDATE cart SET quantity = $quantity WHERE id = $cart_id AND user_id = $user_id";
    }
    
    if ($conn->query($sql)) {
        $total_result = $conn->query("SELECT SUM(c.quantity * p.price) as total, SUM(c.quantity) as count 
                                      FROM cart c 
                                      JOIN products p ON c.product_id = p.id 
                                      WHERE c.user_id = $user_id");
        $totals = $total_result->fetch_assoc();
        
        echo json_encode([
            'success' => true, 
            'message' => 'Cart updated',
            'subtotal' => number_format($totals['total'], 2),
            'total' => number_format($totals['total'] + 10, 2),
            'count' => $totals['count'] ? $totals['count'] : 0
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error updating cart']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>