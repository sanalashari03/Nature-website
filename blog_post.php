<?php
require_once("object.php");
require_once("database_connection.php");

$blog_id = isset($_GET['blog_id']) ? (int)$_GET['blog_id'] : 0;
$blog_title = 'Blog Posts';
if ($blog_id > 0) {
	$bres = mysqli_query($database_connection, "SELECT blog_title FROM blog WHERE blog_id = $blog_id AND blog_status='Active' LIMIT 1");
	if ($bres && mysqli_num_rows($bres) === 1) {
		$blog_title = mysqli_fetch_assoc($bres)['blog_title'] . ' - Posts';
	}
}

NatureBlog::site_header($blog_title);
NatureBlog::site_navbar();
?>

<section class="container my-4">
	<h2 class="mb-3 text-success"><?php echo htmlspecialchars($blog_title); ?></h2>
	<div class="row">
		<?php 
			$post_sql = "SELECT post_id, post_title, post_summary, featured_image, created_at
						FROM post
						WHERE post_status='Active'" . ($blog_id > 0 ? " AND blog_id = $blog_id" : "") .
						" ORDER BY created_at DESC";
			$post_res = mysqli_query($database_connection, $post_sql);
			if ($post_res && mysqli_num_rows($post_res) > 0):
				while($post = mysqli_fetch_assoc($post_res)):
					$pimg = trim((string)($post['featured_image'] ?? ''));
					$imgSrc = ($pimg !== '' && (strpos($pimg, 'http') === 0 || strpos($pimg, 'uploads/posts/') === 0)) ? $pimg : ($pimg !== '' ? 'uploads/posts/' . $pimg : 'images/card.jpg');
		?>
		<div class="col-md-4 mb-3">
			<div class="card h-100">
				<div style="height:200px; overflow:hidden;">
					<img src="<?php echo htmlspecialchars($imgSrc); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($post['post_title']); ?>">
				</div>
				<div class="card-body d-flex flex-column">
					<h5 class="card-title"><?php echo htmlspecialchars($post['post_title']); ?></h5>
					<p class="card-text text-muted"><?php echo htmlspecialchars(mb_substr($post['post_summary'], 0, 140)); ?>...</p>
					<div class="mt-auto">
						<a href="view_post.php?id=<?php echo (int)$post['post_id']; ?>" class="btn btn-outline-success btn-sm">Read More</a>
					</div>
				</div>
			</div>
		</div>
		<?php endwhile; else: ?>
			<div class="col-12"><div class="alert alert-info">No posts found.</div></div>
		<?php endif; ?>
	</div>
</section>

<?php NatureBlog::site_footer(); ?>
