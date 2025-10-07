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

// Get blog ID from URL
$blog_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$blog_id) {
    $_SESSION['error'] = "Invalid blog ID";
    header("Location: blogs.php");
    exit();
}

// Fetch blog details
try {
    $stmt = $db->prepare("SELECT * FROM blog WHERE blog_id = :blog_id");
    $stmt->bindParam(":blog_id", $blog_id);
    $stmt->execute();
    $blog = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$blog) {
        $_SESSION['error'] = "Blog not found";
        header("Location: blogs.php");
        exit();
    }
} catch(PDOException $e) {
    $_SESSION['error'] = "Error fetching blog: " . $e->getMessage();
    header("Location: blogs.php");
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = filter_input(INPUT_POST, 'title', FILTER_SANITIZE_STRING);
    $description = filter_input(INPUT_POST, 'description', FILTER_SANITIZE_STRING);
    $user_id = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
    $is_active = filter_input(INPUT_POST, 'is_active', FILTER_SANITIZE_STRING);

    // Handle file upload
    $blog_image = $blog['blog_image']; // Keep existing image by default
    if (isset($_FILES['blog_image']) && $_FILES['blog_image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/blogs/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $file_extension = strtolower(pathinfo($_FILES['blog_image']['name'], PATHINFO_EXTENSION));
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];

        if (in_array($file_extension, $allowed_extensions)) {
            // Delete old image if exists
            if (!empty($blog['blog_image']) && file_exists($upload_dir . $blog['blog_image'])) {
                unlink($upload_dir . $blog['blog_image']);
            }

            $blog_image = uniqid() . '.' . $file_extension;
            move_uploaded_file($_FILES['blog_image']['tmp_name'], $upload_dir . $blog_image);
        }
    }

    if (empty($title)) {
        $_SESSION['error'] = "Blog title is required";
    } else {
        try {
            $query = "UPDATE blog SET 
                     title = :title,
                     description = :description,
                     user_id = :user_id,
                     is_active = :is_active,
                     blog_image = :blog_image,
                     updated_at = NOW()
                     WHERE blog_id = :blog_id";
        
    
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(":title", $title);
            $stmt->bindParam(":description", $description);
            $stmt->bindParam(":user_id", $user_id);
            $stmt->bindParam(":is_active", $is_active);
            $stmt->bindParam(":blog_image", $blog_image);
            $stmt->bindParam(":blog_id", $blog_id);
            
            // if ($stmt->execute()) {
            //     $_SESSION['success'] = "Blog updated successfully!";
            //     header("Location: blogs.php");
            //     exit();
            // } else {
            //     $_SESSION['error'] = "Failed to update blog";
    //         }
    //     } catch(PDOException $e) {
    //         $_SESSION['error'] = "Error: " . $e->getMessage();
    //     }
    // }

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
    <title>Edit Blog - Admin Dashboard</title>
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
            <h2>Edit Blog</h2>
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
                        <label for="title" class="form-label">Blog Title</label>
                        <input type="text" class="form-control" id="title" name="title" 
                               value="<?php echo htmlspecialchars($blog['title']); ?>" required>
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="4"><?php echo htmlspecialchars($blog['description']); ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label for="user_id" class="form-label">Blog Owner</label>
                        <select class="form-select" id="user_id" name="user_id" required>
                            <option value="">Select Owner</option>
                            <?php foreach ($users as $user): ?>
                                <option value="<?php echo $user['user_id']; ?>" 
                                        <?php echo $user['user_id'] == $blog['user_id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="blog_image" class="form-label">Blog Image</label>
                        <?php if (!empty($blog['blog_image'])): ?>
                            <div class="mb-2">
                                <img src="uploads/blogs/<?php echo htmlspecialchars($blog['blog_image']); ?>" 
                                     class="preview-image" alt="Current blog image">
                            </div>
                        <?php endif; ?>
                        <input type="file" class="form-control" id="blog_image" name="blog_image" accept="image/*">
                        <img id="image_preview" class="mt-2 preview-image" src="#" alt="Preview" style="display: none;">
                    </div>

                    <div class="mb-3">
                        <label for="is_active" class="form-label">Status</label>
                        <select class="form-select" id="is_active" name="is_active" required>
                            <option value="Active" <?php echo $blog['is_active'] === 'Active' ? 'selected' : ''; ?>>Active</option>
                            <option value="InActive" <?php echo $blog['is_active'] === 'InActive' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>

                    <div class="text-end">
                        <button type="submit" class="btn btn-primary">
                            <i class='bx bx-save'></i> Update Blog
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