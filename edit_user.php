<?php
require_once("config/database.php");

$database = new Database();
$db = $database->getConnection();

// Fetch roles for dropdown
try {
    $stmt = $db->query("SELECT role_id, role_type FROM role WHERE is_active = 'Active'");
    $roles = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $roles = [];
}

// Fetch user data
try {
    if (!isset($_GET['id'])) {
        die("User ID is required.");
    }

    $stmt = $db->prepare("SELECT * FROM user WHERE user_id = :user_id");
    $stmt->bindParam(":user_id", $_GET['id']);
    $stmt->execute();

    if ($stmt->rowCount() === 0) {
        die("User not found.");
    }

    $user = $stmt->fetch(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Error fetching user: " . $e->getMessage());
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = [];

    if (empty($_POST['first_name'])) $errors[] = "First name is required";
    if (empty($_POST['last_name'])) $errors[] = "Last name is required";
    if (empty($_POST['email'])) $errors[] = "Email is required";
    if (empty($_POST['role_id'])) $errors[] = "Role is required";

    if (!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }

    // Check if email exists excluding current user
    try {
        $stmt = $db->prepare("SELECT user_id FROM user WHERE email = :email AND user_id != :user_id");
        $stmt->bindParam(":email", $_POST['email']);
        $stmt->bindParam(":user_id", $_GET['id']);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            $errors[] = "Email already exists";
        }
    } catch(PDOException $e) {
        $errors[] = "Error checking email: " . $e->getMessage();
    }

    if (empty($errors)) {
        try {
            $user_image = $user['user_image'];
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
                        if (!empty($user['user_image']) && file_exists($upload_dir . $user['user_image'])) {
                            unlink($upload_dir . $user['user_image']);
                        }
                        $user_image = $new_filename;
                    }
                }
            }

            $query = "UPDATE user SET 
                        role_id = :role_id,
                        first_name = :first_name,
                        last_name = :last_name,
                        email = :email,
                        gender = :gender,
                        date_of_birth = :date_of_birth,
                        user_image = :user_image,
                        address = :address";

            if (!empty($_POST['password'])) {
                $query .= ", password = :password";
            }

            $query .= " WHERE user_id = :user_id";

            $stmt = $db->prepare($query);

            $stmt->bindParam(":role_id", $_POST['role_id']);
            $stmt->bindParam(":first_name", $_POST['first_name']);
            $stmt->bindParam(":last_name", $_POST['last_name']);
            $stmt->bindParam(":email", $_POST['email']);
            $stmt->bindParam(":gender", $_POST['gender']);
            $stmt->bindParam(":date_of_birth", $_POST['date_of_birth']);
            $stmt->bindParam(":user_image", $user_image);
            $stmt->bindParam(":address", $_POST['address']);
            $stmt->bindParam(":user_id", $_GET['id']);

            if (!empty($_POST['password'])) {
                $hashed_password = password_hash($_POST['password'], PASSWORD_DEFAULT);
                $stmt->bindParam(":password", $hashed_password);
            }

            $stmt->execute();

            echo "<div class='alert alert-success'>User updated successfully!</div>";

            // Optionally redirect or just show success message

        } catch(PDOException $e) {
            $errors[] = "Error updating user: " . $e->getMessage();
        }
    }
}
?>

<!-- HTML part same as before but without showing any session username -->

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Edit User</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>
<body>
<div class="container mt-4">
    <h2>Edit User</h2>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($errors as $error): ?>
                    <li><?php echo htmlspecialchars($error); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <div class="mb-3">
            <label>First Name</label>
            <input type="text" name="first_name" class="form-control" required value="<?php echo htmlspecialchars($user['first_name']); ?>" />
        </div>
        <div class="mb-3">
            <label>Last Name</label>
            <input type="text" name="last_name" class="form-control" required value="<?php echo htmlspecialchars($user['last_name']); ?>" />
        </div>
        <div class="mb-3">
            <label>Email</label>
            <input type="email" name="email" class="form-control" required value="<?php echo htmlspecialchars($user['email']); ?>" />
        </div>
        <div class="mb-3">
            <label>New Password (leave blank to keep current)</label>
            <input type="password" name="password" class="form-control" />
        </div>
        <div class="mb-3">
            <label>Role</label>
            <select name="role_id" class="form-select" required>
                <option value="">Select Role</option>
                <?php foreach ($roles as $role): ?>
                    <option value="<?php echo $role['role_id']; ?>" <?php echo $user['role_id'] == $role['role_id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($role['role_type']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label>Gender</label>
            <select name="gender" class="form-select">
                <option value="Male" <?php echo $user['gender'] === 'Male' ? 'selected' : ''; ?>>Male</option>
                <option value="Female" <?php echo $user['gender'] === 'Female' ? 'selected' : ''; ?>>Female</option>
            </select>
        </div>
        <div class="mb-3">
            <label>Date of Birth</label>
            <input type="date" name="date_of_birth" class="form-control" value="<?php echo htmlspecialchars($user['date_of_birth']); ?>" />
        </div>
        <div class="mb-3">
            <label>Profile Image</label>
            <input type="file" name="user_image" class="form-control" accept="image/*" />
            <?php if (!empty($user['user_image'])): ?>
                <img src="uploads/users/<?php echo htmlspecialchars($user['user_image']); ?>" alt="Profile Image" style="max-width:150px; margin-top:10px;" />
            <?php endif; ?>
        </div>
        <div class="mb-3">
            <label>Address</label>
            <textarea name="address" class="form-control" rows="3"><?php echo htmlspecialchars($user['address']); ?></textarea>
        </div>
        <button type="submit" class="btn btn-primary">Update User</button>
    </form>
</div>
</body>
</html>
