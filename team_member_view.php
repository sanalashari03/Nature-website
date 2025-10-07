<?php 
require_once("object.php");
require_once("database_connection.php");
NatureBlog::site_header(); 
NatureBlog::site_navbar();

// Get member ID from URL
$member_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if($member_id <= 0) {
    header("Location: about.php");
    exit();
}

// Fetch team member details
$member_query = "SELECT * FROM team_members WHERE member_id = $member_id AND member_status = 'Active'";
$member_result = mysqli_query($database_connection, $member_query);

if(mysqli_num_rows($member_result) == 0) {
    header("Location: about.php");
    exit();
}

$member = mysqli_fetch_assoc($member_result);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title><?php echo $member['member_name']; ?> - Team Member</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link rel="stylesheet" href="css/style.css" />
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
  <style>
    .member-banner {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      height: 40vh;
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      text-shadow: 2px 2px 5px #000;
    }
    .member-banner h1 {
      font-size: 3.5rem;
      font-weight: bold;
    }
    .member-profile {
      margin-top: -100px;
      position: relative;
      z-index: 10;
    }
    .member-image {
      width: 200px;
      height: 200px;
      border-radius: 50%;
      object-fit: cover;
      border: 5px solid white;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
    }
    .member-details {
      background: white;
      border-radius: 20px;
      padding: 40px;
      box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
      margin-top: 50px;
    }
    .social-links a {
      display: inline-block;
      width: 50px;
      height: 50px;
      line-height: 50px;
      text-align: center;
      background: #667eea;
      color: white;
      border-radius: 50%;
      margin: 0 10px;
      text-decoration: none;
      transition: all 0.3s ease;
    }
    .social-links a:hover {
      background: #764ba2;
      transform: translateY(-3px);
      color: white;
    }
    .contact-info {
      background: #f8f9fa;
      border-radius: 15px;
      padding: 30px;
      margin-top: 30px;
    }
    .back-btn {
      background: #667eea;
      color: white;
      border: none;
      padding: 12px 30px;
      border-radius: 25px;
      text-decoration: none;
      display: inline-block;
      transition: all 0.3s ease;
    }
    .back-btn:hover {
      background: #764ba2;
      color: white;
      transform: translateY(-2px);
    }
  </style>
</head>
<body>

  <div class="member-banner">
    <div class="text-center">
      <h1><?php echo $member['member_name']; ?></h1>
      <p class="lead"><?php echo $member['member_position']; ?></p>
    </div>
  </div>

  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-8">
        <div class="member-profile text-center">
          <img src="<?php echo $member['member_image']; ?>" alt="<?php echo $member['member_name']; ?>" class="member-image">
        </div>
        
        <div class="member-details">
          <div class="text-center mb-4">
            <h2><?php echo $member['member_name']; ?></h2>
            <h4 class="text-muted"><?php echo $member['member_position']; ?></h4>
          </div>
          
          <div class="row">
            <div class="col-md-8">
              <h5>About</h5>
              <p class="lead"><?php echo $member['member_description']; ?></p>
            </div>
            
            <div class="col-md-4">
              <div class="contact-info">
                <h6><i class="fas fa-envelope"></i> Contact Information</h6>
                <?php if($member['member_email']): ?>
                  <p><strong>Email:</strong><br>
                  <a href="mailto:<?php echo $member['member_email']; ?>"><?php echo $member['member_email']; ?></a></p>
                <?php endif; ?>
                
                <?php if($member['member_phone']): ?>
                  <p><strong>Phone:</strong><br>
                  <a href="tel:<?php echo $member['member_phone']; ?>"><?php echo $member['member_phone']; ?></a></p>
                <?php endif; ?>
                
                <div class="social-links mt-3">
                  <?php if($member['member_social_linkedin']): ?>
                    <a href="<?php echo $member['member_social_linkedin']; ?>" target="_blank" title="LinkedIn">
                      <i class="fab fa-linkedin-in"></i>
                    </a>
                  <?php endif; ?>
                  
                  <?php if($member['member_social_twitter']): ?>
                    <a href="<?php echo $member['member_social_twitter']; ?>" target="_blank" title="Twitter">
                      <i class="fab fa-twitter"></i>
                    </a>
                  <?php endif; ?>
                  
                  <?php if($member['member_social_instagram']): ?>
                    <a href="<?php echo $member['member_social_instagram']; ?>" target="_blank" title="Instagram">
                      <i class="fab fa-instagram"></i>
                    </a>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          </div>
          
          <div class="text-center mt-4">
            <a href="about.php" class="back-btn">
              <i class="fas fa-arrow-left"></i> Back to Team
            </a>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php NatureBlog::site_footer(); ?>
