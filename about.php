<?php 
require_once("object.php");
require_once("database_connection.php");
NatureBlog::site_header(); 
NatureBlog::site_navbar();

// Fetch team members from database
$team_query = "SELECT * FROM team_members WHERE member_status = 'Active' ORDER BY member_id ASC";
$team_result = mysqli_query($database_connection, $team_query);

// Check if query was successful
if (!$team_result) {
    // If table doesn't exist, create it and add sample data
    $create_table_sql = "CREATE TABLE IF NOT EXISTS `team_members` (
      `member_id` int(11) NOT NULL AUTO_INCREMENT,
      `member_name` varchar(100) NOT NULL,
      `member_position` varchar(100) NOT NULL,
      `member_description` text,
      `member_image` varchar(255) DEFAULT NULL,
      `member_email` varchar(100) DEFAULT NULL,
      `member_phone` varchar(20) DEFAULT NULL,
      `member_social_linkedin` varchar(255) DEFAULT NULL,
      `member_social_twitter` varchar(255) DEFAULT NULL,
      `member_social_instagram` varchar(255) DEFAULT NULL,
      `member_status` enum('Active','InActive') DEFAULT 'Active',
      `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
      `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
      PRIMARY KEY (`member_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
    
    if (mysqli_query($database_connection, $create_table_sql)) {
        // Insert sample data
        $insert_data = "INSERT INTO `team_members` (`member_name`, `member_position`, `member_description`, `member_image`, `member_email`, `member_phone`, `member_social_linkedin`, `member_social_twitter`, `member_social_instagram`, `member_status`) VALUES
        ('Sana Lashari', 'Founder & Content Creator', 'Passionate about nature and sustainable living. Sana founded Nature Vibes to share her love for the environment and inspire others to live more consciously.', 'images/profile2.jpg', 'sana@naturevibes.com', '+92-300-1234567', 'https://linkedin.com/in/sanalashari', 'https://twitter.com/sanalashari', 'https://instagram.com/sanalashari', 'Active'),
        ('Mujahid Ali', 'Travel Blogger', 'An adventure seeker and travel enthusiast, Mujahid documents his journeys across Pakistan and beyond. His vivid storytelling and stunning photography capture the essence of each destination.', 'images/profile.jpg', 'mujahid@naturevibes.com', '+92-301-2345678', 'https://linkedin.com/in/mujahidali', 'https://twitter.com/mujahidali', 'https://instagram.com/mujahidali', 'Active'),
        ('Hira Fatima', 'Green Food Specialist', 'A certified nutritionist and sustainable food advocate, Hira specializes in plant-based recipes and eco-friendly cooking methods.', 'images/profile1.jpg', 'hira@naturevibes.com', '+92-302-3456789', 'https://linkedin.com/in/hirafatima', 'https://twitter.com/hirafatima', 'https://instagram.com/hirafatima', 'Active'),
        ('Ahmad Hassan', 'Wildlife Photographer', 'A professional wildlife photographer with a deep passion for conservation. Ahmad captures the beauty of Pakistan\'s diverse wildlife and raises awareness about environmental protection.', 'images/profile.jpg', 'ahmad@naturevibes.com', '+92-303-4567890', 'https://linkedin.com/in/ahmadhassan', 'https://twitter.com/ahmadhassan', 'https://instagram.com/ahmadhassan', 'Active')";
        
        mysqli_query($database_connection, $insert_data);
        
        // Now try the query again
        $team_result = mysqli_query($database_connection, $team_query);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>About Us </title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link rel="stylesheet" href="css/style.css" />
  <style>
    .about-banner {
      background: url('images/slider1.jpeg') no-repeat center center;
      background-size: cover;
      height: 40vh;
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      text-shadow: 2px 2px 5px #000;
    }
    .about-banner h1 {
      font-size: 3.5rem;
      font-weight: bold;
    }
    .team-img {
      border-radius: 50%;
      object-fit: cover;
      height: 160px;
      width: 160px;
      transition: transform 0.3s ease;
    }
    .team-card {
      padding: 20px;
      border-radius: 10px;
      transition: all 0.3s ease;
      background: rgba(255, 255, 255, 0.1);
      backdrop-filter: blur(10px);
      border: 1px solid rgba(255, 255, 255, 0.2);
    }
    .team-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
    }
    .team-card:hover .team-img {
      transform: scale(1.05);
    }
  </style>
</head>
<body>

  <div class="about-banner">
    <h1>About Nature Vibes</h1>
  </div>

  <section class="container my-5">
    <h2 class="mb-4">Our Story</h2>
    <p class="lead">
      Nature Vibes is a passion-driven blog dedicated to celebrating the beauty of nature, the thrill of travel, and the goodness of green living.
      Our mission is to inspire our readers to reconnect with nature, explore the wonders of the world, and embrace sustainable lifestyles.
    </p>

    <h3 class="mt-5 mb-3">Meet Our Team</h3>
    <div class="row text-center g-4">
      <?php if($team_result && mysqli_num_rows($team_result) > 0): ?>
        <?php while($team_member = mysqli_fetch_assoc($team_result)): ?>
          <div class="col-md-3 col-sm-6 mb-4">
            <div class="team-card" style="cursor: pointer;" onclick="viewTeamMember(<?php echo $team_member['member_id']; ?>)">
              <img src="<?php echo $team_member['member_image']; ?>" alt="<?php echo $team_member['member_name']; ?>" class="team-img mb-3">
              <h5><?php echo $team_member['member_name']; ?></h5>
              <p><?php echo $team_member['member_position']; ?></p>
            </div>
          </div>
        <?php endwhile; ?>
      <?php else: ?>
        <div class="col-12">
          <p class="text-muted">No team members found. Please check your database connection.</p>
        </div>
      <?php endif; ?>
    </div>
  </section>

 

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    function viewTeamMember(memberId) {
      window.location.href = 'team_member_view.php?id=' + memberId;
    }
  </script>
</body>
</html>

<?php NatureBlog::site_footer(); ?>
