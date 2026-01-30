<?php
require_once '../config.php';

if(!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['error' => 'Not authenticated']);
    exit;
}

header('Content-Type: application/json');

$user_id = $_SESSION['user_id'];

// Get latest order updates
$query = "SELECT id, status, payment_status, updated_at FROM orders WHERE user_id = $user_id ORDER BY created_at DESC LIMIT 10";
$result = mysqli_query($conn, $query);

$orders = [];
while($row = mysqli_fetch_assoc($result)) {
    $orders[] = $row;
}

echo json_encode(['success' => true, 'orders' => $orders]);
?>