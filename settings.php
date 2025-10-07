<?php
session_start();
require_once("config/database.php");

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 1) {
    header("Location: index.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Handle settings actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                if (empty($_POST['setting_key']) || empty($_POST['setting_value'])) {
                    $_SESSION['error'] = "Setting key and value are required";
                } else {
                    // Validate CSS-specific inputs
                    $setting_key = $_POST['setting_key'];
                    $setting_value = $_POST['setting_value'];
                    if ($setting_key === 'font_size' && !is_numeric($setting_value)) {
                        $_SESSION['error'] = "Font size must be a number";
                    } elseif ($setting_key === 'text_color' && !preg_match('/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$|^[a-zA-Z]+$/', $setting_value)) {
                        $_SESSION['error'] = "Invalid color format";
                    } else {
                        try {
                            $query = "INSERT INTO setting (setting_key, setting_value, setting_status, created_at) 
                                     VALUES (:key, :value, 'Active', NOW())";
                            $stmt = $db->prepare($query);
                            $stmt->bindParam(":key", $setting_key);
                            $stmt->bindParam(":value", $setting_value);
                            $stmt->execute();
                            $_SESSION['success'] = "Setting added successfully!";
                        } catch(PDOException $e) {
                            $_SESSION['error'] = "Error: " . $e->getMessage();
                        }
                    }
                }
                break;

            case 'edit':
                if (empty($_POST['setting_key']) || empty($_POST['setting_value']) || empty($_POST['setting_id'])) {
                    $_SESSION['error'] = "Setting key, value, and ID are required";
                } else {
                    // Validate CSS-specific inputs
                    $setting_key = $_POST['setting_key'];
                    $setting_value = $_POST['setting_value'];
                    if ($setting_key === 'font_size' && !is_numeric($setting_value)) {
                        $_SESSION['error'] = "Font size must be a number";
                    } elseif ($setting_key === 'text_color' && !preg_match('/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$|^[a-zA-Z]+$/', $setting_value)) {
                        $_SESSION['error'] = "Invalid color format";
                    } else {
                        try {
                            $query = "UPDATE setting SET 
                                     setting_key = :key,
                                     setting_value = :value,
                                     updated_at = NOW()
                                     WHERE setting_id = :id";
                            $stmt = $db->prepare($query);
                            $stmt->bindParam(":key", $setting_key);
                            $stmt->bindParam(":value", $setting_value);
                            $stmt->bindParam(":id", $_POST['setting_id']);
                            $stmt->execute();
                            $_SESSION['success'] = "Setting updated successfully!";
                        } catch(PDOException $e) {
                            $_SESSION['error'] = "Error: " . $e->getMessage();
                        }
                    }
                }
                break;

            case 'activate':
            case 'deactivate':
                try {
                    $status = $_POST['action'] === 'activate' ? 'Active' : 'InActive';
                    $query = "UPDATE setting SET setting_status = :status WHERE setting_id = :id";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(":status", $status);
                    $stmt->bindParam(":id", $_POST['setting_id']);
                    $stmt->execute();
                    $_SESSION['success'] = "Setting status updated successfully!";
                } catch(PDOException $e) {
                    $_SESSION['error'] = "Error: " . $e->getMessage();
                }
                break;

            case 'delete':
                try {
                    $query = "DELETE FROM setting WHERE setting_id = :id";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(":id", $_POST['setting_id']);
                    $stmt->execute();
                    $_SESSION['success'] = "Setting deleted successfully!";
                } catch(PDOException $e) {
                    $_SESSION['error'] = "Error: " . $e->getMessage();
                }
                break;
        }
    }
    // Redirect to avoid form resubmission
    header("Location: settings.php");
    exit();
}

// Fetch CSS settings (now global)
$css_settings = [];
try {
    $query = "SELECT setting_key, setting_value FROM setting WHERE setting_status = 'Active'";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $css_settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
} catch(PDOException $e) {
    $_SESSION['error'] = "Error fetching CSS settings: " . $e->getMessage();
}

// Search functionality
$search = isset($_GET['search']) ? $_GET['search'] : '';
$status = isset($_GET['status']) ? $_GET['status'] : '';

$where_conditions = [];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(setting_key LIKE :search OR setting_value LIKE :search)";
    $params[':search'] = "%$search%";
}

if (!empty($status)) {
    $where_conditions[] = "setting_status = :status";
    $params[':status'] = $status;
}

$where_clause = !empty($where_conditions) ? " WHERE " . implode(" AND ", $where_conditions) : "";

// Fetch settings with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

$count_query = "SELECT COUNT(*) as total FROM setting" . $where_clause;
$settings_query = "SELECT * FROM setting" . 
                 $where_clause . 
                 " ORDER BY created_at DESC LIMIT :offset, :per_page";

try {
    // Get total count
    $stmt = $db->prepare($count_query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $total_settings = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    $total_pages = ceil($total_settings / $per_page);

    // Get settings
    $stmt = $db->prepare($settings_query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->bindValue(':per_page', $per_page, PDO::PARAM_INT);
    $stmt->execute();
    $settings = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $_SESSION['error'] = "Error fetching settings: " . $e->getMessage();
    $settings = [];
    $total_pages = 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings Management - Admin Dashboard</title>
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
            font-size: <?php echo isset($css_settings['font_size']) ? htmlspecialchars($css_settings['font_size']) . 'px' : '16px'; ?>;
            color: <?php echo isset($css_settings['text_color']) ? htmlspecialchars($css_settings['text_color']) : '#000000'; ?>;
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
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="d-flex flex-column align-items-center mb-4">
            <img src="https://via.placeholder.com/80" class="rounded-circle mb-2" alt="Admin">
            <h5 class="text-white"><?php echo htmlspecialchars($_SESSION['user_name']); ?></h5>
        </div>
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link" href="dashboard.php"><i class='bx bxs-dashboard'></i> Dashboard</a>
            </li>
            <li class="nav-item">
                <a class="nav-link active" href="settings.php"><i class='bx bxs-cog'></i> Settings</a>
            </li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Settings Management</h2>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addSettingModal">
                <i class='bx bx-plus'></i> Add New Setting
            </button>
        </div>

        <!-- Search Form -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-6">
                        <input type="text" class="form-control" name="search" 
                               placeholder="Search by key or value..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="col-md-3">
                        <select class="form-select" name="status">
                            <option value="">All Status</option>
                            <option value="Active" <?php echo $status === 'Active' ? 'selected' : ''; ?>>Active</option>
                            <option value="InActive" <?php echo $status === 'InActive' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-primary w-100">Search</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Messages -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success">
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger">
                <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <!-- Settings Table -->
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Key</th>
                                <th>Value</th>
                                <th>Status</th>
                                <th>Created</th>
                                <th>Updated</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($settings as $setting): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($setting['setting_key']); ?></td>
                                <td><?php echo htmlspecialchars($setting['setting_value']); ?></td>
                                <td>
                                    <span class="badge bg-<?php echo $setting['setting_status'] === 'Active' ? 'success' : 'danger'; ?>">
                                        <?php echo $setting['setting_status']; ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($setting['created_at'])); ?></td>
                                <td><?php echo $setting['updated_at'] ? date('M d, Y', strtotime($setting['updated_at'])) : '-'; ?></td>
                                <td>
                                    <div class="btn-group">
                                        <button type="button" class="btn btn-sm btn-primary" 
                                                onclick="editSetting(<?php echo htmlspecialchars(json_encode($setting)); ?>)">
                                            <i class='bx bx-edit'></i>
                                        </button>
                                        <?php if ($setting['setting_status'] === 'Active'): ?>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="setting_id" value="<?php echo $setting['setting_id']; ?>">
                                            <input type="hidden" name="action" value="deactivate">
                                            <button type="submit" class="btn btn-sm btn-warning" title="Deactivate">
                                                <i class='bx bx-power-off'></i>
                                            </button>
                                        </form>
                                        <?php else: ?>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="setting_id" value="<?php echo $setting['setting_id']; ?>">
                                            <input type="hidden" name="action" value="activate">
                                            <button type="submit" class="btn btn-sm btn-success" title="Activate">
                                                <i class='bx bx-power-off'></i>
                                            </button>
                                        </form>
                                        <?php endif; ?>
                                        <form method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this setting?');">
                                            <input type="hidden" name="setting_id" value="<?php echo $setting['setting_id']; ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <button type="submit" class="btn btn-sm btn-danger" title="Delete">
                                                <i class='bx bx-trash'></i>
                                            </button>
                                        </form>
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
                            <a class="page-link" href="?page=<?php echo $i; ?><?php 
                                echo !empty($search) ? '&search=' . urlencode($search) : '';
                                echo !empty($status) ? '&status=' . urlencode($status) : '';
                            ?>">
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

    <!-- Add Setting Modal -->
    <div class="modal fade" id="addSettingModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Setting</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add">
                        <div class="mb-3">
                            <label class="form-label">Setting Key</label>
                            <select class="form-select" name="setting_key" id="add_setting_key" required>
                                <option value="">Select Setting Key</option>
                                <option value="font_size">Font Size (px)</option>
                                <option value="text_color">Text Color</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Setting Value</label>
                            <input type="text" class="form-control" name="setting_value" id="add_setting_value" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Add Setting</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Setting Modal -->
    <div class="modal fade" id="editSettingModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Setting</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="setting_id" id="edit_setting_id">
                        <div class="mb-3">
                            <label class="form-label">Setting Key</label>
                            <select class="form-select" name="setting_key" id="edit_setting_key" required>
                                <option value="font_size">Font Size (px)</option>
                                <option value="text_color">Text Color</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Setting Value</label>
                            <input type="text" class="form-control" name="setting_value" id="edit_setting_value" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Update Setting</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function editSetting(setting) {
            document.getElementById('edit_setting_id').value = setting.setting_id;
            document.getElementById('edit_setting_key').value = setting.setting_key;
            document.getElementById('edit_setting_value').value = setting.setting_value;
            
            const valueInput = document.getElementById('edit_setting_value');
            if (setting.setting_key === 'font_size') {
                valueInput.type = 'number';
                valueInput.min = '10';
                valueInput.max = '100';
            } else if (setting.setting_key === 'text_color') {
                valueInput.type = 'color';
            } else {
                valueInput.type = 'text';
            }
            
            new bootstrap.Modal(document.getElementById('editSettingModal')).show();
        }

        document.querySelector('#addSettingModal select[name="setting_key"]').addEventListener('change', function() {
            const valueInput = document.getElementById('add_setting_value');
            if (this.value === 'font_size') {
                valueInput.type = 'number';
                valueInput.min = '10';
                valueInput.max = '100';
                valueInput.placeholder = 'Enter font size in pixels';
            } else if (this.value === 'text_color') {
                valueInput.type = 'color';
                valueInput.placeholder = '';
            } else {
                valueInput.type = 'text';
                valueInput.placeholder = 'Enter setting value';
            }
        });
    </script>
</body>
</html>