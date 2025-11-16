<?php
header('Content-Type: application/json');
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../models/Request.php';

// Check if user is logged in
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$request_id = intval($_GET['id'] ?? 0);

if ($request_id <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid request ID']);
    exit;
}

try {
    $database = new Database();
    $db = $database->getConnection();
    $request_model = new Request($db);
    
    $request_data = $request_model->getById($request_id);
    
    if (!$request_data) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Request not found']);
        exit;
    }
    
    // Check if user owns this request or is admin
    if ($request_data['user_id'] != $_SESSION['user_id'] && !isAdmin()) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Access denied']);
        exit;
    }
    
    echo json_encode([
        'success' => true,
        'request' => $request_data
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error']);
}
?>
