<?php
session_start();
require_once("database_connection.php");
require_once("object.php");
NatureBlog::site_header(); 
NatureBlog::site_navbar();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Login</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        body {
            margin: 0;
            padding: 0;
            font-family: sans-serif;
            background-color: rgba(7, 146, 83, 0.85);
        }
        .login-container {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 60px 20px;
        }
        .login-form {
            max-width: 400px;
            padding: 20px;
            border: 1px solid #ccc;
            border-radius: 10px;
            background: #f9f9f9;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        .login-form h2 {
            text-align: center;
            margin-bottom: 20px;
        }
        .login-form input[type="email"],
        .login-form input[type="password"] {
            width: 100%;
            padding: 10px;
            margin: 8px 0;
            border: 1px solid #ccc;
            border-radius: 5px;
        }
        .login-form button {
            width: 100%;
            padding: 10px;
            background: #007bff;
            color: white;
            border: none;
            border-radius: 5px;
            margin-top: 10px;
        }
        .login-form label {
            display: flex;
            align-items: center;
            font-size: 14px;
        }
        .login-form input[type="checkbox"] {
            margin-right: 8px;
        }
        .login-image {
            margin-left: 40px;
        }
        .login-image img {
            width: 350px;
            border-radius: 10px;
        }
        .signup-link {
            text-align: center;
            margin-top: 15px;
            font-size: 14px;
        }
        .signup-link a {
            color: #007bff;
            text-decoration: none;
        }
    </style>
</head>
<body>

<div class="login-container">
    <form class="login-form" method="post" action="check_login.php">  <!-- Yeh method or action lagana zaroori -->
        <h2>Login to Your Account</h2>
        <?php
        if (isset($_GET['msg'])) {
    $color = isset($_GET['color']) ? $_GET['color'] : 'black';
    echo "<div style='padding:10px; background:$color; color:white; text-align:center;'>
            {$_GET['msg']}
          </div>";
}
?>
        

        <input type="email" name="email" placeholder="Email Address" required>
        <input type="password" name="password" placeholder="Password" required>
        <label><input type="checkbox"> Remember Me</label>
        <button type="submit">Login</button>
        <div class="signup-link">
            Don’t have an account? <a href="signup.php">Sign up here</a>
        </div>
    </form>
</div>

</body>
</html>
