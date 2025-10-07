<?php
// session_start();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Manage Posts</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    .search-box {
      max-width: 300px;
      margin-bottom: 20px;
    }
    .table thead {
      background-color: #f8f9fa;
    }
  </style>
</head>
<body class="p-4">

  <div class="container">
    <h2 class="mb-4">📝 Manage Posts</h2>

    <input type="text" id="searchInput" class="form-control search-box" placeholder="Search posts...">

    <table class="table table-bordered table-hover">
      <thead>
        <tr>
          <th>#</th>
          <th>Title</th>
          <th>Author</th>
          <th>Status</th>
          <th>Category</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody id="postTable">
        <?php
        // Dummy posts array — real app mein yahan database query aayegi
        $posts = [
          ['id' => 1, 'title' => 'Welcome to My Blog', 'author' => 'Ali Khan', 'status' => 'Active', 'category' => 'General'],
          ['id' => 2, 'title' => 'Tech Trends 2025', 'author' => 'Sara Ahmed', 'status' => 'Inactive', 'category' => 'Technology'],
          ['id' => 3, 'title' => 'Travel Guide: Hunza', 'author' => 'Usman Tariq', 'status' => 'Active', 'category' => 'Travel'],
        ];

        foreach ($posts as $post) {
          echo "<tr>
            <td>{$post['id']}</td>
            <td>{$post['title']}</td>
            <td>{$post['author']}</td>
            <td>
              <button class='btn btn-sm ".($post['status'] == 'Active' ? 'btn-success' : 'btn-secondary')." toggle-status' data-id='{$post['id']}'>
                {$post['status']}
              </button>
            </td>
            <td>
              <select class='form-select form-select-sm category-dropdown' data-id='{$post['id']}'>
                <option value='General' ".($post['category'] == 'General' ? 'selected' : '').">General</option>
                <option value='Technology' ".($post['category'] == 'Technology' ? 'selected' : '').">Technology</option>
                <option value='Travel' ".($post['category'] == 'Travel' ? 'selected' : '').">Travel</option>
              </select>
            </td>
            <td>
              <button class='btn btn-danger btn-sm delete-btn' data-id='{$post['id']}'>🗑️ Delete</button>
            </td>
          </tr>";
        }
        ?>
      </tbody>
    </table>
  </div>

  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script>
    // Search filter
    $("#searchInput").on("keyup", function() {
      var value = $(this).val().toLowerCase();
      $("#postTable tr").filter(function() {
        $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
      });
    });

    // Toggle Status (Active/Inactive)
    $(document).on("click", ".toggle-status", function() {
      var id = $(this).data("id");
      var btn = $(this);
      if (btn.text().trim() === "Active") {
        btn.removeClass("btn-success").addClass("btn-secondary").text("Inactive");
      } else {
        btn.removeClass("btn-secondary").addClass("btn-success").text("Active");
      }
      // AJAX request can go here
    });

    // Category dropdown change
    $(document).on("change", ".category-dropdown", function() {
      var id = $(this).data("id");
      var newCategory = $(this).val();
      console.log("Post ID " + id + " category changed to " + newCategory);
      // AJAX call can go here
    });

    // Delete Post
    $(document).on("click", ".delete-btn", function() {
      var id = $(this).data("id");
      if (confirm("Are you sure you want to delete post ID " + id + "?")) {
        $(this).closest("tr").remove();
        // AJAX delete request here
      }
    });
  </script>

</body>
</html>
