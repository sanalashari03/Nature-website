<?php
session_start();
require_once("config/database.php");

// // Check if user is logged in and is admin
// if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 1) {
//     header("Location: index.php");
//     exit();
// }

$database = new Database();
$db = $database->getConnection();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $blog_title = filter_input(INPUT_POST, 'blog_title', FILTER_SANITIZE_STRING);
    $description = filter_input(INPUT_POST, 'description', FILTER_SANITIZE_STRING);
    $user_id = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
    $blog_status = filter_input(INPUT_POST, 'blog_status', FILTER_SANITIZE_STRING);
    $post_per_page = filter_input(INPUT_POST, 'post_per_page', FILTER_VALIDATE_INT) ?: 10; // Default to 10

    // Handle file upload
    $blog_background_image = '';
    if (isset($_FILES['blog_image']) && $_FILES['blog_image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/blogs/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $file_extension = strtolower(pathinfo($_FILES['blog_image']['name'], PATHINFO_EXTENSION));
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];

        if (in_array($file_extension, $allowed_extensions)) {
            $blog_background_image = uniqid() . '.' . $file_extension;
            move_uploaded_file($_FILES['blog_image']['tmp_name'], $upload_dir . $blog_background_image);
        }
    }

    if (empty($blog_title)) {
        $_SESSION['error'] = "Blog title is required";
    } else {
        try {
            $query = "INSERT INTO blog (blog_title, post_per_page, user_id, blog_status, blog_background_image, created_at) 
                     VALUES (:blog_title, :post_per_page, :user_id, :blog_status, :blog_background_image, NOW())";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(":blog_title", $blog_title);
            $stmt->bindParam(":post_per_page", $post_per_page);
            $stmt->bindParam(":user_id", $user_id);
            $stmt->bindParam(":blog_status", $blog_status);
            $stmt->bindParam(":blog_background_image", $blog_background_image);
            
            if ($stmt->execute()) {
                $_SESSION['success'] = "Blog added successfully!";
                header("Location: blogs.php");
                exit();
            } else {
                $_SESSION['error'] = "Failed to add blog";
            }
        } catch(PDOException $e) {
            $_SESSION['error'] = "Error: " . $e->getMessage();
        }
    }
}

// Fetch active users for the dropdown
try {
    $stmt = $db->query("SELECT user_id, first_name, last_name FROM user WHERE is_active = 'Active' ORDER BY first_name, last_name");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $users = [];
    $_SESSION['error'] = "Error fetching users: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Blog - Admin Dashboard</title>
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
        .preview-image {
            max-width: 200px;
            max-height: 200px;
            object-fit: cover;
            border-radius: 4px;
            display: none;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="d-flex flex-column align-items-center mb-4">
            <img src="https://via.placeholder.com/80" class="rounded-circle mb-2" alt="Admin">
            <h5 class="text-white"></h5>
        </div>
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link" href="dashboard.php">
                    <i class='bx bxs-dashboard'></i> Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="users.php">
                    <i class='bx bxs-user'></i> Users
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="posts.php">
                    <i class='bx bxs-file'></i> Posts
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link active" href="blogs.php">
                    <i class='bx bxs-blog'></i> Blogs
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="categories.php">
                    <i class='bx bxs-category'></i> Categories
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="comments.php">
                    <i class='bx bxs-comment'></i> Comments
                </a>
            </li>
            <li class="nav-item mt-4">
                <a class="nav-link text-danger" href="auth/logout.php">
                    <i class='bx bxs-log-out'></i> Logout
                </a>
            </li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Add New Blog</h2>
            <a href="blogs.php" class="btn btn-secondary">
                <i class='bx bx-arrow-back'></i> Back to Blogs
            </a>
        </div>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger">
                <?php 
                    echo $_SESSION['error'];
                    unset($_SESSION['error']);
                ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label for="blog_title" class="form-label">Blog Title</label>
                        <input type="text" class="form-control" id="blog_title" name="blog_title" required>
                    </div>

                    <div class="mb-3">
                        <label for="post_per_page" class="form-label">Posts Per Page</label>
                        <input type="number" class="form-control" id="post_per_page" name="post_per_page" value="10" min="1" required>
                    </div>

                    <div class="mb-3">
                        <label for="user_id" class="form-label">Blog Owner</label>
                        <select class="form-select" id="user_id" name="user_id" required>
                            <option value="">Select Owner</option>
                            <?php foreach ($users as $user): ?>
                                <option value="<?php echo $user['user_id']; ?>">
                                    <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="blog_image" class="form-label">Blog Background Image</label>
                        <input type="file" class="form-control" id="blog_image" name="blog_image" accept="image/*">
                        <img id="image_preview" class="mt-2 preview-image" src="#" alt="Preview">
                    </div>

                    <div class="mb-3">
                        <label for="blog_status" class="form-label">Status</label>
                        <select class="form-select" id="blog_status" name="blog_status" required>
                            <option value="Active">Active</option>
                            <option value="InActive">Inactive</option>
                        </select>
                    </div>

                    <div class="text-end">
                        <button type="submit" class="btn btn-primary">
                            <i class='bx bx-save'></i> Save Blog
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Image preview
        document.getElementById('blog_image').addEventListener('change', function(e) {
            const preview = document.getElementById('image_preview');
            const file = e.target.files[0];
            
            if (file) {
                preview.style.display = 'block';
                preview.src = URL.createObjectURL(file);
            } else {
                preview.style.display = 'none';
            }
        });
    </script>
</body>
</html> 