<?php
require_once '../config.php';
require_once '../User.php';

// Check if the request is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

// Check if user is logged in and has admin privileges
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

// Get POST data
$user_id = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
$new_status = filter_input(INPUT_POST, 'status', FILTER_SANITIZE_STRING);

if (!$user_id || !$new_status) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
    exit;
}

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Map status values to database values
    $status_mapping = [
        'active' => 'Active',
        'inactive' => 'InActive',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
        'pending' => 'Pending'
    ];

    if (!isset($status_mapping[$new_status])) {
        throw new Exception('Invalid status value');
    }

    $db_status = $status_mapping[$new_status];
    
    // Determine which field to update based on status
    if (in_array($new_status, ['active', 'inactive'])) {
        $query = "UPDATE user SET is_active = :status, updated_at = NOW() WHERE user_id = :user_id";
    } else {
        $query = "UPDATE user SET is_approved = :status, updated_at = NOW() WHERE user_id = :user_id";
    }

    $stmt = $conn->prepare($query);
    $stmt->bindParam(':status', $db_status, PDO::PARAM_STR);
    $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
    
    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => "User status updated successfully to " . ucfirst($new_status)
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => "Failed to update user status"
        ]);
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => "Error: " . $e->getMessage()
    ]);
}
exit; 