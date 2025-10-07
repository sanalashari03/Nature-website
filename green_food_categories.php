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
  <title>Category - Green Food</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link rel="stylesheet" href="css/style.css" />
  <style>
    .category-banner {
      background: url('images/card4.jpg') no-repeat center center;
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
    <h1>Green Food Recipes</h1>
  </div>

  <section class="container my-5">
    <h2 class="mb-4">Post: Green Food</h2>
    <div class="row g-4">

      <div class="col-md-6 col-lg-4">
        <div class="card h-100">
          <img src="images/food.jpeg" class="card-img-top" alt="Green Food">
          <div class="card-body">
            <h5 class="card-title"><a href="post.php" class="text-decoration-none">Vegan Smoothie Bowls</a></h5>
            <p class="card-text">Refresh your mornings with healthy smoothie recipes...</p>
            <a href="post.php" class="btn btn-success">Read More</a>
          </div>
        </div>
      </div>

      <div class="col-md-6 col-lg-4">
        <div class="card h-100">
          <img src="images/food1.jpeg" class="card-img-top" alt="Green Food">
          <div class="card-body">
            <h5 class="card-title"><a href="post.php" class="text-decoration-none">Eco-Friendly Meal Ideas</a></h5>
            <p class="card-text">Delicious dishes made from sustainable ingredients...</p>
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
