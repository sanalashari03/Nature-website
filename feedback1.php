<?php
session_start();
require_once("database_connection.php");
require_once("object.php");

NatureBlog::site_header("Feedback | Verdant Vibes");
NatureBlog::site_navbar();

// Get user info if logged in
$user_name = '';
$user_email = '';
if(isset($_SESSION['user'])) {
    $user_name = $_SESSION['user']['first_name'] . ' ' . $_SESSION['user']['last_name'];
    $user_email = $_SESSION['user']['email'];
}

// Display success/error messages
if (isset($_GET['msg'])) {
    $color = isset($_GET['color']) ? $_GET['color'] : 'black';
    echo "<div class='alert alert-" . ($color == 'green' ? 'success' : 'danger') . " alert-dismissible fade show' role='alert'>
            {$_GET['msg']}
            <button type='button' class='close' data-dismiss='alert' aria-label='Close'>
                <span aria-hidden='true'>&times;</span>
            </button>
          </div>";
}
?>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h4 class="mb-0">Send us your Feedback</h4>
                </div>
                <div class="card-body">
                    <form action="feedback1.php" method="post" class="feedback-form">
                        <?php if(isset($_SESSION['user'])): ?>
                            <input type="hidden" name="user_id" value="<?php echo $_SESSION['user']['user_id']; ?>">
                        <?php endif; ?>

                        <div class="form-group">
                            <label for="user_name">Your Name</label>
                            <input type="text" class="form-control" id="user_name" name="user_name" 
                                   value="<?php echo htmlspecialchars($user_name); ?>" required
                                   <?php echo isset($_SESSION['user']) ? 'readonly' : ''; ?>>
                        </div>

                        <div class="form-group">
                            <label for="subject">Subject</label>
                            <select class="form-control" id="subject" name="subject" required>
                                <option value="" disabled selected>Select a subject</option>
                                <option>General Inquiry</option>
                                <option>Bug Report</option>
                                <option>Sign up Issue </option>                               </option>
                                <option>login Issue </option>
                                <option>Feature Request</option>
                                <option>Content Suggestion</option>
                                <option>Other</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="user_email">Email Address</label>
                            <input type="email" class="form-control" id="user_email" name="user_email" 
                                   value="<?php echo htmlspecialchars($user_email); ?>" required
                                   <?php echo isset($_SESSION['user']) ? 'readonly' : ''; ?>>
                            <small class="form-text text-muted">
                                We'll never share your email with anyone else.
                            </small>
                        </div>

                        <div class="form-group">
                            <label for="feedback">Your Feedback</label>
                            <textarea class="form-control" id="feedback" name="feedback" rows="5" 
                                      placeholder="Please share your thoughts, suggestions, or concerns..." required></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary">Submit Feedback</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.card {
    border: none;
    box-shadow: 0 0 20px rgba(0,0,0,0.1);
    border-radius: 15px;
}

.card-header {
    background-color: rgba(40, 167, 69, 0.1);
    border-bottom: none;
    border-radius: 15px 15px 0 0 !important;
    padding: 20px;
}

.card-body {
    padding: 30px;
}

.form-control {
    border-radius: 8px;
    border: 1px solid #ddd;
    padding: 12px;
}

.form-control:focus {
    border-color: #28a745;
    box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.25);
}

.btn-primary {
    background-color: #28a745;
    border-color: #28a745;
    padding: 12px 30px;
    border-radius: 8px;
    font-weight: 600;
}

.btn-primary:hover {
    background-color: #218838;
    border-color: #1e7e34;
}

.feedback-form label {
    font-weight: 500;
    margin-bottom: 8px;
}

textarea {
    resize: vertical;
    min-height: 120px;
}

.alert {
    border-radius: 8px;
    margin-bottom: 30px;
}
</style>

<?php NatureBlog::site_footer(); ?>
