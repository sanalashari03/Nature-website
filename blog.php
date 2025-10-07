<?php 
require_once("object.php");
require_once("database_connection.php");
NatureBlog::site_header("All Blogs"); 
NatureBlog::site_navbar();
?>

<div class="container my-4">
    <h2 class="mb-3">All Blogs</h2>
    <div class="row">
        <?php 
        $blogs_query = "SELECT blog_id, blog_title, blog_background_image, blog_status, created_at FROM blog WHERE blog_status = 'Active' ORDER BY created_at DESC";
        $blogs_result = mysqli_query($database_connection, $blogs_query);
        if ($blogs_result && mysqli_num_rows($blogs_result) > 0):
            while($blog = mysqli_fetch_assoc($blogs_result)):
                $bimg = trim((string)($blog['blog_background_image'] ?? ''));
                $blogSrc = ($bimg !== '' && (strpos($bimg, 'http') === 0 || strpos($bimg, 'uploads/blogs/') === 0)) ? $bimg : ($bimg !== '' ? 'uploads/blogs/' . $bimg : 'images/card.jpg');
        ?>
        <div class="col-md-4 mb-4">
            <div class="card h-100 blog-card">
                <div class="card-img-wrapper" style="height:200px; overflow:hidden;">
                    <img src="<?php echo htmlspecialchars($blogSrc); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($blog['blog_title']); ?>">
                </div>
                <div class="card-body">
                    <h5 class="card-title"><?php echo htmlspecialchars($blog['blog_title']); ?></h5>
                    <p class="card-text text-muted">Created on <?php echo date('M d, Y', strtotime($blog['created_at'])); ?></p>
                </div>
                
            </div>
        </div>
        <?php endwhile; else: ?>
        <div class="col-12"><div class="alert alert-info">No blogs found.</div></div>
        <?php endif; ?>
    </div>
</div>

<?php NatureBlog::site_footer(); ?>