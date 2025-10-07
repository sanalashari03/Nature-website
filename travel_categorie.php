<?php 
require_once("object.php");
NatureBlog::site_header(); 
NatureBlog::site_navbar();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Category - Travel</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link rel="stylesheet" href="css/style.css" />
  <style>
    .category-banner {
      background: url('images/slider2.jpeg') no-repeat center center;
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

  <div class="category-banner">
    <h1>Travel Escapes</h1>
  </div>

  <section class="container my-5">
    <h2 class="mb-4">Post: Travel</h2>
    <div class="row g-4">

      <div class="col-md-6 col-lg-4">
        <div class="card h-100">
          <img src="images/travel.jpeg" class="card-img-top" alt="Travel">
          <div class="card-body">
            <h5 class="card-title"><a href="post.php "class="text-decoration-none">Road Trip Diaries</a></h5>
            <p class="card-text">Experience scenic drives and hidden travel gems...</p>
            <a href="post.php" class="btn btn-success">Read More</a>
          </div>
        </div>
      </div>

      <div class="col-md-6 col-lg-4">
        <div class="card h-100">
          <img src="images/travel1.jpg" class="card-img-top" alt="Travel">
          <div class="card-body">
            <h5 class="card-title"><a href="post.php" class="text-decoration-none">Mountain Adventures</a></h5>
            <p class="card-text">Find peace in nature's tallest peaks...</p>
            <a href="post.php" class="btn btn-success">Read More</a>
          </div>
        </div>
      </div>

    </div>
  </section>

 

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php NatureBlog::site_footer(); ?>
