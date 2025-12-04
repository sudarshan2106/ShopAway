<?php
require_once 'config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $cart_id = isset($_POST['cart_id']) ? intval($_POST['cart_id']) : 0;
    $user_id = $_SESSION['user_id'];
    
    if ($cart_id == 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid cart item']);
        exit();
    }
    
    $sql = "DELETE FROM cart WHERE id = $cart_id AND user_id = $user_id";
    
    if ($conn->query($sql)) {
        $total_result = $conn->query("SELECT SUM(c.quantity * p.price) as total, SUM(c.quantity) as count 
                                      FROM cart c 
                                      JOIN products p ON c.product_id = p.id 
                                      WHERE c.user_id = $user_id");
        $totals = $total_result->fetch_assoc();
        
        echo json_encode([
            'success' => true, 
            'message' => 'Item removed from cart',
            'subtotal' => $totals['total'] ? number_format($totals['total'], 2) : '0.00',
            'total' => $totals['total'] ? number_format($totals['total'] + 10, 2) : '10.00',
            'count' => $totals['count'] ? $totals['count'] : 0
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error removing item']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>