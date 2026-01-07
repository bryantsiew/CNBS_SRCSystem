<?php
include 'database.php';
session_start();

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_SESSION['user_id'])) {
    $notice_id = (int)$_POST['notice_id'];
    $user_id = $_SESSION['user_id'];
    $comment_text = mysqli_real_escape_string($conn, $_POST['comment_text']);

    if (!empty($comment_text)) {
        $sql = "INSERT INTO comments (notice_id, user_id, comment_text) VALUES ('$notice_id', '$user_id', '$comment_text')";
        
        if (mysqli_query($conn, $sql)) {
            // Redirect back to the specific notice detail page
            header("Location: notice_detail.php?id=" . $notice_id);
            exit();
        } else {
            echo "Error: " . mysqli_error($conn);
        }
    }
} else {
    header("Location: landing_page.php");
    exit();
}
?>



