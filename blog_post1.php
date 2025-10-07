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
  <title>Post Title - Verdant Vibes</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet"/>
  <link rel="stylesheet" href="css/style.css"/>
  <style>
    body {
      background-color: #f4fdf4;
    }
    .post-title {
      color: #155724;
    }
    .comment-box {
      background: #ffffff;
      padding: 20px;
      border-radius: 10px;
      box-shadow: 0 0 8px rgba(0,0,0,0.08);
    }
  </style>
</head>
<body>

<div class="container my-5">
  <h1 class="post-title mb-4">A Walk Through The Verdant Forest</h1>
  <img src="images/card.jpg" class="card-img-top" alt="Post Image">
  <p class="lead">Experience the tranquil beauty of untouched nature where nature sings in harmony...</p>

  <hr class="my-5"/>

  <h3 class="text-success mb-4">Comments</h3>

  <!-- Comment Form -->
  <div class="comment-box mt-4">
    <h5 class="mb-3">Leave a Comment</h5>
    <form action="#" method="post">
      <div class="mb-3">
        <label for="cname" class="form-label">Your Name</label>
        <input type="text" id="cname" name="cname" class="form-control" required>
      </div>
      <div class="mb-3">
        <label for="cmessage" class="form-label">Your Comment</label>
        <textarea id="cmessage" name="cmessage" rows="4" class="form-control" required></textarea>
      </div>
      <button type="submit" class="btn btn-success">Post Comment</button>
    </form>
  </div>

</div>



<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php NatureBlog::site_footer(); ?>
