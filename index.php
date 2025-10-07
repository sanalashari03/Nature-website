<?php
session_start();
require_once("database_connection.php");
require_once("object.php");

// if (isset($_SESSION['user']) && isset($_SESSION['user']['role']) && $_SESSION['user']['role'] === 'admin') {
//     header("Location: dashboard.php");
//     exit();
// }

// Handle subscription messages
$subscription_success = isset($_GET['subscription_success']) ? true : false;
$subscription_error = isset($_GET['subscription_error']) ? $_GET['subscription_error'] : '';

NatureBlog::site_header("Verdant Vibes - Nature Blog");
NatureBlog::site_navbar();

// Display subscription messages
if ($subscription_success) {
    echo '<div class="alert alert-success alert-dismissible fade show" role="alert" style="margin: 20px;">
        Thank you for subscribing! You will receive our newsletter soon.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>';
} elseif ($subscription_error) {
    echo '<div class="alert alert-danger alert-dismissible fade show" role="alert" style="margin: 20px;">
        ' . htmlspecialchars($subscription_error) . '
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>';
}

// Base path for assets to prevent broken relative URLs on refresh
$basePath = rtrim(dirname($_SERVER['PHP_SELF']), '/\\') . '/';
// Ensure slider table exists (prevents query failure on first run)
$create_slider_sql = "CREATE TABLE IF NOT EXISTS slider (
    slider_id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT NULL,
    image_path VARCHAR(255) NOT NULL,
    is_active ENUM('Active','InActive') NOT NULL DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
@mysqli_query($database_connection, $create_slider_sql);

// Slider items (from slider table)
$slider_query = "SELECT slider_id, title, description, image_path
                FROM slider 
                WHERE is_active = 'Active'
                ORDER BY created_at DESC
                LIMIT 10";
$slider_result = mysqli_query($database_connection, $slider_query);
$slider_count = $slider_result ? mysqli_num_rows($slider_result) : 0;

// Main posts
$posts_query = "SELECT p.*, b.blog_title,
               (SELECT COUNT(*) FROM post_comment WHERE post_id = p.post_id AND is_active = 'Active') as comment_count,
               GROUP_CONCAT(c.category_title) as categories
               FROM post p 
               JOIN blog b ON p.blog_id = b.blog_id
               LEFT JOIN post_category pc ON p.post_id = pc.post_id
               LEFT JOIN (
                   SELECT * FROM category WHERE category_status = 'Active'
               ) c ON pc.category_id = c.category_id
               WHERE p.post_status = 'Active'
               GROUP BY p.post_id
               ORDER BY p.created_at DESC
               LIMIT 12";

$posts_result = mysqli_query($database_connection, $posts_query);
if (!$posts_result) {
    die("Query failed: " . mysqli_error($database_connection));
}

// Latest Blogs (dynamic)
$blogs_query = "SELECT b.blog_id, b.blog_title, b.blog_background_image, b.created_at
                FROM blog b
                WHERE b.blog_status = 'Active'
                ORDER BY b.created_at DESC
                LIMIT 9";
$blogs_result = mysqli_query($database_connection, $blogs_query);
?>

<!-- Hero Slider -->
<?php if ($slider_count > 0): ?>
<div id="heroSlider" class="carousel slide mb-5" data-bs-ride="carousel">
    <div class="carousel-indicators">
        <?php for($i = 0; $i < $slider_count; $i++): ?>
            <button type="button" data-bs-target="#heroSlider" data-bs-slide-to="<?php echo $i; ?>" <?php echo $i === 0 ? 'class="active" aria-current="true"' : ''; ?> aria-label="Slide <?php echo $i + 1; ?>"></button>
        <?php endfor; ?>
    </div>
    
    <div class="carousel-inner">
        <?php $first = true; while($slider_result && ($slide = mysqli_fetch_assoc($slider_result))): ?>
            <div class="carousel-item <?php echo $first ? 'active' : ''; ?>">
                <?php $simg = $slide['image_path'];
                    $src = (strpos($simg, 'http') === 0 || strpos($simg, 'uploads/slider/') === 0) ? $simg : 'uploads/slider/' . $simg; ?>
                <img src="<?php echo htmlspecialchars($src); ?>" class="d-block w-100" alt="<?php echo htmlspecialchars($slide['title']); ?>">
                <div class="carousel-caption">
                    <h2><?php echo htmlspecialchars($slide['title']); ?></h2>
                    <?php if (!empty($slide['description'])): ?>
                        <p class="d-none d-md-block"><?php echo htmlspecialchars($slide['description']); ?></p>
                    <?php endif; ?>
                </div>
            </div>
            <?php $first = false; ?>
        <?php endwhile; ?>
    </div>
    
    <a class="carousel-control-prev" href="#heroSlider" role="button" data-bs-slide="prev">
        <span class="carousel-control-prev-icon" aria-hidden="true"></span>
        <span class="visually-hidden">Previous</span>
    </a>
    <a class="carousel-control-next" href="#heroSlider" role="button" data-bs-slide="next">
        <span class="carousel-control-next-icon" aria-hidden="true"></span>
        <span class="visually-hidden">Next</span>
    </a>
</div>
<?php endif; ?>

<!-- Blog Posts -->
<div class="container mt-5">
    <div class="row mb-4">
        <div class="col">
            <h2 class="text-center mb-4">Latest Blog Posts</h2>
        </div>
    </div>

    <div class="row">
        <?php while($post = mysqli_fetch_assoc($posts_result)): ?>
            <div class="col-md-4 mb-4">
                <div class="card h-100 blog-card">
                    <?php if($post['featured_image']): ?>
                        <div class="card-img-wrapper">
                            <?php 
                                $pimg = $post['featured_image'];
                                $cardSrc = (strpos($pimg, 'http') === 0 || strpos($pimg, 'uploads/posts/') === 0)
                                    ? $pimg
                                    : 'uploads/posts/' . $pimg;
                            ?>
                            <img src="<?php echo htmlspecialchars($cardSrc); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($post['post_title']); ?>">
                        </div>
                    <?php endif; ?>
                    
                    <div class="card-body">
                        <h5 class="card-title"><?php echo htmlspecialchars($post['post_title']); ?></h5>
                        <p class="text-muted mb-1"><small><strong>Blog:</strong> <?php echo htmlspecialchars($post['blog_title']); ?></small></p>
                        
                        <?php if($post['categories']): ?>
                            <div class="mb-2">
                                <?php foreach(explode(',', $post['categories']) as $category): ?>
                                    <span class="badge badge-primary mr-1"><?php echo htmlspecialchars($category); ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        
                        <p class="card-text"><?php echo substr(htmlspecialchars($post['post_summary']), 0, 150) . '...'; ?></p>
                        
                        <div class="post-meta">
                            <small class="text-muted"><i class="fas fa-comments"></i> <?php echo $post['comment_count']; ?></small>
                        </div>
                    </div>

                    <div class="card-footer bg-transparent border-top-0">
                        <a href="view_post.php?id=<?php echo $post['post_id']; ?>" class="btn btn-primary btn-sm">Read More</a>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    </div>

    <div class="row mt-4">
        <div class="col text-center">
            <?php if(isset($_SESSION['user'])): ?>
                <a href="view_posts.php" class="btn btn-outline-primary btn-lg">View All Posts</a>
            <?php else: ?>
                <a href="login.php?redirect=view_posts" class="btn btn-outline-primary btn-lg">Login to View All Posts</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Latest Blogs (dynamic) -->
<div class="container mt-5">
    <div class="row mb-4">
        <div class="col">
            <h2 class="text-center mb-4">Latest Blogs</h2>
        </div>
    </div>

    <div class="row">
        <?php while($blog = mysqli_fetch_assoc($blogs_result)): ?>
            <div class="col-md-4 mb-4">
                <div class="card h-100 blog-card">
                    <?php if (!empty($blog['blog_background_image'])): ?>
                        <div class="card-img-wrapper">
                            <?php 
                                $bimg = $blog['blog_background_image'];
                                $blogSrc = (strpos($bimg, 'http') === 0 || strpos($bimg, 'uploads/blogs/') === 0)
                                    ? $bimg
                                    : 'uploads/blogs/' . $bimg;
                            ?>
                            <img src="<?php echo htmlspecialchars($blogSrc); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($blog['blog_title']); ?>">
                        </div>
                    <?php endif; ?>

                    <div class="card-body">
                        <h5 class="card-title"><?php echo htmlspecialchars($blog['blog_title']); ?></h5>
                        <p class="card-text text-muted">Created on <?php echo date('F j, Y', strtotime($blog['created_at'])); ?></p>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
</div>

<!-- Styles -->
<style>
.carousel-item {
    height: 500px;
    overflow: hidden;
}
.carousel-item img {
    object-fit: cover;
    height: 100%;
    width: 100%;
}
.carousel-caption {
    background: rgba(0, 0, 0, 0.5);
    padding: 20px;
    border-radius: 10px;
    bottom: 50px;
}
.carousel-caption h2 {
    font-size: 2.5rem;
    margin-bottom: 15px;
}
.blog-card {
    transition: transform 0.2s;
    border: none;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
}
.blog-card:hover {
    transform: translateY(-5px);
}
.card-img-wrapper {
    height: 200px;
    overflow: hidden;
}
.card-img-wrapper img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.post-meta {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    margin-top: 15px;
}
.badge-primary {
    background-color: #28a745;
    transition: all 0.2s;
}
.badge-primary:hover {
    background-color: #218838;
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
@media (max-width: 768px) {
    .carousel-item {
        height: 300px;
    }
    .carousel-caption h2 {
        font-size: 1.8rem;
    }
}
</style>

<?php NatureBlog::site_footer(); ?>
