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

// Handle category actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                if (empty($_POST['category_title'])) {
                    $_SESSION['error'] = "Category title is required";
                } else {
                    try {
                        $query = "INSERT INTO category (category_title, category_description, category_status, created_at) 
                                 VALUES (:title, :description, 'Active', NOW())";
                        $stmt = $db->prepare($query);
                        $stmt->bindParam(":title", $_POST['category_title']);
                        $stmt->bindParam(":description", $_POST['category_description']);
                        $stmt->execute();
                        $_SESSION['success'] = "Category added successfully!";
                    } catch(PDOException $e) {
                        $_SESSION['error'] = "Error: " . $e->getMessage();
                    }
                }
                break;

            case 'edit':
                if (empty($_POST['category_title']) || empty($_POST['category_id'])) {
                    $_SESSION['error'] = "Category title and ID are required";
                } else {
                    try {
                        $query = "UPDATE category SET 
                                 category_title = :title,
                                 category_description = :description,
                                 updated_at = NOW()
                                 WHERE category_id = :id";
                        $stmt = $db->prepare($query);
                        $stmt->bindParam(":title", $_POST['category_title']);
                        $stmt->bindParam(":description", $_POST['category_description']);
                        $stmt->bindParam(":id", $_POST['category_id']);
                        $stmt->execute();
                        $_SESSION['success'] = "Category updated successfully!";
                    } catch(PDOException $e) {
                        $_SESSION['error'] = "Error: " . $e->getMessage();
                    }
                }
                break;

            case 'activate':
            case 'deactivate':
                try {
                    $status = $_POST['action'] === 'activate' ? 'Active' : 'InActive';
                    $query = "UPDATE category SET category_status = :status WHERE category_id = :id";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(":status", $status);
                    $stmt->bindParam(":id", $_POST['category_id']);
                    $stmt->execute();
                    $_SESSION['success'] = "Category status updated successfully!";
                } catch(PDOException $e) {
                    $_SESSION['error'] = "Error: " . $e->getMessage();
                }
                break;
        }
    }
}

// Search functionality
$search = isset($_GET['search']) ? $_GET['search'] : '';
$search_condition = '';
$params = [];

if (!empty($search)) {
    $search_condition = " WHERE category_title LIKE :search OR category_description LIKE :search";
    $params[':search'] = "%$search%";
}

// Fetch categories with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

$count_query = "SELECT COUNT(*) as total FROM category" . $search_condition;
$categories_query = "SELECT c.*, 
                           (SELECT COUNT(*) FROM post_category pc WHERE pc.category_id = c.category_id) as post_count
                    FROM category c" . 
                    $search_condition . 
                    " ORDER BY c.created_at DESC LIMIT :offset, :per_page";

try {
    // Get total count
    $stmt = $db->prepare($count_query);
    if (!empty($params)) {
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, PDO::PARAM_STR);
        }
    }
    $stmt->execute();
    $total_categories = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    $total_pages = ceil($total_categories / $per_page);

    // Get categories
    $stmt = $db->prepare($categories_query);
    if (!empty($params)) {
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, PDO::PARAM_STR);
        }
    }
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->bindValue(':per_page', $per_page, PDO::PARAM_INT);
    $stmt->execute();
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $_SESSION['error'] = "Error: " . $e->getMessage();
    $categories = [];
    $total_pages = 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Category Management - Admin Dashboard</title>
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
            <h5 class="text-white"></h5>
        </div>
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link" href="dashboard.php">
                    <i class='bx bxs-dashboard'></i> Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link active" href="categories.php">
                    <i class='bx bxs-category'></i> Categories
                </a>
            </li>
            <!-- Other menu items same as dashboard.php -->
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Category Management</h2>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
                <i class='bx bx-plus'></i> Add New Category
            </button>
        </div>

        <!-- Search Form -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-8">
                        <input type="text" class="form-control" name="search" 
                               placeholder="Search by title or description..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="col-md-4">
                        <button type="submit" class="btn btn-primary">Search</button>
                        <?php if (!empty($search)): ?>
                            <a href="categories.php" class="btn btn-secondary">Clear</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <!-- Messages -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success">
                <?php 
                    echo $_SESSION['success'];
                    unset($_SESSION['success']);
                ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger">
                <?php 
                    echo $_SESSION['error'];
                    unset($_SESSION['error']);
                ?>
            </div>
        <?php endif; ?>

        <!-- Categories Table -->
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Description</th>
                                <th>Posts</th>
                                <th>Status</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($categories as $category): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($category['category_title']); ?></td>
                                <td><?php echo htmlspecialchars($category['category_description']); ?></td>
                                <td>
                                    <span class="badge bg-info">
                                        <?php echo $category['post_count']; ?> posts
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-<?php echo $category['category_status'] === 'Active' ? 'success' : 'danger'; ?>">
                                        <?php echo $category['category_status']; ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($category['created_at'])); ?></td>
                                <td>
                                    <div class="btn-group">
                                        <button type="button" class="btn btn-sm btn-primary" 
                                                onclick="editCategory(<?php echo htmlspecialchars(json_encode($category)); ?>)">
                                            <i class='bx bx-edit'></i>
                                        </button>
                                        
                                        <?php if ($category['category_status'] === 'Active'): ?>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="category_id" value="<?php echo $category['category_id']; ?>">
                                            <input type="hidden" name="action" value="deactivate">
                                            <button type="submit" class="btn btn-sm btn-warning" title="Deactivate">
                                                <i class='bx bx-power-off'></i>
                                            </button>
                                        </form>
                                        <?php else: ?>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="category_id" value="<?php echo $category['category_id']; ?>">
                                            <input type="hidden" name="action" value="activate">
                                            <button type="submit" class="btn btn-sm btn-success" title="Activate">
                                                <i class='bx bx-power-off'></i>
                                            </button>
                                        </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <nav aria-label="Page navigation" class="mt-4">
                    <ul class="pagination justify-content-center">
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <li class="page-item <?php echo $page === $i ? 'active' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $i; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>">
                                <?php echo $i; ?>
                            </a>
                        </li>
                        <?php endfor; ?>
                    </ul>
                </nav>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Add Category Modal -->
    <div class="modal fade" id="addCategoryModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Category</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add">
                        <div class="mb-3">
                            <label class="form-label">Category Title</label>
                            <input type="text" class="form-control" name="category_title" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="category_description" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Add Category</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Category Modal -->
    <div class="modal fade" id="editCategoryModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Category</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="category_id" id="edit_category_id">
                        <div class="mb-3">
                            <label class="form-label">Category Title</label>
                            <input type="text" class="form-control" name="category_title" id="edit_category_title" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="category_description" id="edit_category_description" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Update Category</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function editCategory(category) {
            document.getElementById('edit_category_id').value = category.category_id;
            document.getElementById('edit_category_title').value = category.category_title;
            document.getElementById('edit_category_description').value = category.category_description;
            
            new bootstrap.Modal(document.getElementById('editCategoryModal')).show();
        }
    </script>
</body>
</html> 