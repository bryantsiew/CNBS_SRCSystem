<?php
include 'database.php';
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: landing_page.php");
    exit();
}

$notice_id = intval($_POST['notice_id']);
$title = mysqli_real_escape_string($conn, $_POST['title']);
$details = mysqli_real_escape_string($conn, $_POST['details']);
$category = mysqli_real_escape_string($conn, $_POST['category']);
$priority = mysqli_real_escape_string($conn, $_POST['priority']);

mysqli_query($conn, "
    UPDATE notices 
    SET title='$title',
        details='$details',
        category='$category',
        priority='$priority'
    WHERE notice_id=$notice_id
");

header("Location: notice_detail.php?id=$notice_id");
exit();
