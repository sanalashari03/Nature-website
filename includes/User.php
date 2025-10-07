<?php
class User {
    private $db;
    private $user_id;
    private $status;

    public function __construct($db) {
        $this->db = $db;
    }

    // Get user status
    public function getUserStatus($user_id) {
        try {
            $query = "SELECT status FROM users WHERE id = :user_id";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC)['status'];
        } catch (PDOException $e) {
            error_log("Error getting user status: " . $e->getMessage());
            return false;
        }
    }

    // Update user status
    public function updateUserStatus($user_id, $new_status) {
        try {
            $this->db->beginTransaction();

            $valid_statuses = ['active', 'inactive', 'pending', 'approved'];
            if (!in_array($new_status, $valid_statuses)) {
                throw new Exception("Invalid status provided");
            }

            $query = "UPDATE users SET 
                     status = :status,
                     updated_at = NOW()
                     WHERE id = :user_id";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':status', $new_status, PDO::PARAM_STR);
            $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
            
            $result = $stmt->execute();
            
            if ($result) {
                $this->db->commit();
                return [
                    'success' => true,
                    'message' => "User status updated successfully to " . $new_status
                ];
            } else {
                $this->db->rollBack();
                return [
                    'success' => false,
                    'message' => "Failed to update user status"
                ];
            }
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("Error updating user status: " . $e->getMessage());
            return [
                'success' => false,
                'message' => "Error: " . $e->getMessage()
            ];
        }
    }

    // Get all users with their statuses
    public function getAllUsers() {
        try {
            $query = "SELECT id, username, email, status, created_at, updated_at 
                     FROM users 
                     ORDER BY created_at DESC";
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching users: " . $e->getMessage());
            return false;
        }
    }

    // Get users by status
    public function getUsersByStatus($status) {
        try {
            $query = "SELECT id, username, email, status, created_at, updated_at 
                     FROM users 
                     WHERE status = :status 
                     ORDER BY created_at DESC";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':status', $status, PDO::PARAM_STR);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching users by status: " . $e->getMessage());
            return false;
        }
    }
} 