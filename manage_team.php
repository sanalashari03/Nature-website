<?php 
session_start();
require_once("object.php");
require_once("database_connection.php");

// Check if user is logged in and is admin
if(!isset($_SESSION['user'])) {
    header("Location: login.php?msg=Please login first!&color=red");
    exit();
}

if($_SESSION['user']['role_id'] != 1) {
    header("Location: login.php?msg=Access Denied! Admin access required.&color=red");
    exit();
}

// Handle form submissions
if($_POST) {
    if(isset($_POST['add_member'])) {
        $name = mysqli_real_escape_string($database_connection, $_POST['member_name']);
        $position = mysqli_real_escape_string($database_connection, $_POST['member_position']);
        $description = mysqli_real_escape_string($database_connection, $_POST['member_description']);
        $email = mysqli_real_escape_string($database_connection, $_POST['member_email']);
        $phone = mysqli_real_escape_string($database_connection, $_POST['member_phone']);
        $linkedin = mysqli_real_escape_string($database_connection, $_POST['member_social_linkedin']);
        $twitter = mysqli_real_escape_string($database_connection, $_POST['member_social_twitter']);
        $instagram = mysqli_real_escape_string($database_connection, $_POST['member_social_instagram']);
        $image = mysqli_real_escape_string($database_connection, $_POST['member_image']);
        $status = mysqli_real_escape_string($database_connection, $_POST['member_status']);
        
        $insert_query = "INSERT INTO team_members (member_name, member_position, member_description, member_email, member_phone, member_social_linkedin, member_social_twitter, member_social_instagram, member_image, member_status) VALUES ('$name', '$position', '$description', '$email', '$phone', '$linkedin', '$twitter', '$instagram', '$image', '$status')";
        
        if(mysqli_query($database_connection, $insert_query)) {
            $success_message = "Team member added successfully!";
            // Clear form after successful submission
            $_POST = array();
        } else {
            $error_message = "Error adding team member: " . mysqli_error($database_connection);
        }
    }
    
    if(isset($_POST['edit_member'])) {
        $member_id = (int)$_POST['member_id'];
        $name = mysqli_real_escape_string($database_connection, $_POST['member_name']);
        $position = mysqli_real_escape_string($database_connection, $_POST['member_position']);
        $description = mysqli_real_escape_string($database_connection, $_POST['member_description']);
        $email = mysqli_real_escape_string($database_connection, $_POST['member_email']);
        $phone = mysqli_real_escape_string($database_connection, $_POST['member_phone']);
        $linkedin = mysqli_real_escape_string($database_connection, $_POST['member_social_linkedin']);
        $twitter = mysqli_real_escape_string($database_connection, $_POST['member_social_twitter']);
        $instagram = mysqli_real_escape_string($database_connection, $_POST['member_social_instagram']);
        $image = mysqli_real_escape_string($database_connection, $_POST['member_image']);
        $status = mysqli_real_escape_string($database_connection, $_POST['member_status']);
        
        $update_query = "UPDATE team_members SET 
            member_name='$name', 
            member_position='$position', 
            member_description='$description', 
            member_email='$email', 
            member_phone='$phone', 
            member_social_linkedin='$linkedin', 
            member_social_twitter='$twitter', 
            member_social_instagram='$instagram', 
            member_image='$image', 
            member_status='$status' 
            WHERE member_id=$member_id";
        
        if(mysqli_query($database_connection, $update_query)) {
            $success_message = "Team member updated successfully!";
        } else {
            $error_message = "Error updating team member: " . mysqli_error($database_connection);
        }
    }
    
    if(isset($_POST['delete_member'])) {
        $member_id = (int)$_POST['member_id'];
        $delete_query = "DELETE FROM team_members WHERE member_id = $member_id";
        
        if(mysqli_query($database_connection, $delete_query)) {
            $success_message = "Team member deleted successfully!";
        } else {
            $error_message = "Error deleting team member: " . mysqli_error($database_connection);
        }
    }
}

// Get member data for editing
$edit_member = null;
if(isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $edit_query = "SELECT * FROM team_members WHERE member_id = $edit_id";
    $edit_result = mysqli_query($database_connection, $edit_query);
    if($edit_result && mysqli_num_rows($edit_result) > 0) {
        $edit_member = mysqli_fetch_assoc($edit_result);
    }
}

// Fetch all team members
$team_query = "SELECT * FROM team_members ORDER BY member_id DESC";
$team_result = mysqli_query($database_connection, $team_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Manage Team Members</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link rel="stylesheet" href="css/style.css" />
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>

<div class="container mt-5">
  <div class="row">
    <div class="col-12">
      <h2 class="mb-4">Manage Team Members</h2>
      
      <?php if(isset($success_message)): ?>
        <div class="alert alert-success"><?php echo $success_message; ?></div>
      <?php endif; ?>
      
      <?php if(isset($error_message)): ?>
        <div class="alert alert-danger"><?php echo $error_message; ?></div>
      <?php endif; ?>
      
      <!-- Add/Edit Member Form -->
      <div class="card mb-4">
        <div class="card-header">
          <h5><?php echo $edit_member ? 'Edit Team Member' : 'Add New Team Member'; ?></h5>
        </div>
        <div class="card-body">
          <form method="POST">
            <?php if($edit_member): ?>
              <input type="hidden" name="member_id" value="<?php echo $edit_member['member_id']; ?>">
            <?php endif; ?>
            
            <div class="row">
              <div class="col-md-6">
                <div class="mb-3">
                  <label class="form-label">Name *</label>
                  <input type="text" class="form-control" name="member_name" 
                         value="<?php echo $edit_member ? $edit_member['member_name'] : ''; ?>" required>
                </div>
                <div class="mb-3">
                  <label class="form-label">Position *</label>
                  <input type="text" class="form-control" name="member_position" 
                         value="<?php echo $edit_member ? $edit_member['member_position'] : ''; ?>" required>
                </div>
                <div class="mb-3">
                  <label class="form-label">Email</label>
                  <input type="email" class="form-control" name="member_email" 
                         value="<?php echo $edit_member ? $edit_member['member_email'] : ''; ?>">
                </div>
                <div class="mb-3">
                  <label class="form-label">Phone</label>
                  <input type="text" class="form-control" name="member_phone" 
                         value="<?php echo $edit_member ? $edit_member['member_phone'] : ''; ?>">
                </div>
                <div class="mb-3">
                  <label class="form-label">Status</label>
                  <select class="form-control" name="member_status">
                    <option value="Active" <?php echo ($edit_member && $edit_member['member_status'] == 'Active') ? 'selected' : ''; ?>>Active</option>
                    <option value="InActive" <?php echo ($edit_member && $edit_member['member_status'] == 'InActive') ? 'selected' : ''; ?>>InActive</option>
                  </select>
                </div>
              </div>
              <div class="col-md-6">
                <div class="mb-3">
                  <label class="form-label">Image Path</label>
                  <input type="text" class="form-control" name="member_image" 
                         value="<?php echo $edit_member ? $edit_member['member_image'] : ''; ?>" 
                         placeholder="images/profile.jpg">
                  <small class="text-muted">Example: images/profile.jpg or images/team/member1.jpg</small>
                </div>
                <div class="mb-3">
                  <label class="form-label">LinkedIn</label>
                  <input type="url" class="form-control" name="member_social_linkedin" 
                         value="<?php echo $edit_member ? $edit_member['member_social_linkedin'] : ''; ?>"
                         placeholder="https://linkedin.com/in/username">
                </div>
                <div class="mb-3">
                  <label class="form-label">Twitter</label>
                  <input type="url" class="form-control" name="member_social_twitter" 
                         value="<?php echo $edit_member ? $edit_member['member_social_twitter'] : ''; ?>"
                         placeholder="https://twitter.com/username">
                </div>
                <div class="mb-3">
                  <label class="form-label">Instagram</label>
                  <input type="url" class="form-control" name="member_social_instagram" 
                         value="<?php echo $edit_member ? $edit_member['member_social_instagram'] : ''; ?>"
                         placeholder="https://instagram.com/username">
                </div>
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label">Description *</label>
              <textarea class="form-control" name="member_description" rows="4" required><?php echo $edit_member ? $edit_member['member_description'] : ''; ?></textarea>
            </div>
            
            <div class="d-flex gap-2">
              <button type="submit" name="<?php echo $edit_member ? 'edit_member' : 'add_member'; ?>" 
                      class="btn btn-<?php echo $edit_member ? 'success' : 'primary'; ?>">
                <i class="fas fa-<?php echo $edit_member ? 'save' : 'plus'; ?>"></i> 
                <?php echo $edit_member ? 'Update Team Member' : 'Add Team Member'; ?>
              </button>
              
              <?php if($edit_member): ?>
                <a href="manage_team.php" class="btn btn-secondary">
                  <i class="fas fa-times"></i> Cancel
                </a>
              <?php endif; ?>
            </div>
          </form>
        </div>
      </div>
      
      <!-- Team Members List -->
      <div class="card">
        <div class="card-header">
          <h5>Current Team Members</h5>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-striped">
              <thead>
                <tr>
                  <th>Image</th>
                  <th>Name</th>
                  <th>Position</th>
                  <th>Email</th>
                  <th>Status</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php if(mysqli_num_rows($team_result) > 0): ?>
                  <?php while($member = mysqli_fetch_assoc($team_result)): ?>
                    <tr>
                      <td>
                        <img src="<?php echo $member['member_image']; ?>" alt="<?php echo $member['member_name']; ?>" 
                             style="width: 50px; height: 50px; border-radius: 50%; object-fit: cover;">
                      </td>
                      <td><?php echo $member['member_name']; ?></td>
                      <td><?php echo $member['member_position']; ?></td>
                      <td><?php echo $member['member_email']; ?></td>
                      <td>
                        <span class="badge bg-<?php echo $member['member_status'] == 'Active' ? 'success' : 'danger'; ?>">
                          <?php echo $member['member_status']; ?>
                        </span>
                      </td>
                      <td>
                        <div class="btn-group" role="group">
                          <a href="team_member_view.php?id=<?php echo $member['member_id']; ?>" 
                             class="btn btn-sm btn-info" target="_blank" title="View Profile">
                            <i class="fas fa-eye"></i>
                          </a>
                          <a href="manage_team.php?edit=<?php echo $member['member_id']; ?>" 
                             class="btn btn-sm btn-warning" title="Edit Member">
                            <i class="fas fa-edit"></i>
                          </a>
                          <form method="POST" style="display: inline;" 
                                onsubmit="return confirm('Are you sure you want to delete this team member?')">
                            <input type="hidden" name="member_id" value="<?php echo $member['member_id']; ?>">
                            <button type="submit" name="delete_member" class="btn btn-sm btn-danger" title="Delete Member">
                              <i class="fas fa-trash"></i>
                            </button>
                          </form>
                        </div>
                      </td>
                    </tr>
                  <?php endwhile; ?>
                <?php else: ?>
                  <tr>
                    <td colspan="6" class="text-center">No team members found.</td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
      
      <div class="mt-3">
        <a href="dashboard.php" class="btn btn-secondary">
          <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php NatureBlog::site_footer(); ?>
