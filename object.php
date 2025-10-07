<?php 
class NatureBlog {

    public static function site_header($title = "Verdant Vibes") {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        echo '<!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>' . $title . '</title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
            <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
            <link rel="stylesheet" href="css/style.css">
            <style>
                .carousel-item { position: relative; height: 60vh; }
                .carousel-item img { object-fit: cover; height: 100%; width: 100%; }
                .carousel-caption {
                    bottom: 15%;
                    background-color: rgba(0,0,0,0.5);
                    padding: 2rem;
                    border-radius: 10px;
                }
                .carousel-caption h5 { font-size: 2rem; font-weight: bold; color: #fff; }
                .carousel-caption p { font-size: 1.1rem; color: #fff; }
                .carousel-control-prev-icon, .carousel-control-next-icon {
                    background-color: #28a745;
                    border-radius: 50%;
                }
            </style>
        </head>
        <body>';
    }

    public static function site_navbar() {
        $current_page = basename($_SERVER['PHP_SELF']);
        echo '<nav class="navbar navbar-expand-lg navbar-dark bg-success">
            <div class="container">
                <a class="navbar-brand" href="index.php">Verdant Vibes</a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="navbarNav">
                    <ul class="navbar-nav me-auto">
                        <li class="nav-item">
                            <a class="nav-link ' . ($current_page == 'index.php' ? 'active' : '') . '" href="index.php">Home</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link ' . ($current_page == 'category.php' ? 'active' : '') . '" href="category.php">Categories</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link ' . ($current_page == 'blog.php' ? 'active' : '') . '" href="blog.php">Blog</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link ' . ($current_page == 'about.php' ? 'active' : '') . '" href="about.php">About</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link ' . ($current_page == 'feedback.php' ? 'active' : '') . '" href="feedback.php">Feedback</a>
                        </li>
                    </ul>
                    
                    <div class="d-flex align-items-center">';
                    
        if (!empty($_SESSION['user'])) {
            $user = $_SESSION['user'];
            $profile_image = $user['user_image'] ?? 'images/default_user.png';
            // Normalize profile image path
            if (!empty($profile_image)) {
                if (!(strpos($profile_image, 'http') === 0
                    || strpos($profile_image, 'uploads/') === 0
                    || strpos($profile_image, 'images/') === 0)) {
                    $profile_image = 'uploads/' . $profile_image;
                }
            }

            echo '<div class="d-flex align-items-center me-3">
                    <img src="' . htmlspecialchars($profile_image) . '" alt="Profile" 
                         class="rounded-circle me-2" style="width: 40px; height: 40px; object-fit: cover;">
                    <span class="text-white">Welcome, ' . htmlspecialchars($user['first_name']) . '</span>
                  </div>';
            
            if ($user['role_id'] == 1) {
                echo '<a href="admin_dashboard.php" class="btn btn-warning me-2">Admin Panel</a>';
            }
            
            echo '<a href="logout.php" class="btn btn-light">Logout</a>';
        } else {
            // Hide auth buttons on certain pages if desired; by default show when not logged in
            echo '<a href="signup.php" class="btn btn-outline-light me-2">Sign Up</a>
                  <a href="login.php" class="btn btn-light">Login</a>';
        }
        
        echo '</div>
            </div>
        </div>
        </nav>';
    }

    public static function site_slider() {
        ?>
        <div id="carouselExample" class="carousel slide carousel-fade" data-bs-ride="carousel">
            <div class="carousel-inner">
                <div class="carousel-item active">
                    <img src="images/slider1.jpeg" class="d-block w-100" alt="Nature Slide">
                    <div class="carousel-caption d-none d-md-block">
                        <h5>Nature is the key to life</h5>
                        <p><a href="category.php" class="btn btn-primary">View Posts</a></p>
                    </div>
                </div>
                <div class="carousel-item">
                    <img src="images/slider2.jpeg" class="d-block w-100" alt="Adventure Slide">
                    <div class="carousel-caption d-none d-md-block">
                        <h5>Adventure Awaits</h5>
                        <p><a href="travel_categorie.php" class="btn btn-primary">View Posts</a></p>
                    </div>
                </div>
                <div class="carousel-item">
                    <img src="images/slider3.jpeg" class="d-block w-100" alt="Sustainability Slide">
                    <div class="carousel-caption d-none d-md-block">
                        <h5>Live Sustainably</h5>
                        <p><a href="category.php" class="btn btn-primary">View Posts</a></p>
                    </div>
                </div>
            </div>
            <button class="carousel-control-prev" type="button" data-bs-target="#carouselExample" data-bs-slide="prev">
                <span class="carousel-control-prev-icon"></span>
            </button>
            <button class="carousel-control-next" type="button" data-bs-target="#carouselExample" data-bs-slide="next">
                <span class="carousel-control-next-icon"></span>
            </button>
        </div>
        <?php
    }

    public static function category_cards() {
        ?>
        <section class="container my-4">
            <h3 class="mb-3">Categories</h3>
            <div class="row text-center">
                <div class="col-md-4">
                    <div class="card">
                        <img src="images/card.jpg" class="card-img-top" alt="Nature Category">
                        <div class="card-body">
                            <h5 class="card-title">Nature</h5>
                            <p class="card-text">Explore the beauty of nature with insightful posts and guides.</p>
                            <a href="category.php" class="btn btn-outline-success">View Posts</a>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card">
                        <img src="images/card2.jpeg" class="card-img-top" alt="Travel Category">
                        <div class="card-body">
                            <h5 class="card-title">Travel</h5>
                            <p class="card-text">Join us in discovering new travel destinations and adventure tips.</p>
                            <a href="travel_categorie.php" class="btn btn-outline-success">Explore More</a>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card">
                        <img src="images/card4.jpg" class="card-img-top" alt="Food Category">
                        <div class="card-body">
                            <h5 class="card-title">Green Food</h5>
                            <p class="card-text">Learn about sustainable and eco-friendly food choices.</p>
                            <a href="green_food_categories.php" class="btn btn-outline-success">Discover Recipes</a>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <?php
    }

    public static function site_footer() {
        global $database_connection;
        // Ensure database connection exists (avoid null in mysqli_query)
        if (!isset($database_connection) || !($database_connection instanceof mysqli)) {
            if (file_exists(__DIR__ . '/database_connection.php')) {
                @require_once(__DIR__ . '/database_connection.php');
            } elseif (file_exists('database_connection.php')) {
                @require_once('database_connection.php');
            }
        }
        $hasDb = isset($database_connection) && ($database_connection instanceof mysqli);
        
        // Pre-fill from session if available
        $footer_user_name = '';
        $footer_user_email = '';
        $footer_user_id = '';
        if (isset($_SESSION['user'])) {
            $footer_user_name = trim(($_SESSION['user']['first_name'] ?? '') . ' ' . ($_SESSION['user']['last_name'] ?? ''));
            $footer_user_email = $_SESSION['user']['email'] ?? '';
            $footer_user_id = $_SESSION['user']['user_id'] ?? '';
        }

        // Fetch footer settings
        $footer_settings = [];
        $settings_query = "SELECT setting_key, setting_value FROM footer_settings WHERE is_active = 'Active'";
        if ($hasDb) {
            $settings_result = mysqli_query($database_connection, $settings_query);
            if ($settings_result) {
                while ($row = mysqli_fetch_assoc($settings_result)) {
                    $footer_settings[$row['setting_key']] = $row['setting_value'];
                }
            }
        }

        // Fetch social links
        $social_links = [];
        $social_query = "SELECT platform, url, icon_class FROM social_links WHERE is_active = 'Active' ORDER BY display_order ASC";
        if ($hasDb) {
            $social_result = mysqli_query($database_connection, $social_query);
            if ($social_result) {
                while ($row = mysqli_fetch_assoc($social_result)) {
                    $social_links[] = $row;
                }
            }
        }

        // Fetch subscription settings
        $subscription_settings = [];
        $sub_query = "SELECT * FROM subscription_settings WHERE setting_id = 1 AND is_active = 'Active'";
        if ($hasDb) {
            $sub_result = mysqli_query($database_connection, $sub_query);
            if ($sub_result && mysqli_num_rows($sub_result) > 0) {
                $subscription_settings = mysqli_fetch_assoc($sub_result);
            }
        }


        // Build social links HTML (only when a real link exists)
        $social_links_html = '';
        foreach ($social_links as $link) {
            $url = trim((string)($link['url'] ?? ''));
            if ($url === '' || $url === '#') { continue; }
            $social_links_html .= '<a href="' . htmlspecialchars($url) . '" class="text-white me-3" target="_blank"><i class="' . htmlspecialchars($link['icon_class']) . '"></i></a>';
        }

        // Get company info with fallbacks
        $company_name = $footer_settings['company_name'] ?? 'Verdant Vibes';
        $company_description = $footer_settings['company_description'] ?? 'Nature, Travel, and Green Living.';
        $copyright_text = $footer_settings['copyright_text'] ?? 'Verdant Vibes';

        // Build subscription form if enabled
        $subscription_form_html = '';
        if (!empty($subscription_settings)) {
            $form_title = $subscription_settings['form_title'] ?? 'Subscribe to our Newsletter';
            $form_description = $subscription_settings['form_description'] ?? '';
            $button_text = $subscription_settings['button_text'] ?? 'Subscribe';
            
            $subscription_form_html = '
                <h5 class="mb-3 footer-heading">' . htmlspecialchars($form_title) . '</h5>
                ' . (!empty($form_description) ? '<p class="mb-3 text-white-50">' . htmlspecialchars($form_description) . '</p>' : '') . '
                <form action="submit_subscription.php" method="post" class="newsletter-form">
                    ' . (!empty($footer_user_id) ? '<input type="hidden" name="user_id" value="' . htmlspecialchars($footer_user_id) . '">' : '') . '
                    <div class="mb-2">
                        <input type="email" class="form-control form-control-sm" placeholder="Email" name="subscriber_email" value="' . htmlspecialchars($footer_user_email) . '" required>
                    </div>
                    <div class="mb-2">
                        <input type="text" class="form-control form-control-sm" placeholder="Contact (optional)" name="contact_phone" value="">
                    </div>
                    <div class="d-grid">
                        <button class="btn btn-subscribe btn-sm" type="submit">' . htmlspecialchars($button_text) . '</button>
                    </div>
                </form>';
        } else {
            // Fallback to feedback form
            $subscription_form_html = '
                <h5 class="mb-3">Ask a Question</h5>
                <form action="submit_feedback.php" method="post">
                    ' . (!empty($footer_user_id) ? '<input type="hidden" name="user_id" value="' . htmlspecialchars($footer_user_id) . '">' : '') . '
                    <div class="mb-2">
                        <input type="text" class="form-control form-control-sm" placeholder="Your Name" name="user_name" value="' . htmlspecialchars($footer_user_name) . '" ' . (!empty($footer_user_name) ? 'readonly' : '') . ' required>
                    </div>
                    <div class="mb-2">
                        <input type="email" class="form-control form-control-sm" placeholder="Email" name="user_email" value="' . htmlspecialchars($footer_user_email) . '" ' . (!empty($footer_user_email) ? 'readonly' : '') . ' required>
                    </div>
                    <div class="mb-2">
                        <select class="form-control form-control-sm" name="subject" required>
                            <option value="" disabled selected>Select a subject</option>
                            <option>General Inquiry</option>
                            <option>Bug Report</option>
                            <option>Sign up Issue </option>
                            <option>login Issue </option>
                            <option>Feature Request</option>
                            <option>Content Suggestion</option>
                            <option>Other</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <textarea class="form-control form-control-sm" rows="2" placeholder="Your question..." name="feedback" required></textarea>
                    </div>
                    <div class="d-grid">
                        <button class="btn btn-light btn-sm" type="submit">Send</button>
                    </div>
                </form>';
        }

        echo '<footer class="bg-success text-white mt-5 site-footer">
            <div class="container py-5">
                <div class="row">
                    <div class="col-md-4 mb-4 mb-md-0">
                        <h5 class="mb-3 footer-heading">' . htmlspecialchars($company_name) . '</h5>
                        <p class="mb-2">' . htmlspecialchars($company_description) . '</p>
                        <div>
                            ' . $social_links_html . '
                        </div>
                    </div>
                    <div class="col-md-4 mb-4 mb-md-0">
                        <h5 class="mb-3 footer-heading">Menu</h5>
                        <ul class="list-unstyled">
                            <li class="mb-2"><a class="text-white text-decoration-none" href="index.php">Home</a></li>
                            <li class="mb-2"><a class="text-white text-decoration-none" href="blog.php">Blog</a></li>
                            <li class="mb-2"><a class="text-white text-decoration-none" href="about.php">About</a></li>
                            <li><a class="text-white text-decoration-none" href="feedback.php">Feedback</a></li>
                        </ul>
                    </div>
                    <div class="col-md-4">
                        ' . $subscription_form_html . '
                        <div class="mt-4">
                            <h5 class="mb-3 footer-heading">Q/A</h5>
                            <div class="accordion" id="footerFaq">
                                <div class="accordion-item bg-transparent border-light footer-qa-item">
                                    <h2 class="accordion-header" id="q1">
                                        <button class="accordion-button collapsed bg-transparent text-white footer-qa-btn" type="button" data-bs-toggle="collapse" data-bs-target="#a1" aria-expanded="false" aria-controls="a1">
                                            How do I subscribe?
                                        </button>
                                    </h2>
                                    <div id="a1" class="accordion-collapse collapse" aria-labelledby="q1" data-bs-parent="#footerFaq">
                                        <div class="accordion-body text-white-50 footer-qa-body">
                                            Enter your email in the form above and click Subscribe. You can unsubscribe anytime.
                                        </div>
                                    </div>
                                </div>
                                <div class="accordion-item bg-transparent border-light mt-2 footer-qa-item">
                                    <h2 class="accordion-header" id="q2">
                                        <button class="accordion-button collapsed bg-transparent text-white footer-qa-btn" type="button" data-bs-toggle="collapse" data-bs-target="#a2" aria-expanded="false" aria-controls="a2">
                                            How can I contact support?
                                        </button>
                                    </h2>
                                    <div id="a2" class="accordion-collapse collapse" aria-labelledby="q2" data-bs-parent="#footerFaq">
                                        <div class="accordion-body text-white-50 footer-qa-body">
                                            Use the Ask a Question form or email us using the contact details in the About page.
                                        </div>
                                    </div>
                                </div>
                                <div class="accordion-item bg-transparent border-light mt-2 footer-qa-item">
                                    <h2 class="accordion-header" id="q3">
                                        <button class="accordion-button collapsed bg-transparent text-white footer-qa-btn" type="button" data-bs-toggle="collapse" data-bs-target="#a3" aria-expanded="false" aria-controls="a3">
                                            How do I follow blogs and posts?
                                        </button>
                                    </h2>
                                    <div id="a3" class="accordion-collapse collapse" aria-labelledby="q3" data-bs-parent="#footerFaq">
                                        <div class="accordion-body text-white-50 footer-qa-body">
                                            Open a blog or post and click the Follow button to get updates.
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <hr class="border-light my-4">
                <div class="text-center small footer-copy">&copy; ' . date('Y') . ' ' . htmlspecialchars($copyright_text) . '</div>
            </div>
        </footer>
        <style>
        .site-footer { background-color: #198754; }
        .site-footer .footer-heading { font-weight: 700; font-size: 1.125rem; margin: 8px 0 12px 0; }
        .site-footer p, .site-footer .text-white-50 { color: rgba(255,255,255,0.8) !important; }
        .site-footer a { color: #ffffff; }
        .site-footer a:hover { color: #e6f4ea; }

        /* Newsletter form spacing */
        .site-footer .newsletter-form .mb-2 { margin-bottom: 10px; }
        .site-footer .btn-subscribe { background: #e6f4ea; color: #0f6b36; border: 1px solid #cfe8d8; }
        .site-footer .btn-subscribe:hover { background: #ffffff; color: #0f6b36; border-color: #b9ddc9; }

        /* Accordion/Q&A styling */
        .site-footer .footer-qa-item { border: 1px solid rgba(255,255,255,0.25); border-radius: 8px; overflow: hidden; }
        .site-footer .footer-qa-item + .footer-qa-item { margin-top: 10px; }
        .site-footer .footer-qa-btn { color: #ffffff; background-color: rgba(0,0,0,0.05); }
        .site-footer .footer-qa-btn:not(.collapsed) { background-color: #006b2f; color: #ffffff; }
        .site-footer .footer-qa-btn:hover { background-color: #0a7f3b; color: #ffffff; }
        .site-footer .footer-qa-body { background-color: rgba(0,0,0,0.05); transition: all 0.25s ease; }

        /* Footer bottom copy */
        .site-footer .footer-copy { color: rgba(255,255,255,0.75); }

        /* Responsive improvements */
        @media (max-width: 767.98px) {
            .site-footer .col-md-4 { margin-bottom: 20px; }
            .site-footer .newsletter-form .d-grid { display: block !important; }
            .site-footer .newsletter-form input[type="email"],
            .site-footer .newsletter-form input[type="text"],
            .site-footer .newsletter-form button { width: 100%; }
        }
        </style>
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
        </body>
        </html>';
    }
}
?>
