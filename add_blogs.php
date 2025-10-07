<div class="container">
  <h3>Add New Blog</h3>
  <form id="addBlogForm">
    <div class="mb-3">
      <label>Blog Title</label>
      <input type="text" name="blog_title" class="form-control" required>
    </div>
    <div class="mb-3">
      <label>Post_Per_Page</label>
      <input type="text" name="Post_Per_Page" class="form-control" required>
    </div>
    <div class="mb-3">
      <label>Blog Description</label>
      <textarea name="blog_description" class="form-control" rows="4" required></textarea>
    </div>
    <button type="submit" class="btn btn-primary">Add Blog</button>
  </form>
  <div id="blogMsg" class="mt-3"></div>
</div>
