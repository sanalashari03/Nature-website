<?php
session_start();
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';
require 'PHPMailer/src/Exception.php';
require("fpdf/fpdf.php");
require_once("database_connection.php");
require_once("object.php");

NatureBlog::site_header("Sign Up | Verdant Vibes");
NatureBlog::site_navbar();

if (isset($_POST['signup'])) {
    $errors = [];

    // Sanitize & assign
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $gender = $_POST['gender'];
    $dob = $_POST['date_of_birth'];
    $address = trim($_POST['address']);
    $image_name = $_FILES['user_image']['name'];
    $image_tmp = $_FILES['user_image']['tmp_name'];

    // Server-side validation
    if (empty($first_name) || !preg_match("/^[A-Za-z\s]{2,30}$/", $first_name)) {
        $errors[] = "Invalid first name.";
    }

    if (empty($last_name) || !preg_match("/^[A-Za-z\s]{2,30}$/", $last_name)) {
        $errors[] = "Invalid last name.";
    }

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email address.";
    }

    if (empty($password) || strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters.";
    }

    if (empty($gender) || !in_array($gender, ["Male", "Female"])) {
        $errors[] = "Please select a valid gender.";
    }

    if (empty($dob) || strtotime($dob) > time()) {
        $errors[] = "Invalid date of birth.";
    }

    if (empty($address)) {
        $errors[] = "Address is required.";
    }

    if (empty($image_name)) {
        $errors[] = "Please upload an image.";
    }

    // Stop and show errors if validation fails
    if (!empty($errors)) {
        echo "<div style='color:red;'><ul>";
        foreach ($errors as $error) {
            echo "<li>" . htmlspecialchars($error) . "</li>";
        }
        echo "</ul></div>";
    } else {
        // Hash password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Upload image
        $upload_dir = "uploads/";
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $image_path = $upload_dir . time() . "_" . basename($image_name);

        if (move_uploaded_file($image_tmp, $image_path)) {
            // Save to DB
            $query = "INSERT INTO user (role_id,first_name, last_name, email, password, gender, date_of_birth, address, user_image)
                      VALUES (2,'$first_name', '$last_name', '$email', '$hashed_password', '$gender', '$dob', '$address', '$image_path')";

            if (mysqli_query($database_connection, $query)) {
                //Generate PDF
                $pdf = new FPDF();
                $pdf->AddPage();
                $pdf->SetFont('Arial','B',16);
                $pdf->Cell(0,10,'User Registration Details',0,1,'C');
                $pdf->Ln(10);
                $pdf->SetFont('Arial','',12);
                $pdf->Cell(50,10,'First Name:',0,0);
                $pdf->Cell(0,10,$first_name,0,1);
                $pdf->Cell(50,10,'Last Name:',0,0);
                $pdf->Cell(0,10,$last_name,0,1);
                $pdf->Cell(50,10,'Email:',0,0);
                $pdf->Cell(0,10,$email,0,1);
                $pdf->Cell(50,10,'Gender:',0,0);
                $pdf->Cell(0,10,$gender,0,1);
                $pdf->Cell(50,10,'Address:',0,0);
                $pdf->Cell(0,10,$address,0,1);
                $pdf->Cell(50,10,'Date of Birth:',0,0);
                $pdf->Cell(0,10,$dob,0,1);

                // $pdf_path = 'pdf_files/user_' . time() . '.pdf';
                $safe_name = preg_replace("/[^A-Za-z0-9]/", "_", $first_name . "_" . $last_name);
                $pdf_path = 'pdf_files/' . $safe_name . '_' . time() . '.pdf';
                $pdf->Output('F', $pdf_path);

                // Send Email
                $mail = new PHPMailer();
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com';
                $mail->Port = 587;
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->SMTPAuth = true;
                $mail->Username = 'pricesana663@gmail.com'; // Use env variable in production
                $mail->Password = 'vfdhuoabyuyuytxc'; // Never hardcode passwords
                $mail->setFrom('pricesana663@gmail.com', 'Admin');
                $mail->addAddress($email);
                $mail->Subject = 'User Registration Successful';
                $mail->isHTML(true);
                $mail->Body = "<p style='color:yellow;background-color:black;'>Thank you for registeration !</p>";
                $mail->addAttachment($pdf_path);

                if ($mail->send()) {
                    echo "Message sent!";
                } else {
                    echo "Mailer Error: " . $mail->ErrorInfo;
                }

                header("Location: login.php?msg=Account registered successfully!&color=green");
                exit;
            } else {
                echo "Database Error: " . mysqli_error($database_connection);
            }
        } else {
            echo "Image upload failed!";
        }
    }
}
?>




 <!-- <!DOCTYPE html>
<html>
<head>
    <title>Sign Up | Verdant Vibes</title> -->
    <style>

        body {
     background-color: rgba(7, 146, 83, 0.85);
}
    </style>

    <script>
    function validation() {
        var flag = true;

        var first_name = document.getElementById("first_name").value.trim();
        var last_name = document.getElementById("last_name").value.trim();
        var email = document.getElementById("email").value.trim();
        var password = document.getElementById("password").value.trim();
        var gender = document.getElementById("gender").value;
        var dob = document.getElementById("dob").value;
        var user_image = document.getElementById("user_image").value;

        var fn_msg = document.getElementById("first_name_msg");
        var ln_msg = document.getElementById("last_name_msg");
        var email_msg = document.getElementById("email_msg");
        var pass_msg = document.getElementById("password_msg");
        var gender_msg = document.getElementById("gender_msg");
        var dob_msg = document.getElementById("dob_msg");
        var img_msg = document.getElementById("user_image_msg");

        var name_pattern = /^[A-Za-z\s]{2,30}$/;
        var email_pattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

        if (first_name === "") {
            fn_msg.innerHTML = "First Name is required";
            flag = false;
        } else if (!name_pattern.test(first_name)) {
            fn_msg.innerHTML = "Only alphabets allowed (2-30 characters)";
            flag = false;
        } else {
            fn_msg.innerHTML = "";
        }

        if (last_name === "") {
            ln_msg.innerHTML = "Last Name is required";
            flag = false;
        } else if (!name_pattern.test(last_name)) {
            ln_msg.innerHTML = "Only alphabets allowed (2-30 characters)";
            flag = false;
        } else {
            ln_msg.innerHTML = "";
        }

        if (email === "") {
            email_msg.innerHTML = "Email is required";
            flag = false;
        } else if (!email_pattern.test(email)) {
            email_msg.innerHTML = "Invalid Email Format";
            flag = false;
        } else {
            email_msg.innerHTML = "";
        }

        if (password === "") {
            pass_msg.innerHTML = "Password is required";
            flag = false;
        } else if (password.length < 6) {
            pass_msg.innerHTML = "Password must be at least 6 characters";
            flag = false;
        } else {
            pass_msg.innerHTML = "";
        }

        if (gender === "") {
            gender_msg.innerHTML = "Select a gender";
            flag = false;
        } else {
            gender_msg.innerHTML = "";
        }

        if (dob === "") {
            dob_msg.innerHTML = "Date of Birth is required";
            flag = false;
        } else {
            var selectedDate = new Date(dob);
            var today = new Date();
            if (selectedDate > today) {
                dob_msg.innerHTML = "Future dates not allowed";
                flag = false;
            } else {
                dob_msg.innerHTML = "";
            }
        }

        if (user_image === "") {
            img_msg.innerHTML = "Please upload an image";
            flag = false;
        } else {
            img_msg.innerHTML = "";
        }

        return flag;
    }
    </script>
</head>
<body>
    <div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <form class="signup-form p-4 shadow rounded bg-light" method="POST" action="" enctype="multipart/form-data" onsubmit="return validation()">
                <h2 class="text-center mb-4">Create Account</h2>

                <div class="mb-3">
                    <input type="text" id="first_name" name="first_name" class="form-control" placeholder="First Name">
                    <span id="first_name_msg" class="text-danger small"></span>
                </div>

                <div class="mb-3">
                    <input type="text" id="last_name" name="last_name" class="form-control" placeholder="Last Name" >
                    <span id="last_name_msg" class="text-danger small"></span>
                </div>

                <div class="mb-3">
                    <input type="email" id="email" name="email" class="form-control" placeholder="Email Address">
                    <span id="email_msg" class="text-danger small"></span>
                </div>

                <div class="mb-3">
                    <input type="password" id="password" name="password" class="form-control" placeholder="Password" >
                    <span id="password_msg" class="text-danger small"></span>
                </div>

                <div class="mb-3">
                    <select id="gender" name="gender" class="form-select">
                        <option value="">Select Gender</option>
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                    </select>
                    <span id="gender_msg" class="text-danger small"></span>
                </div>

                <div class="mb-3">
                    <input type="date" id="dob" name="date_of_birth" class="form-control" >
                    <span id="dob_msg" class="text-danger small"></span>
                </div>

                <div class="mb-3">
                    <input type="text" id="address" name="address" class="form-control" placeholder="Hometown">
                </div>

                <div class="mb-3">
                    <input type="file" id="user_image" name="user_image" class="form-control" accept="image/*">
                    <span id="user_image_msg" class="text-danger small"></span>
                </div>

                <button type="submit" name="signup" class="btn btn-success w-100">Sign Up</button>
            </form>
        </div>
    </div>
</div>

</body>
</html>
