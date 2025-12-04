<?php
// process_return.php
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    header('Location: order_details.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$order_id = isset($_POST['order_id']) ? intval($_POST['order_id']) : 0;
$return_reason = $conn->real_escape_string($_POST['return_reason']);
$return_details = isset($_POST['return_details']) ? $conn->real_escape_string($_POST['return_details']) : '';

// Validate order
$order_check = $conn->query("SELECT id FROM orders WHERE id = $order_id AND user_id = $user_id AND status = 'completed'");

if ($order_check->num_rows == 0) {
    $_SESSION['error_message'] = "Order not found or not eligible for return.";
    header("Location: order_details.php?order_id=$order_id");
    exit();
}

// Check if return already exists
$return_check = $conn->query("SELECT id FROM returns WHERE order_id = $order_id AND user_id = $user_id");
if ($return_check->num_rows > 0) {
    $_SESSION['error_message'] = "Return request already submitted for this order.";
    header("Location: order_details.php?order_id=$order_id");
    exit();
}

// Insert return request
$insert_query = "INSERT INTO returns (order_id, user_id, return_reason, return_details, status, created_at) 
                 VALUES ($order_id, $user_id, '$return_reason', '$return_details', 'pending', NOW())";

if ($conn->query($insert_query)) {
    $_SESSION['success_message'] = "Return request submitted successfully!";
} else {
    $_SESSION['error_message'] = "Failed to submit return request.";
}

header("Location: order_details.php?order_id=$order_id");
exit();
?>