<?php
include 'database.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id   = $_SESSION['user_id'];
$notice_id = isset($_GET['notice_id']) ? (int)$_GET['notice_id'] : 0;

if ($notice_id <= 0) {
    header("Location: landing_page.php");
    exit();
}

/* Check if already bookmarked */
$check = mysqli_query($conn, "
    SELECT * FROM bookmarks 
    WHERE user_id = $user_id AND notice_id = $notice_id
");

if (mysqli_num_rows($check) > 0) {
    // Remove bookmark (toggle OFF)
    mysqli_query($conn, "
        DELETE FROM bookmarks 
        WHERE user_id = $user_id AND notice_id = $notice_id
    ");
} else {
    // Add bookmark (toggle ON)
    mysqli_query($conn, "
        INSERT INTO bookmarks (user_id, notice_id, created_at)
        VALUES ($user_id, $notice_id, NOW())
    ");
}

/* Go back to previous page */
header("Location: " . $_SERVER['HTTP_REFERER']);
exit();
