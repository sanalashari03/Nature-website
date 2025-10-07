<?php
session_start();
require_once("config/database.php");

// Check if user is logged in and is admin
// if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 1) {
//     header("Location: index.php");
//     exit();
// }

$database = new Database();
$db = $database->getConnection();

// Fetch roles for dropdown
try {
    $stmt = $db->query("SELECT role_id, role_type FROM role WHERE is_active = 'Active'");
    $roles = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $roles = [];
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = [];
    
    // Validate input
    if (empty($_POST['first_name'])) $errors[] = "First name is required";
    if (empty($_POST['last_name'])) $errors[] = "Last name is required";
    if (empty($_POST['email'])) $errors[] = "Email is required";
    if (empty($_POST['password'])) $errors[] = "Password is required";
    if (empty($_POST['role_id'])) $errors[] = "Role is required";
    
    // Validate email format
    if (!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }
    
    // Check if email already exists
    try {
        $stmt = $db->prepare("SELECT user_id FROM user WHERE email = :email");
        $stmt->bindParam(":email", $_POST['email']);
        $stmt->execute();
        if ($stmt->rowCount() > 0) {
            $errors[] = "Email already exists";
        }
    } catch(PDOException $e) {
        $errors[] = "Error checking email: " . $e->getMessage();
    }
    
    // If no errors, proceed with insertion
    if (empty($errors)) {
        try {
            // Handle file upload
            $user_image = '';
            if (isset($_FILES['user_image']) && $_FILES['user_image']['error'] === UPLOAD_ERR_OK) {
                $upload_dir = 'uploads/users/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $file_extension = strtolower(pathinfo($_FILES['user_image']['name'], PATHINFO_EXTENSION));
                $allowed_extensions = ['jpg', 'jpeg', 'png'];
                
                if (in_array($file_extension, $allowed_extensions)) {
                    $new_filename = uniqid() . '.' . $file_extension;
                    if (move_uploaded_file($_FILES['user_image']['tmp_name'], $upload_dir . $new_filename)) {
                        $user_image = $new_filename;
                    }
                }
            }
            
            $query = "INSERT INTO user (role_id, first_name, last_name, email, password, gender, 
                                      date_of_birth, user_image, address, is_approved, is_active, created_at) 
                     VALUES (:role_id, :first_name, :last_name, :email, :password, :gender,
                             :date_of_birth, :user_image, :address, :is_approved, :is_active, NOW())";
            
            $stmt = $db->prepare($query);
            
            $hashed_password = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $is_approved = 'Approved'; // Admin-created users are automatically approved
            $is_active = 'Active';
            
            $stmt->bindParam(":role_id", $_POST['role_id']);
            $stmt->bindParam(":first_name", $_POST['first_name']);
            $stmt->bindParam(":last_name", $_POST['last_name']);
            $stmt->bindParam(":email", $_POST['email']);
            $stmt->bindParam(":password", $hashed_password);
            $stmt->bindParam(":gender", $_POST['gender']);
            $stmt->bindParam(":date_of_birth", $_POST['date_of_birth']);
            $stmt->bindParam(":user_image", $user_image);
            $stmt->bindParam(":address", $_POST['address']);
            $stmt->bindParam(":is_approved", $is_approved);
            $stmt->bindParam(":is_active", $is_active);
            
            $stmt->execute();
            
            $_SESSION['success'] = "User added successfully!";
            header("Location: users.php");
            exit();
            
        } catch(PDOException $e) {
            $errors[] = "Error adding user: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add User - Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/boxicons@2.0.7/css/boxicons.min.css" rel="stylesheet">
    <style>
        .sidebar {
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            width: 250px;
            background: #2c3e50;
            color: white;
            padding-top: 20px;
        }
        .main-content {
            margin-left: 250px;
            padding: 20px;
        }
        .nav-link {
            color: rgba(255,255,255,0.8);
        }
        .nav-link:hover {
            color: white;
        }
    </style>
</head>
<body>
    <!-- Sidebar (same as dashboard.php) -->
    <div class="sidebar">
        <div class="d-flex flex-column align-items-center mb-4">
            <img src="https://via.placeholder.com/80" class="rounded-circle mb-2" alt="Admin">
            <h5 class="text-white">   <?php 
                echo isset($_SESSION['user_name']) 
                    ? htmlspecialchars($_SESSION['user_name']) 
                    : 'Admin'; 
            ?>
        </div>
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link" href="dashboard.php">
                    <i class='bx bxs-dashboard'></i> Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link active" href="users.php">
                    <i class='bx bxs-user'></i> Users
                </a>
            </li>
            <!-- Other menu items same as dashboard.php -->
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Add New User</h2>
            <a href="users.php" class="btn btn-secondary">
                <i class='bx bx-arrow-back'></i> Back to Users
            </a>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul class="mb-0">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">First Name</label>
                            <input type="text" class="form-control" name="first_name" required
                                   value="<?php echo isset($_POST['first_name']) ? htmlspecialchars($_POST['first_name']) : ''; ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Last Name</label>
                            <input type="text" class="form-control" name="last_name" required
                                   value="<?php echo isset($_POST['last_name']) ? htmlspecialchars($_POST['last_name']) : ''; ?>">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="email" required
                                   value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" class="form-control" name="password" required>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Role</label>
                            <select class="form-select" name="role_id" required>
                                <option value="">Select Role</option>
                                <?php foreach ($roles as $role): ?>
                                    <option value="<?php echo $role['role_id']; ?>"
                                            <?php echo isset($_POST['role_id']) && $_POST['role_id'] == $role['role_id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($role['role_type']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Gender</label>
                            <select class="form-select" name="gender">
                                <option value="Male" <?php echo isset($_POST['gender']) && $_POST['gender'] === 'Male' ? 'selected' : ''; ?>>Male</option>
                                <option value="Female" <?php echo isset($_POST['gender']) && $_POST['gender'] === 'Female' ? 'selected' : ''; ?>>Female</option>
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Date of Birth</label>
                            <input type="date" class="form-control" name="date_of_birth"
                                   value="<?php echo isset($_POST['date_of_birth']) ? htmlspecialchars($_POST['date_of_birth']) : ''; ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Profile Image</label>
                            <input type="file" class="form-control" name="user_image" accept="image/*">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Address</label>
                        <textarea class="form-control" name="address" rows="3"><?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : ''; ?></textarea>
                    </div>

                    <div class="text-end">
                        <button type="submit" class="btn btn-primary">
                            <i class='bx bx-save'></i> Add User
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
