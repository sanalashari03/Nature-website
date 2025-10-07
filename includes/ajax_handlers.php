<?php
session_start();
require_once("../config/database.php");

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 1) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access']);
    exit();
}

$database = new Database();
$db = $database->getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = filter_input(INPUT_POST, 'type', FILTER_SANITIZE_STRING);
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    $status = filter_input(INPUT_POST, 'status', FILTER_SANITIZE_STRING);
    
    if (!$id || !in_array($status, ['Active', 'InActive'])) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid parameters']);
        exit();
    }

    try {
        switch ($type) {
            case 'post':
                $query = "UPDATE post SET post_status = :status WHERE post_id = :id";
                break;
            case 'category':
                $query = "UPDATE category SET category_status = :status WHERE category_id = :id";
                break;
            case 'user':
                // Don't allow deactivating your own account
                if ($id == $_SESSION['user_id']) {
                    echo json_encode(['status' => 'error', 'message' => 'You cannot change your own status']);
                    exit();
                }
                $query = "UPDATE user SET is_active = :status WHERE user_id = :id";
                break;
            default:
                echo json_encode(['status' => 'error', 'message' => 'Invalid type']);
                exit();
        }

        $stmt = $db->prepare($query);
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':id', $id);
        
        if ($stmt->execute()) {
            echo json_encode([
                'status' => 'success', 
                'message' => ucfirst($type) . ' status updated successfully',
                'new_status' => $status
            ]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to update status']);
        }
    } catch(PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
}
?> 