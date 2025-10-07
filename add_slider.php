<?php
session_start();
require_once("config/database.php");

$database = new Database();
$db = $database->getConnection();

$errors = [];
$success = '';
// Determine appropriate back link based on role
$homeUrl = 'index.php';
if (isset($_SESSION['user']) && isset($_SESSION['user']['role_id']) && (int)$_SESSION['user']['role_id'] === 1) {
    $homeUrl = 'dashboard.php';
}

// Ensure uploads directory exists
$uploadDir = 'uploads/slider/';
if (!is_dir($uploadDir)) {
    @mkdir($uploadDir, 0777, true);
}

// Create table if it doesn't exist
try {
    $db->exec("CREATE TABLE IF NOT EXISTS slider (
        slider_id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        description TEXT NULL,
        image_path VARCHAR(255) NOT NULL,
        is_active ENUM('Active','InActive') NOT NULL DEFAULT 'Active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
} catch (PDOException $e) {
    // ignore if no permissions; admin can create manually
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = isset($_POST['title']) ? trim($_POST['title']) : '';
    $description = isset($_POST['description']) ? trim($_POST['description']) : '';
    $status = isset($_POST['is_active']) && $_POST['is_active'] === 'InActive' ? 'InActive' : 'Active';

    if ($title === '') { $errors[] = 'Title is required'; }
    if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Image is required';
    }

    if (empty($errors)) {
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','gif','webp'];
        if (!in_array($ext, $allowed)) {
            $errors[] = 'Only JPG, PNG, GIF, WEBP allowed';
        } else {
            $filename = uniqid('slide_', true) . '.' . $ext;
            if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $filename)) {
                try {
                    $stmt = $db->prepare("INSERT INTO slider (title, description, image_path, is_active) VALUES (:title, :description, :image, :status)");
                    $stmt->bindParam(':title', $title);
                    $stmt->bindParam(':description', $description);
                    $stmt->bindParam(':image', $filename);
                    $stmt->bindParam(':status', $status);
                    $stmt->execute();
                    $success = 'Slide added successfully.';
                } catch (PDOException $e) {
                    $errors[] = 'DB error: ' . $e->getMessage();
                }
            } else {
                $errors[] = 'Failed to upload image';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Slider - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Add Slider Item</h2>
        <a href="<?php echo $homeUrl; ?>" class="btn btn-secondary">Back</a>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($errors as $e): ?>
                    <li><?php echo htmlspecialchars($e); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if (!empty($success)): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body">
            <form method="post" enctype="multipart/form-data">
                <div class="mb-3">
                    <label class="form-label">Title</label>
                    <input type="text" name="title" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Description</label>
                    <textarea name="description" rows="3" class="form-control"></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label">Image</label>
                    <input type="file" name="image" accept="image/*" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Status</label>
                    <select name="is_active" class="form-select">
                        <option value="Active">Active</option>
                        <option value="InActive">Inactive</option>
                    </select>
                </div>
                <div class="text-end">
                    <button type="submit" class="btn btn-primary">Add Slide</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>


