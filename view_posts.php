<?php
session_start();
require_once("database_connection.php");
require_once("object.php");

NatureBlog::site_header("Blog Posts | Verdant Vibes");
NatureBlog::site_navbar();

// Get categories for filter
$categories_query = "SELECT * FROM category WHERE category_status = 'Active'";
$categories_result = mysqli_query($database_connection, $categories_query);

// Handle category filter
$category_filter = "";
if (isset($_GET['category']) && is_numeric($_GET['category'])) {
    $category_id = mysqli_real_escape_string($database_connection, $_GET['category']);
    $category_filter = "AND EXISTS (
        SELECT 1 FROM post_category pc 
        WHERE pc.post_id = p.post_id 
        AND pc.category_id = '$category_id'
    )";
}

// Pagination
$posts_per_page = 9;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $posts_per_page;

// Count total posts for pagination
$count_query = "SELECT COUNT(DISTINCT p.post_id) as total 
                FROM post p 
                JOIN blog b ON p.blog_id = b.blog_id
                JOIN user u ON b.user_id = u.user_id
                WHERE p.post_status = 'Active' $category_filter";
$count_result = mysqli_query($database_connection, $count_query);
$total_posts = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_posts / $posts_per_page);

// Get posts with blog and user information
$query = "SELECT p.*, b.blog_title, u.first_name, u.last_name, 
          (SELECT COUNT(*) FROM post_comment WHERE post_id = p.post_id AND is_active = 'Active') as comment_count,
          GROUP_CONCAT(DISTINCT c.category_title) as categories
          FROM post p 
          JOIN blog b ON p.blog_id = b.blog_id
          JOIN user u ON b.user_id = u.user_id
          LEFT JOIN post_category pc ON p.post_id = pc.post_id
          LEFT JOIN category c ON pc.category_id = c.category_id
          WHERE p.post_status = 'Active' $category_filter
          GROUP BY p.post_id
          ORDER BY p.created_at DESC
          LIMIT $offset, $posts_per_page";

$result = mysqli_query($database_connection, $query);
?>

<div class="container mt-4">
    <div class="row mb-4">
        <div class="col-md-8">
            <h2>Latest Blog Posts</h2>
        </div>
        <div class="col-md-4">
            <form action="" method="get" class="form-inline justify-content-end">
                <select name="category" class="form-control mr-2" onchange="this.form.submit()">
                    <option value="">All Categories</option>
                    <?php while($category = mysqli_fetch_assoc($categories_result)): ?>
                        <option value="<?php echo $category['category_id']; ?>"
                                <?php echo (isset($_GET['category']) && $_GET['category'] == $category['category_id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($category['category_title']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </form>
        </div>
    </div>
    
    <div class="row">
        <?php if(mysqli_num_rows($result) > 0): ?>
            <?php while($post = mysqli_fetch_assoc($result)): ?>
                <div class="col-md-4 mb-4">
                    <div class="card h-100">
                        <?php if($post['featured_image']): ?>
                            <img src="<?php echo htmlspecialchars($post['featured_image']); ?>" 
                                 class="card-img-top" alt="<?php echo htmlspecialchars($post['post_title']); ?>"
                                 style="height: 200px; object-fit: cover;">
                        <?php endif; ?>
                        
                        <div class="card-body">
                            <h5 class="card-title"><?php echo htmlspecialchars($post['post_title']); ?></h5>
                            <p class="card-text"><?php echo substr(htmlspecialchars($post['post_summary']), 0, 150) . '...'; ?></p>
                            
                            <?php if($post['categories']): ?>
                                <div class="mb-2">
                                    <?php foreach(explode(',', $post['categories']) as $category): ?>
                                        <span class="badge badge-primary mr-1">
                                            <?php echo htmlspecialchars($category); ?>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="d-flex justify-content-between align-items-center">
                                <small class="text-muted">
                                    By <?php echo htmlspecialchars($post['first_name'] . ' ' . $post['last_name']); ?>
                                </small>
                                <small class="text-muted">
                                    <?php echo $post['comment_count']; ?> comments
                                </small>
                            </div>
                        </div>
                        
                        <div class="card-footer bg-transparent border-top-0">
                            <a href="view_post.php?id=<?php echo $post['post_id']; ?>" 
                               class="btn btn-primary btn-sm">Read More</a>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="col-12">
                <div class="alert alert-info">
                    No posts found in this category.
                </div>
            </div>
        <?php endif; ?>
    </div>

    <?php if($total_pages > 1): ?>
        <nav aria-label="Page navigation" class="mt-4">
            <ul class="pagination justify-content-center">
                <?php if($page > 1): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?php echo ($page - 1); ?><?php echo isset($_GET['category']) ? '&category='.$_GET['category'] : ''; ?>">
                            Previous
                        </a>
                    </li>
                <?php endif; ?>
                
                <?php for($i = 1; $i <= $total_pages; $i++): ?>
                    <li class="page-item <?php echo ($i == $page) ? 'active' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $i; ?><?php echo isset($_GET['category']) ? '&category='.$_GET['category'] : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    </li>
                <?php endfor; ?>
                
                <?php if($page < $total_pages): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?php echo ($page + 1); ?><?php echo isset($_GET['category']) ? '&category='.$_GET['category'] : ''; ?>">
                            Next
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </nav>
    <?php endif; ?>
</div>

<style>
.card {
    transition: transform 0.2s;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    border: none;
}

.card:hover {
    transform: translateY(-5px);
}

.container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 20px;
}

.btn-primary {
    background-color: #28a745;
    border-color: #28a745;
}

.btn-primary:hover {
    background-color: #218838;
    border-color: #1e7e34;
}

.badge-primary {
    background-color: #28a745;
}

.page-link {
    color: #28a745;
}

.page-item.active .page-link {
    background-color: #28a745;
    border-color: #28a745;
}

.form-control:focus {
    border-color: #28a745;
    box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.25);
}
</style> 