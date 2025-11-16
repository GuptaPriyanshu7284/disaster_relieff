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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$request_id = intval($input['request_id'] ?? 0);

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
    
    // Check if user owns this request
    if ($request_data['user_id'] != $_SESSION['user_id']) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Access denied']);
        exit;
    }
    
    // Check if request can be cancelled
    if (!in_array($request_data['status'], ['pending', 'assigned'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Request cannot be cancelled in current status']);
        exit;
    }
    
    // Update request status to cancelled
    $success = $request_model->updateStatus($request_id, 'cancelled', null, 'Cancelled by user');
    
    if ($success) {
        echo json_encode(['success' => true, 'message' => 'Request cancelled successfully']);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to cancel request']);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error']);
}
?>
