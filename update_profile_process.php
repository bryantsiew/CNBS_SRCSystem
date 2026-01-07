<?php
include 'database.php';
session_start();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_id = $_SESSION['user_id'];
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $unit = mysqli_real_escape_string($conn, $_POST['unit']);
    $current_pass = $_POST['current_pass'];
    $new_pass = $_POST['new_pass'];

    // 1. Verify identity first (Password Check)
    $res = mysqli_query($conn, "SELECT password FROM users WHERE user_id = '$user_id'");
    $user = mysqli_fetch_assoc($res);

    if (password_verify($current_pass, $user['password'])) {
        
        // --- START PROFILE PICTURE LOGIC ---
        $image_update_sql = "";
        if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] == 0) {
            $target_dir = "uploads/profile_pics/";
            
            // Create folder if it doesn't exist
            if (!is_dir($target_dir)) {
                mkdir($target_dir, 0777, true);
            }

            $file_ext = strtolower(pathinfo($_FILES["profile_image"]["name"], PATHINFO_EXTENSION));
            $new_filename = "user_" . $user_id . "_" . time() . "." . $file_ext;
            $target_file = $target_dir . $new_filename;

            // Simple validation
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            if (in_array($file_ext, $allowed)) {
                if (move_uploaded_file($_FILES["profile_image"]["tmp_name"], $target_file)) {
                    // Prepare SQL fragment to update the image column
                    $image_update_sql = ", profile_pic = '$new_filename'";
                }
            }
        }
        // --- END PROFILE PICTURE LOGIC ---

        // 2. Update basic info + profile picture if uploaded
        $sql = "UPDATE users 
        SET username='$username',
            unit_block='$unit'
            $image_update_sql
        WHERE user_id='$user_id'";

        mysqli_query($conn, $sql);


        // 3. Update password if a new one was provided
        if (!empty($new_pass)) {
            $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
            mysqli_query($conn, "UPDATE users SET password='$hashed' WHERE user_id='$user_id'");
        }

        header("Location: edit_profile.php?status=success");
        exit();
    } else {
        header("Location: edit_profile.php?status=wrong_pass");
        exit();
    }
}