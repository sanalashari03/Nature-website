<?php
session_start();
require_once("config/database.php");
// require_once("includes/PostAttachment.php");

// // Check if user is logged in and is admin
// if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 1) {
//     header("Location: index.php");
//     exit();
// }

$database = new Database();
$db = $database->getConnection();
// $attachment = new PostAttachment($db);

// Fetch blogs for dropdown
try {
    $stmt = $db->query("SELECT blog_id, blog_title FROM blog WHERE blog_status = 'Active'");
    $blogs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $blogs = [];
}

// Fetch categories for multiselect
try {
    $stmt = $db->query("SELECT category_id, category_title FROM category WHERE category_status = 'Active'");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $categories = [];
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = [];
    
    // Validate input
    if (empty($_POST['blog_id'])) $errors[] = "Blog is required";
    if (empty($_POST['post_title'])) $errors[] = "Title is required";
    if (empty($_POST['post_summary'])) $errors[] = "Summary is required";
    if (empty($_POST['post_description'])) $errors[] = "Description is required";
    if (empty($_POST['category_ids'])) $errors[] = "At least one category is required";
    
    // If no errors, proceed with insertion
    if (empty($errors)) {
        try {
            // Start transaction
            $db->beginTransaction();
            
            // Handle featured image upload
            $featured_image = '';
            if (isset($_FILES['featured_image']) && $_FILES['featured_image']['error'] === UPLOAD_ERR_OK) {
                $upload_dir = 'uploads/posts/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $file_extension = strtolower(pathinfo($_FILES['featured_image']['name'], PATHINFO_EXTENSION));
                $allowed_extensions = ['jpg', 'jpeg', 'png'];
                
                if (in_array($file_extension, $allowed_extensions)) {
                    $new_filename = uniqid() . '.' . $file_extension;
                    if (move_uploaded_file($_FILES['featured_image']['tmp_name'], $upload_dir . $new_filename)) {
                        $featured_image = $new_filename;
                    }
                }
            }
            
            // Insert post
            $query = "INSERT INTO post (blog_id, post_title, post_summary, post_description, 
                                      featured_image, post_status, is_comment_allowed, created_at) 
                     VALUES (:blog_id, :post_title, :post_summary, :post_description,
                             :featured_image, :post_status, :is_comment_allowed, NOW())";
            
            $stmt = $db->prepare($query);
            
            $post_status = 'Active';
            $is_comment_allowed = isset($_POST['is_comment_allowed']) ? 1 : 0;
            
            $stmt->bindParam(":blog_id", $_POST['blog_id']);
            $stmt->bindParam(":post_title", $_POST['post_title']);
            $stmt->bindParam(":post_summary", $_POST['post_summary']);
            $stmt->bindParam(":post_description", $_POST['post_description']);
            $stmt->bindParam(":featured_image", $featured_image);
            $stmt->bindParam(":post_status", $post_status);
            $stmt->bindParam(":is_comment_allowed", $is_comment_allowed);
            
            $stmt->execute();
            $post_id = $db->lastInsertId();
            
            // Insert categories
            $category_query = "INSERT INTO post_category (post_id, category_id, created_at) 
                             VALUES (:post_id, :category_id, NOW())";
            $stmt = $db->prepare($category_query);
            
            foreach ($_POST['category_ids'] as $category_id) {
                $stmt->bindParam(":post_id", $post_id);
                $stmt->bindParam(":category_id", $category_id);
                $stmt->execute();
            }

            // Attachments feature removed
            
            // Commit transaction
            $db->commit();
            
            $_SESSION['success'] = "Post added successfully!";
            header("Location: posts.php");
            exit();
            
        } catch(PDOException $e) {
            // Rollback transaction on error
            $db->rollBack();
            $errors[] = "Error adding post: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Post - Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/boxicons@2.0.7/css/boxicons.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-bs4.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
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
        .select2-container {
            width: 100% !important;
        }
        .select2-selection {
            height: auto !important;
            min-height: 38px !important;
        }
        .select2-selection__choice {
            margin: 5px !important;
            padding: 2px 8px !important;
        }
    </style>
</head>
<body>
    <!-- Sidebar (same as dashboard.php) -->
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
                <a class="nav-link active" href="posts.php">
                    <i class='bx bxs-file'></i> Posts
                </a>
            </li>
            <!-- Other menu items same as dashboard.php -->
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Add New Post</h2>
            <a href="posts.php" class="btn btn-secondary">
                <i class='bx bx-arrow-back'></i> Back to Posts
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
                        <div class="col-md-8">
                            <div class="mb-3">
                                <label class="form-label">Post Title</label>
                                <input type="text" class="form-control" name="post_title" required
                                       value="<?php echo isset($_POST['post_title']) ? htmlspecialchars($_POST['post_title']) : ''; ?>">
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Summary</label>
                                <textarea class="form-control" name="post_summary" rows="3" required><?php echo isset($_POST['post_summary']) ? htmlspecialchars($_POST['post_summary']) : ''; ?></textarea>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Description</label>
                                <textarea class="form-control" id="post_description" name="post_description" rows="10" required><?php echo isset($_POST['post_description']) ? htmlspecialchars($_POST['post_description']) : ''; ?></textarea>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Select Blog</label>
                                <select class="form-select" name="blog_id" required>
                                    <option value="">Select Blog</option>
                                    <?php foreach ($blogs as $blog): ?>
                                        <option value="<?php echo $blog['blog_id']; ?>"
                                                <?php echo isset($_POST['blog_id']) && $_POST['blog_id'] == $blog['blog_id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($blog['blog_title']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Categories</label>
                                <select class="form-select select2-multiple" name="category_ids[]" multiple required>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?php echo $category['category_id']; ?>"
                                                <?php echo isset($_POST['category_ids']) && in_array($category['category_id'], $_POST['category_ids']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($category['category_title']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="text-muted">You can select multiple categories</small>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Featured Image</label>
                                <input type="file" class="form-control" name="featured_image" accept="image/*">
                            </div>

                            <!-- Attachments feature removed -->

                            <div class="mb-3">
                                <div class="form-check">
                                    <input type="checkbox" class="form-check-input" name="is_comment_allowed" id="is_comment_allowed"
                                           <?php echo isset($_POST['is_comment_allowed']) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="is_comment_allowed">Allow Comments</label>
                                </div>
                            </div>

                            <div class="text-end">
                                <button type="submit" class="btn btn-primary">
                                    <i class='bx bx-save'></i> Add Post
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-bs4.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        $(document).ready(function() {
            // Initialize rich text editor
            $('#post_description').summernote({
                height: 300,
                toolbar: [
                    ['style', ['style']],
                    ['font', ['bold', 'underline', 'clear']],
                    ['color', ['color']],
                    ['para', ['ul', 'ol', 'paragraph']],
                    ['table', ['table']],
                    ['insert', ['link', 'picture']],
                    ['view', ['fullscreen', 'codeview', 'help']]
                ]
            });

            // Initialize Select2 for multiple category selection
            $('.select2-multiple').select2({
                theme: 'bootstrap-5',
                placeholder: 'Select categories',
                allowClear: true,
                closeOnSelect: false
            });

            // Attachments preview removed
        });
    </script>
</body>
</html>
