<?php
session_start();
require_once("config/database.php");
require_once("includes/PostAttachment.php");

// Check if user is logged in and is admin
// if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 1) {
//     header("Location: index.php");
//     exit();
// }

$database = new Database();
$db = $database->getConnection();
$attachment = new PostAttachment($db);

// Get post ID from URL
$post_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$post_id) {
    $_SESSION['error'] = "Invalid post ID";
    header("Location: posts.php");
    exit();
}

// Fetch post details
try {
    $stmt = $db->prepare("SELECT * FROM post WHERE post_id = :post_id");
    $stmt->bindParam(":post_id", $post_id);
    $stmt->execute();
    $post = $stmt->fetch(PDO::FETCH_ASSOC);

    // if (!$post) {
    //     $_SESSION['error'] = "Post not found";
    //     header("Location: posts.php");
    //     exit();
    // }

    // Get post categories
    $cat_stmt = $db->prepare("SELECT category_id FROM post_category WHERE post_id = :post_id");
    $cat_stmt->bindParam(":post_id", $post_id);
    $cat_stmt->execute();
    $post_categories = $cat_stmt->fetchAll(PDO::FETCH_COLUMN);

    // Get post attachments
    $post_attachments = $attachment->getAttachments($post_id);
} catch(PDOException $e) {
    $_SESSION['error'] = "Error fetching post: " . $e->getMessage();
    header("Location: posts.php");
    exit();
}

// Handle attachment deletion
if (isset($_POST['delete_attachment'])) {
    $attachment_id = filter_input(INPUT_POST, 'attachment_id', FILTER_VALIDATE_INT);
    if ($attachment_id && $attachment->deleteAttachment($attachment_id)) {
        $_SESSION['success'] = "Attachment deleted successfully";
        header("Location: edit_post.php?id=" . $post_id);
        exit();
    } else {
        $_SESSION['error'] = "Failed to delete attachment";
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['delete_attachment'])) {
    $title = filter_input(INPUT_POST, 'title', FILTER_SANITIZE_STRING);
    $content = $_POST['content']; // Don't sanitize rich text content
    $blog_id = filter_input(INPUT_POST, 'blog_id', FILTER_VALIDATE_INT);
    $is_active = filter_input(INPUT_POST, 'is_active', FILTER_SANITIZE_STRING);
    $categories = isset($_POST['categories']) ? $_POST['categories'] : [];

    // Handle featured image upload
    $featured_image = $post['featured_image']; // Keep existing image by default
    if (isset($_FILES['featured_image']) && $_FILES['featured_image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/posts/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $file_extension = strtolower(pathinfo($_FILES['featured_image']['name'], PATHINFO_EXTENSION));
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];

        if (in_array($file_extension, $allowed_extensions)) {
            // Delete old image if exists
            if (!empty($post['featured_image']) && file_exists($upload_dir . $post['featured_image'])) {
                unlink($upload_dir . $post['featured_image']);
            }

            $featured_image = uniqid() . '.' . $file_extension;
            move_uploaded_file($_FILES['featured_image']['tmp_name'], $upload_dir . $featured_image);
        }
    }

    if (empty($title) || empty($content) || !$blog_id) {
        $_SESSION['error'] = "Title, content and blog are required";
    } else {
        try {
            $db->beginTransaction();

            // Update post
            $query = "UPDATE post SET 
                     title = :title,
                     content = :content,
                     blog_id = :blog_id,
                     featured_image = :featured_image,
                     is_active = :is_active,
                     updated_at = NOW()
                     WHERE post_id = :post_id";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(":title", $title);
            $stmt->bindParam(":content", $content);
            $stmt->bindParam(":blog_id", $blog_id);
            $stmt->bindParam(":featured_image", $featured_image);
            $stmt->bindParam(":is_active", $is_active);
            $stmt->bindParam(":post_id", $post_id);
            
            if ($stmt->execute()) {
                // Update categories
                $db->exec("DELETE FROM post_category WHERE post_id = $post_id");
                
                if (!empty($categories)) {
                    $cat_query = "INSERT INTO post_category (post_id, category_id) VALUES (:post_id, :category_id)";
                    $cat_stmt = $db->prepare($cat_query);
                    
                    foreach ($categories as $category_id) {
                        $cat_stmt->bindParam(":post_id", $post_id);
                        $cat_stmt->bindParam(":category_id", $category_id);
                        $cat_stmt->execute();
                    }
                }

                // Handle new attachments
                if (isset($_FILES['attachments'])) {
                    $files = $_FILES['attachments'];
                    $file_count = count($files['name']);

                    for ($i = 0; $i < $file_count; $i++) {
                        if ($files['error'][$i] === UPLOAD_ERR_OK) {
                            $file = [
                                // 'name' => $files['name'][$i],
                                'type' => $files['type'][$i],
                                'tmp_name' => $files['tmp_name'][$i],
                                'error' => $files['error'][$i],
                                'size' => $files['size'][$i]
                            ];
                            $attachment->uploadAttachment($file, $post_id);
                        }
                    }
                }

                $db->commit();
                $_SESSION['success'] = "Post updated successfully!";
                header("Location: posts.php");
                exit();
            } else {
                $db->rollBack();
                $_SESSION['error'] = "Failed to update post";
            }
        } catch(PDOException $e) {
            $db->rollBack();
            $_SESSION['error'] = "Error: " . $e->getMessage();
        }
    }
}

// Fetch active blogs for the dropdown
try {
    $stmt = $db->query("SELECT blog_id, title FROM blog WHERE is_active = 'Active' ORDER BY title");
    $blogs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $blogs = [];
    $_SESSION['error'] = "Error fetching blogs: " . $e->getMessage();
}

// Fetch categories for the multiselect
try {
    $stmt = $db->query("SELECT category_id, name FROM category WHERE is_active = 'Active' ORDER BY name");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $categories = [];
    $_SESSION['error'] = "Error fetching categories: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Post - Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/boxicons@2.0.7/css/boxicons.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-bs4.min.css" rel="stylesheet">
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
        .attachment-item {
            border: 1px solid #ddd;
            padding: 10px;
            margin-bottom: 10px;
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .attachment-preview {
            border: 1px solid #ddd;
            padding: 10px;
            margin-bottom: 10px;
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
                <a class="nav-link active" href="posts.php">
                    <i class='bx bxs-file'></i> Posts
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="blogs.php">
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
            <h2>Edit Post</h2>
            <a href="posts.php" class="btn btn-secondary">
                <i class='bx bx-arrow-back'></i> Back to Posts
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

        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success">
                <?php 
                    echo $_SESSION['success'];
                    unset($_SESSION['success']);
                ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label for="title" class="form-label">Post Title</label>
                        <input type="text" class="form-control" id="title" name="title" 
                               value="<?php echo htmlspecialchars($post['title']); ?>" required>
                    </div>

                    <div class="mb-3">
                        <label for="blog_id" class="form-label">Blog</label>
                        <select class="form-select" id="blog_id" name="blog_id" required>
                            <option value="">Select Blog</option>
                            <?php foreach ($blogs as $blog): ?>
                                <option value="<?php echo $blog['blog_id']; ?>" 
                                        <?php echo $blog['blog_id'] == $post['blog_id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($blog['title']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="categories" class="form-label">Categories</label>
                        <select class="form-select" id="categories" name="categories[]" multiple>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['category_id']; ?>"
                                        <?php echo in_array($category['category_id'], $post_categories) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="content" class="form-label">Content</label>
                        <textarea class="form-control" id="content" name="content" rows="10"><?php echo htmlspecialchars($post['content']); ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label for="featured_image" class="form-label">Featured Image</label>
                        <?php if (!empty($post['featured_image'])): ?>
                            <div class="mb-2">
                                <img src="uploads/posts/<?php echo htmlspecialchars($post['featured_image']); ?>" 
                                     class="preview-image" alt="Current featured image">
                            </div>
                        <?php endif; ?>
                        <input type="file" class="form-control" id="featured_image" name="featured_image" accept="image/*">
                        <img id="image_preview" class="mt-2 preview-image" src="#" alt="Preview" style="display: none;">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Current Attachments</label>
                        <div class="attachment-list">
                            <?php foreach ($post_attachments as $file): ?>
                                <div class="attachment-item">
                                    <div>
                                        <i class='bx <?php echo $attachment->getFileIcon($file['file_type']); ?>'></i>
                                        <?php echo htmlspecialchars($file['original_name']); ?>
                                        <small class="text-muted ms-2">
                                            (<?php echo $attachment->formatFileSize($file['file_size']); ?>)
                                        </small>
                                    </div>
                                    <form method="POST" class="d-inline" 
                                          onsubmit="return confirm('Are you sure you want to delete this attachment?');">
                                        <input type="hidden" name="attachment_id" value="<?php echo $file['attachment_id']; ?>">
                                        <button type="submit" name="delete_attachment" class="btn btn-sm btn-danger">
                                            <i class='bx bx-trash'></i>
                                        </button>
                                    </form>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="attachments" class="form-label">Add New Attachments</label>
                        <input type="file" class="form-control" id="attachments" name="attachments[]" multiple>
                        <div id="attachment_preview" class="mt-2"></div>
                    </div>

                    <div class="mb-3">
                        <label for="is_active" class="form-label">Status</label>
                        <select class="form-select" id="is_active" name="is_active" required>
                            <option value="Active" <?php echo $post['is_active'] === 'Active' ? 'selected' : ''; ?>>Active</option>
                            <option value="InActive" <?php echo $post['is_active'] === 'InActive' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>

                    <div class="text-end">
                        <button type="submit" class="btn btn-primary">
                            <i class='bx bx-save'></i> Update Post
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-bs4.min.js"></script>
    <script>
        $(document).ready(function() {
            // Initialize rich text editor
            $('#content').summernote({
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

            // Featured image preview
            $('#featured_image').change(function(e) {
                const preview = $('#image_preview');
                const file = e.target.files[0];
                
                if (file) {
                    preview.css('display', 'block');
                    preview.attr('src', URL.createObjectURL(file));
                } else {
                    preview.css('display', 'none');
                }
            });

            // Attachments preview
            $('#attachments').change(function(e) {
                const preview = $('#attachment_preview');
                preview.html('');
                
                Array.from(e.target.files).forEach(file => {
                    const div = $('<div>').addClass('attachment-preview');
                    const icon = $('<i>').addClass('bx').addClass(getFileIcon(file.type));
                    const name = $('<span>').text(file.name);
                    const size = $('<small>').addClass('text-muted ms-2').text(formatFileSize(file.size));
                    
                    div.append(icon).append(' ').append(name).append(size);
                    preview.append(div);
                });
            });

            function getFileIcon(type) {
                const icons = {
                    'image': 'bx-image',
                    'video': 'bx-video',
                    'audio': 'bx-music',
                    'application/pdf': 'bx-file-pdf',
                    'application/msword': 'bx-file-doc',
                    'application/vnd.ms-excel': 'bx-file-excel',
                    'application/zip': 'bx-archive',
                    'text': 'bx-file-txt'
                };

                for (let key in icons) {
                    if (type.includes(key)) return icons[key];
                }
                return 'bx-file';
            }

            function formatFileSize(bytes) {
                const units = ['B', 'KB', 'MB', 'GB'];
                let size = bytes;
                let unitIndex = 0;
                
                while (size >= 1024 && unitIndex < units.length - 1) {
                    size /= 1024;
                    unitIndex++;
                }
                
                return Math.round(size * 100) / 100 + ' ' + units[unitIndex];
            }
        });
    </script>
</body>
</html> 
</html> 