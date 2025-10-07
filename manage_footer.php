<?php
session_start();
require_once("database_connection.php");

// Check if user is admin
if (!isset($_SESSION['user']) || $_SESSION['user']['role_id'] != 1) {
    header("Location: index.php");
    exit();
}

$success_message = '';
$error_message = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_footer_settings':
                foreach ($_POST['settings'] as $key => $value) {
                    $update_sql = "UPDATE footer_settings SET setting_value = ? WHERE setting_key = ?";
                    $stmt = mysqli_prepare($database_connection, $update_sql);
                    mysqli_stmt_bind_param($stmt, "ss", $value, $key);
                    mysqli_stmt_execute($stmt);
                }
                $success_message = "Footer settings updated successfully!";
                break;
                
            case 'add_social_link':
                $platform = trim($_POST['platform']);
                $url = trim($_POST['url']);
                $icon_class = trim($_POST['icon_class']);
                $display_order = (int)$_POST['display_order'];
                
                $insert_sql = "INSERT INTO social_links (platform, url, icon_class, display_order) VALUES (?, ?, ?, ?)";
                $stmt = mysqli_prepare($database_connection, $insert_sql);
                mysqli_stmt_bind_param($stmt, "sssi", $platform, $url, $icon_class, $display_order);
                if (mysqli_stmt_execute($stmt)) {
                    $success_message = "Social link added successfully!";
                } else {
                    $error_message = "Error adding social link: " . mysqli_error($database_connection);
                }
                break;
                
            case 'update_social_link':
                $link_id = (int)$_POST['link_id'];
                $platform = trim($_POST['platform']);
                $url = trim($_POST['url']);
                $icon_class = trim($_POST['icon_class']);
                $display_order = (int)$_POST['display_order'];
                $is_active = $_POST['is_active'];
                
                $update_sql = "UPDATE social_links SET platform = ?, url = ?, icon_class = ?, display_order = ?, is_active = ? WHERE link_id = ?";
                $stmt = mysqli_prepare($database_connection, $update_sql);
                mysqli_stmt_bind_param($stmt, "sssisi", $platform, $url, $icon_class, $display_order, $is_active, $link_id);
                if (mysqli_stmt_execute($stmt)) {
                    $success_message = "Social link updated successfully!";
                } else {
                    $error_message = "Error updating social link: " . mysqli_error($database_connection);
                }
                break;
                
            case 'delete_social_link':
                $link_id = (int)$_POST['link_id'];
                $delete_sql = "DELETE FROM social_links WHERE link_id = ?";
                $stmt = mysqli_prepare($database_connection, $delete_sql);
                mysqli_stmt_bind_param($stmt, "i", $link_id);
                if (mysqli_stmt_execute($stmt)) {
                    $success_message = "Social link deleted successfully!";
                } else {
                    $error_message = "Error deleting social link: " . mysqli_error($database_connection);
                }
                break;
                
        }
    }
}

// Fetch footer settings
$footer_settings = [];
$settings_query = "SELECT setting_key, setting_value FROM footer_settings WHERE is_active = 'Active'";
$settings_result = mysqli_query($database_connection, $settings_query);
while ($row = mysqli_fetch_assoc($settings_result)) {
    $footer_settings[$row['setting_key']] = $row['setting_value'];
}

// Fetch social links
$social_links = [];
$social_query = "SELECT * FROM social_links ORDER BY display_order ASC";
$social_result = mysqli_query($database_connection, $social_query);
while ($row = mysqli_fetch_assoc($social_result)) {
    $social_links[] = $row;
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Footer - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/boxicons@2.0.7/css/boxicons.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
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
        .form-section {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
        }
        .social-link-item {
            background: white;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 10px;
            border: 1px solid #dee2e6;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="d-flex flex-column align-items-center mb-4">
            <img src="https://via.placeholder.com/80" class="rounded-circle mb-2" alt="Admin">
            <h5 class="text-white"><?php echo htmlspecialchars($_SESSION['user']['first_name'] ?? 'Admin'); ?></h5>
        </div>
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link" href="dashboard.php"><i class='bx bxs-dashboard'></i> Dashboard</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="manage_footer.php"><i class='bx bxs-cog'></i> Manage Footer</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="index.php"><i class='bx bxs-home'></i> View Site</a>
            </li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="container-fluid">
            <h1 class="mb-4">Manage Footer Content</h1>
            
            <?php if ($success_message): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($success_message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if ($error_message): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($error_message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Footer Settings -->
            <div class="form-section">
                <h3>Footer Settings</h3>
                <form method="POST">
                    <input type="hidden" name="action" value="update_footer_settings">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="company_name" class="form-label">Company Name</label>
                                <input type="text" class="form-control" id="company_name" name="settings[company_name]" 
                                       value="<?php echo htmlspecialchars($footer_settings['company_name'] ?? ''); ?>">
                            </div>
                            <div class="mb-3">
                                <label for="company_email" class="form-label">Company Email</label>
                                <input type="email" class="form-control" id="company_email" name="settings[company_email]" 
                                       value="<?php echo htmlspecialchars($footer_settings['company_email'] ?? ''); ?>">
                            </div>
                            <div class="mb-3">
                                <label for="company_phone" class="form-label">Company Phone</label>
                                <input type="text" class="form-control" id="company_phone" name="settings[company_phone]" 
                                       value="<?php echo htmlspecialchars($footer_settings['company_phone'] ?? ''); ?>">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="company_description" class="form-label">Company Description</label>
                                <textarea class="form-control" id="company_description" name="settings[company_description]" rows="3"><?php echo htmlspecialchars($footer_settings['company_description'] ?? ''); ?></textarea>
                            </div>
                            <div class="mb-3">
                                <label for="company_address" class="form-label">Company Address</label>
                                <textarea class="form-control" id="company_address" name="settings[company_address]" rows="2"><?php echo htmlspecialchars($footer_settings['company_address'] ?? ''); ?></textarea>
                            </div>
                            <div class="mb-3">
                                <label for="copyright_text" class="form-label">Copyright Text</label>
                                <input type="text" class="form-control" id="copyright_text" name="settings[copyright_text]" 
                                       value="<?php echo htmlspecialchars($footer_settings['copyright_text'] ?? ''); ?>">
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary">Update Footer Settings</button>
                </form>
            </div>

            <!-- Social Links -->
            <div class="form-section">
                <h3>Social Media Links</h3>
                
                <!-- Live Preview -->
                <div class="mb-4 p-3 bg-light rounded">
                    <h6>Live Preview:</h6>
                    <div class="d-flex align-items-center">
                        <span class="me-3">Footer Social Icons:</span>
                        <div id="live-preview">
                            <?php foreach ($social_links as $link): ?>
                                <a href="<?php echo htmlspecialchars($link['url']); ?>" class="text-primary me-3" target="_blank">
                                    <i class="<?php echo htmlspecialchars($link['icon_class']); ?>"></i>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <small class="text-muted">This is how your social icons will appear in the footer</small>
                </div>
                
                
                <!-- Add New Social Link -->
                <div class="mb-4">
                    <h5>Add New Social Link</h5>
                    <form method="POST" class="row g-3">
                        <input type="hidden" name="action" value="add_social_link">
                        <div class="col-md-3">
                            <input type="text" class="form-control" name="platform" placeholder="Platform (e.g., Facebook)" required>
                        </div>
                        <div class="col-md-3">
                            <input type="url" class="form-control" name="url" placeholder="URL" required>
                        </div>
                        <div class="col-md-3">
                            <select class="form-control" name="icon_class" required onchange="updateIconPreview(this.value, 'preview-add')">
                                <option value="">Select Icon</option>
                                <option value="fab fa-facebook">Facebook</option>
                                <option value="fab fa-instagram">Instagram</option>
                                <option value="fab fa-twitter">Twitter</option>
                                <option value="fab fa-youtube">YouTube</option>
                                <option value="fab fa-linkedin">LinkedIn</option>
                                <option value="fab fa-pinterest">Pinterest</option>
                                <option value="fab fa-tiktok">TikTok</option>
                                <option value="fab fa-snapchat">Snapchat</option>
                                <option value="fab fa-whatsapp">WhatsApp</option>
                                <option value="fab fa-telegram">Telegram</option>
                                <option value="fab fa-discord">Discord</option>
                                <option value="fab fa-github">GitHub</option>
                                <option value="fab fa-dribbble">Dribbble</option>
                                <option value="fab fa-behance">Behance</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <input type="number" class="form-control" name="display_order" placeholder="Order" value="1">
                        </div>
                        <div class="col-md-1">
                            <button type="submit" class="btn btn-success">Add</button>
                        </div>
                    </form>
                    <div class="mt-2">
                        <small class="text-muted">Icon Preview: <i id="preview-add" class="fab fa-question-circle"></i></small>
                    </div>
                </div>

                <!-- Existing Social Links -->
                <div class="row">
                    <?php foreach ($social_links as $link): ?>
                        <div class="col-12 mb-3">
                            <div class="social-link-item">
                                <form method="POST" class="row g-2 align-items-center">
                                    <input type="hidden" name="action" value="update_social_link">
                                    <input type="hidden" name="link_id" value="<?php echo $link['link_id']; ?>">
                                    
                                    <div class="col-md-2">
                                        <input type="text" class="form-control form-control-sm" name="platform" 
                                               value="<?php echo htmlspecialchars($link['platform']); ?>" required>
                                    </div>
                                    <div class="col-md-3">
                                        <input type="url" class="form-control form-control-sm" name="url" 
                                               value="<?php echo htmlspecialchars($link['url']); ?>" required>
                                    </div>
                                    <div class="col-md-2">
                                        <select class="form-control form-control-sm" name="icon_class" required onchange="updateIconPreview(this.value, 'preview-<?php echo $link['link_id']; ?>')">
                                            <option value="fab fa-facebook" <?php echo $link['icon_class'] == 'fab fa-facebook' ? 'selected' : ''; ?>>Facebook</option>
                                            <option value="fab fa-instagram" <?php echo $link['icon_class'] == 'fab fa-instagram' ? 'selected' : ''; ?>>Instagram</option>
                                            <option value="fab fa-twitter" <?php echo $link['icon_class'] == 'fab fa-twitter' ? 'selected' : ''; ?>>Twitter</option>
                                            <option value="fab fa-youtube" <?php echo $link['icon_class'] == 'fab fa-youtube' ? 'selected' : ''; ?>>YouTube</option>
                                            <option value="fab fa-linkedin" <?php echo $link['icon_class'] == 'fab fa-linkedin' ? 'selected' : ''; ?>>LinkedIn</option>
                                            <option value="fab fa-pinterest" <?php echo $link['icon_class'] == 'fab fa-pinterest' ? 'selected' : ''; ?>>Pinterest</option>
                                            <option value="fab fa-tiktok" <?php echo $link['icon_class'] == 'fab fa-tiktok' ? 'selected' : ''; ?>>TikTok</option>
                                            <option value="fab fa-snapchat" <?php echo $link['icon_class'] == 'fab fa-snapchat' ? 'selected' : ''; ?>>Snapchat</option>
                                            <option value="fab fa-whatsapp" <?php echo $link['icon_class'] == 'fab fa-whatsapp' ? 'selected' : ''; ?>>WhatsApp</option>
                                            <option value="fab fa-telegram" <?php echo $link['icon_class'] == 'fab fa-telegram' ? 'selected' : ''; ?>>Telegram</option>
                                            <option value="fab fa-discord" <?php echo $link['icon_class'] == 'fab fa-discord' ? 'selected' : ''; ?>>Discord</option>
                                            <option value="fab fa-github" <?php echo $link['icon_class'] == 'fab fa-github' ? 'selected' : ''; ?>>GitHub</option>
                                            <option value="fab fa-dribbble" <?php echo $link['icon_class'] == 'fab fa-dribbble' ? 'selected' : ''; ?>>Dribbble</option>
                                            <option value="fab fa-behance" <?php echo $link['icon_class'] == 'fab fa-behance' ? 'selected' : ''; ?>>Behance</option>
                                        </select>
                                    </div>
                                    <div class="col-md-1">
                                        <input type="number" class="form-control form-control-sm" name="display_order" 
                                               value="<?php echo $link['display_order']; ?>" min="1" max="99">
                                    </div>
                                    <div class="col-md-2">
                                        <select class="form-control form-control-sm" name="is_active">
                                            <option value="Active" <?php echo $link['is_active'] == 'Active' ? 'selected' : ''; ?>>Active</option>
                                            <option value="InActive" <?php echo $link['is_active'] == 'InActive' ? 'selected' : ''; ?>>Inactive</option>
                                        </select>
                                    </div>
                                    <div class="col-md-1">
                                        <i id="preview-<?php echo $link['link_id']; ?>" class="<?php echo htmlspecialchars($link['icon_class']); ?> text-primary"></i>
                                    </div>
                                    <div class="col-md-1">
                                        <button type="submit" class="btn btn-primary btn-sm">Update</button>
                                    </div>
                                </form>
                                <div class="row mt-2">
                                    <div class="col-md-2">
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="action" value="delete_social_link">
                                            <input type="hidden" name="link_id" value="<?php echo $link['link_id']; ?>">
                                            <button type="submit" class="btn btn-danger btn-sm" 
                                                    onclick="return confirm('Are you sure you want to delete this social link?')">Delete</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function updateIconPreview(iconClass, previewId) {
            const previewElement = document.getElementById(previewId);
            if (previewElement) {
                previewElement.className = iconClass;
            }
        }
        
        // Initialize previews on page load
        document.addEventListener('DOMContentLoaded', function() {
            // Set initial preview for add form
            const addSelect = document.querySelector('select[name="icon_class"]');
            if (addSelect) {
                updateIconPreview(addSelect.value, 'preview-add');
            }
        });
    </script>
</body>
</html>
