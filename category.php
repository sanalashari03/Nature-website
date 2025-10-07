<?php 
require_once("object.php");
require_once("database_connection.php");
NatureBlog::site_header("Categories"); 
NatureBlog::site_navbar();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Category - </title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link rel="stylesheet" href="css/style.css" />
  <style>
    .category-banner {
      background: url('images/slider1.jpeg') no-repeat center center;
      background-size: cover;
      height: 40vh;
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      text-shadow: 2px 2px 5px #000;
    }
    .category-banner h1 {
      font-size: 3rem;
      font-weight: bold;
    }
    .post-card img {
      object-fit: cover;
      height: 200px;
    }
  </style>
</head>
<body>


  <section class="container my-5">
    <?php 
      $categoryId = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;
      if ($categoryId > 0) {
          // Show posts under selected category
          // Fetch category title
          $cat_title = '';
          $ctRes = mysqli_query($database_connection, "SELECT category_title FROM category WHERE category_id = $categoryId AND category_status='Active'");
          if ($ctRes && mysqli_num_rows($ctRes) === 1) {
              $cat_title = mysqli_fetch_assoc($ctRes)['category_title'];
          }
          echo '<h2 class="mb-4">Category: ' . htmlspecialchars($cat_title ?: 'Unknown') . '</h2>';

          $posts_sql = "SELECT p.post_id, p.post_title, p.post_summary, p.featured_image, p.created_at
                        FROM post p
                        JOIN post_category pc ON p.post_id = pc.post_id
                        WHERE pc.category_id = $categoryId AND p.post_status = 'Active'
                        ORDER BY p.created_at DESC";
          $posts_res = mysqli_query($database_connection, $posts_sql);
          echo '<div class="row g-4">';
          if ($posts_res && mysqli_num_rows($posts_res) > 0) {
              while ($post = mysqli_fetch_assoc($posts_res)) {
                  $pimg = trim((string)($post['featured_image'] ?? ''));
                  $imgSrc = ($pimg !== '' && (strpos($pimg, 'http') === 0 || strpos($pimg, 'uploads/posts/') === 0)) ? $pimg : ($pimg !== '' ? 'uploads/posts/' . $pimg : 'images/card.jpg');
                  echo '<div class="col-md-6 col-lg-4">'
                      . '<div class="card h-100">'
                      .   '<div style="height:200px; overflow:hidden;"><img src="' . htmlspecialchars($imgSrc) . '" class="card-img-top" alt="' . htmlspecialchars($post['post_title']) . '"></div>'
                      .   '<div class="card-body">'
                      .     '<h5 class="card-title">' . htmlspecialchars($post['post_title']) . '</h5>'
                      .     '<p class="card-text text-muted">' . htmlspecialchars(mb_substr($post['post_summary'], 0, 120)) . '...</p>'
                      .   '</div>'
                      .   '<div class="card-footer bg-transparent border-top-0">'
                      .     '<a href="view_post.php?id=' . (int)$post['post_id'] . '" class="btn btn-success btn-sm">View Post</a>'
                      .   '</div>'
                      . '</div>'
                      . '</div>';
              }
          } else {
              echo '<div class="col-12"><div class="alert alert-info">No posts found in this category.</div></div>';
          }
          echo '</div>';
          echo '<div class="mt-4"><a href="category.php" class="btn btn-outline-success">Back to Categories</a></div>';
      } else {
          // Show all categories
          echo '<h2 class="mb-4">Categories</h2>';
          echo '<div class="row g-4">';
          $cat_query = "SELECT category_id, category_title, category_status FROM category WHERE category_status='Active' ORDER BY created_at DESC";
          $cat_res = mysqli_query($database_connection, $cat_query);
          if ($cat_res && mysqli_num_rows($cat_res) > 0) {
              while($cat = mysqli_fetch_assoc($cat_res)) {
                  echo '<div class="col-md-6 col-lg-4">'
                     .   '<div class="card h-100">'
                     .     '<div class="card-body">'
                     .       '<h5 class="card-title"><a href="category.php?category_id=' . (int)$cat['category_id'] . '" class="text-decoration-none">' . htmlspecialchars($cat['category_title']) . '</a></h5>'
                     .       '<a href="category.php?category_id=' . (int)$cat['category_id'] . '" class="btn btn-success">View Posts</a>'
                     .     '</div>'
                     .   '</div>'
                     . '</div>';
              }
          } else {
              echo '<div class="col-12"><div class="alert alert-info">No categories found.</div></div>';
          }
          echo '</div>';
      }
    ?>
  </section>


  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php NatureBlog::site_footer(); ?>
