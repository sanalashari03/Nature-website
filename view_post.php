<?php
session_start();
require_once("database_connection.php");
require_once("object.php");

// Public post view: no login required

// Get post ID from URL
$post_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($post_id === 0) {
    header("Location: index.php");
    exit();
}

// Get post details with author information and comment count
$post_query = "SELECT p.*, b.blog_title, u.first_name, u.last_name, u.user_image,
              (SELECT COUNT(*) FROM post_comment WHERE post_id = p.post_id AND is_active = 'Active') as comment_count,
              GROUP_CONCAT(c.category_title) as categories
              FROM post p 
              JOIN blog b ON p.blog_id = b.blog_id
              JOIN user u ON b.user_id = u.user_id
              LEFT JOIN post_category pc ON p.post_id = pc.post_id
              LEFT JOIN category c ON pc.category_id = c.category_id
              WHERE p.post_id = ? AND p.post_status = 'Active'
              GROUP BY p.post_id";

$stmt = $database_connection->prepare($post_query);
$stmt->bind_param("i", $post_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: index.php");
    exit();
}

$post = $result->fetch_assoc();

// Check if user is following this blog
$is_following = false;
if (isset($_SESSION['user'])) {
    $user_id = $_SESSION['user']['user_id'];
    $follow_query = "SELECT status FROM following_blog 
                    WHERE follower_id = '$user_id' 
                    AND blog_following_id = '{$post['blog_id']}'
                    AND status = 'Followed'";
    $follow_result = mysqli_query($database_connection, $follow_query);
    $is_following = mysqli_num_rows($follow_result) > 0;
}

// Get post categories
$category_query = "SELECT c.category_title, c.category_id 
                  FROM category c
                  JOIN post_category pc ON c.category_id = pc.category_id
                  WHERE pc.post_id = '$post_id'";
$categories = mysqli_query($database_connection, $category_query);

// Get comments
$comments_query = "SELECT pc.*, u.first_name, u.last_name, u.user_image
                  FROM post_comment pc
                  JOIN user u ON pc.user_id = u.user_id
                  WHERE pc.post_id = '$post_id' AND pc.is_active = 'Active'
                  ORDER BY pc.created_at DESC";
$comments = mysqli_query($database_connection, $comments_query);

NatureBlog::site_header($post['post_title'] . " - Verdant Vibes");
NatureBlog::site_navbar();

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
    <div class="row">
        <div class="col-lg-8 mx-auto">
            <!-- Post Header -->
            <header class="post-header mb-4">
                <h1 class="display-4 mb-3"><?php echo htmlspecialchars($post['post_title']); ?></h1>
                
                <div class="post-meta d-flex align-items-center mb-3">
                    <?php 
                        $authorImg = $post['user_image'] ?? 'images/default_user.png';
                        if (!empty($authorImg) && !(strpos($authorImg, 'http') === 0 || strpos($authorImg, 'uploads/') === 0 || strpos($authorImg, 'images/') === 0)) {
                            $authorImg = 'uploads/' . $authorImg;
                        }
                    ?>
                    <img src="<?php echo htmlspecialchars($authorImg); ?>" 
                         alt="Author" class="rounded-circle me-2" style="width: 40px; height: 40px; object-fit: cover;">
                    <div>
                        <span class="text-muted">By <?php echo htmlspecialchars($post['first_name'] . ' ' . $post['last_name']); ?></span>
                        <br>
                        <small class="text-muted"><?php echo date('F j, Y', strtotime($post['created_at'])); ?></small>
                    </div>
                </div>

                <?php if($post['categories']): ?>
                    <div class="categories mb-3">
                        <?php foreach(explode(',', $post['categories']) as $category): ?>
                            <span class="badge bg-success me-1"><?php echo htmlspecialchars($category); ?></span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </header>

            <!-- Featured Image -->
            <?php if($post['featured_image']): ?>
                <div class="featured-image mb-4">
                    <?php 
                        $vimg = $post['featured_image'];
                        $viewSrc = (strpos($vimg, 'http') === 0 || strpos($vimg, 'uploads/posts/') === 0) 
                            ? $vimg 
                            : 'uploads/posts/' . $vimg;
                    ?>
                    <img src="<?php echo htmlspecialchars($viewSrc); ?>" 
                         alt="<?php echo htmlspecialchars($post['post_title']); ?>"
                         class="img-fluid rounded">
                </div>
            <?php endif; ?>

            <!-- Post Content -->
            <article class="post-content mb-5">
                <?php echo $post['post_description']; ?>
            </article>

            <!-- Comments Section -->
            <section class="comments-section">
                <h3 class="mb-4">Comments (<?php echo $post['comment_count']; ?>)</h3>
                
                <!-- Comment Form -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form action="submit_comment.php" method="post">
                            <input type="hidden" name="post_id" value="<?php echo $post_id; ?>">
                            <?php if (!isset($_SESSION['user'])): ?>
                            <div class="mb-3">
                                <input type="text" class="form-control" name="guest_name" placeholder="Your name (optional)">
                            </div>
                            <div class="mb-3">
                                <input type="email" class="form-control" name="guest_email" placeholder="Your email (optional)">
                            </div>
                            <?php endif; ?>
                            <div class="mb-3">
                                <textarea class="form-control" name="comment" rows="3" 
                                          placeholder="Leave a comment..." required></textarea>
                            </div>
                            <button type="submit" class="btn btn-success">Post Comment</button>
                        </form>
                    </div>
                </div>

                <!-- Display Comments -->
                <?php
                $comments_query = "SELECT pc.*, u.first_name, u.last_name, u.user_image
                                 FROM post_comment pc
                                 LEFT JOIN user u ON pc.user_id = u.user_id
                                 WHERE pc.post_id = ? AND pc.is_active = 'Active'
                                 ORDER BY pc.created_at DESC";
                
                $stmt = $database_connection->prepare($comments_query);
                $stmt->bind_param("i", $post_id);
                $stmt->execute();
                $comments_result = $stmt->get_result();
                
                while($comment = $comments_result->fetch_assoc()):
                ?>
                    <div class="card mb-3">
                        <div class="card-body">
                            <div class="d-flex mb-3">
                                <?php 
                                    $cImg = $comment['user_image'] ?? 'images/default_user.png';
                                    if (!empty($cImg) && !(strpos($cImg, 'http') === 0 || strpos($cImg, 'uploads/') === 0 || strpos($cImg, 'images/') === 0)) {
                                        $cImg = 'uploads/' . $cImg;
                                    }
                                ?>
                                <img src="<?php echo htmlspecialchars($cImg); ?>" 
                                     alt="Commenter" class="rounded-circle me-2" 
                                     style="width: 32px; height: 32px; object-fit: cover;">
                                <div>
                                    <h6 class="mb-0"><?php echo htmlspecialchars(trim(($comment['first_name'] ?? '') . ' ' . ($comment['last_name'] ?? '')) ?: ($comment['guest_name'] ?? 'Guest')); ?></h6>
                                    <small class="text-muted"><?php echo date('F j, Y g:i a', strtotime($comment['created_at'])); ?></small>
                                </div>
                            </div>
                            <p class="card-text"><?php echo nl2br(htmlspecialchars($comment['comment'])); ?></p>
                        </div>
                    </div>
                <?php endwhile; ?>
            </section>
        </div>
    </div>
</div>

<?php NatureBlog::site_footer(); ?>

<style>
.blog-post {
    font-size: 1.1rem;
    line-height: 1.8;
}

.post-content {
    margin-top: 2rem;
}

.badge-primary {
    background-color: #28a745;
    transition: all 0.2s;
}

.badge-primary:hover {
    background-color: #218838;
    text-decoration: none;
}

.comment {
    transition: transform 0.2s;
}

.comment:hover {
    transform: translateY(-2px);
}

.btn-primary {
    background-color: #28a745;
    border-color: #28a745;
}

.btn-primary:hover {
    background-color: #218838;
    border-color: #1e7e34;
}

.btn-outline-primary {
    color: #28a745;
    border-color: #28a745;
}

.btn-outline-primary:hover {
    background-color: #28a745;
    border-color: #28a745;
}

.alert {
    border-radius: 0.5rem;
}

.card {
    border-radius: 0.5rem;
    border: none;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.card-header {
    background-color: rgba(40, 167, 69, 0.1);
    border-bottom: none;
}

.form-control:focus {
    border-color: #28a745;
    box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.25);
}
</style> 