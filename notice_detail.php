<?php
include 'database.php';
session_start();
$is_admin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';


// 1. Get the Notice ID
if (!isset($_GET['id'])) {
    header("Location: landing_page.php");
    exit();
}
$notice_id = (int)$_GET['id'];

// 2. Fetch Notice - Ensuring 'details' column is selected
$query = "SELECT * FROM notices WHERE notice_id = '$notice_id'";
$result = mysqli_query($conn, $query);
$notice = mysqli_fetch_assoc($result);

if (!$notice) { die("Notice not found."); }

// 3. Fetch Comments
$comment_query = "SELECT c.*, u.username FROM comments c 
                  JOIN users u ON c.user_id = u.user_id 
                  WHERE c.notice_id = '$notice_id' 
                  ORDER BY c.created_at DESC";
$comments_result = mysqli_query($conn, $comment_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($notice['title']) ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --bg-gradient: linear-gradient(135deg, #dcf8c6 0%, #f0f2f5 100%);
            --glass-bg: rgba(255, 255, 255, 0.65);
            --glass-sidebar: rgba(62, 98, 72, 0.85);
            --glass-border: 1px solid rgba(255, 255, 255, 0.5);
            --text-main: #111b21; --accent: #3e6248;
            --backdrop: blur(12px); --shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.15);
        }
        body.dark-mode {
            --bg-gradient: linear-gradient(135deg, #0b141a 0%, #202c33 100%);
            --glass-bg: rgba(32, 44, 51, 0.75);
            --glass-sidebar: rgba(17, 27, 33, 0.9);
            --text-main: #e9edef;
        }
        body { margin: 0; font-family: 'Segoe UI', sans-serif; background: var(--bg-gradient); background-attachment: fixed; color: var(--text-main); display: flex; min-height: 100vh; }
        
        .sidebar { width: 280px; background: var(--glass-sidebar); backdrop-filter: var(--backdrop); color: white; display: flex; flex-direction: column; padding: 40px 0; position: fixed; height: 100vh; z-index: 100; }
        .main-content { margin-left: 280px; padding: 40px; width: 100%; display: flex; justify-content: center; }
        .container { max-width: 900px; width: 100%; }
        
        .card { background: var(--glass-bg); backdrop-filter: var(--backdrop); border: var(--glass-border); padding: 40px; border-radius: 24px; box-shadow: var(--shadow); margin-bottom: 30px; }
        .tag { background: var(--accent); color: white; padding: 6px 15px; border-radius: 20px; font-size: 0.8em; font-weight: bold; text-transform: uppercase; }
        
        .comment-box { background: rgba(255,255,255,0.4); border-radius: 15px; padding: 15px; margin-bottom: 15px; border-left: 4px solid var(--accent); }
        textarea { width: 100%; padding: 15px; border-radius: 12px; border: var(--glass-border); background: rgba(255,255,255,0.5); margin-bottom: 15px; resize: vertical; box-sizing: border-box; color: var(--text-main); }
        .btn-comment { background: var(--accent); color: white; border: none; padding: 12px 25px; border-radius: 8px; font-weight: bold; cursor: pointer; float: right; transition: 0.3s; }
        .btn-comment:hover { opacity: 0.8; transform: translateY(-2px); }
        .menu-item { padding: 15px 30px; color: white; text-decoration: none; display: flex; align-items: center; gap: 15px; }
        .menu-item:hover { background: rgba(255,255,255,0.1); }
    </style>
</head>
<body class="<?= (isset($_COOKIE['theme']) && $_COOKIE['theme'] == 'dark') ? 'dark-mode' : '' ?>">

    <div class="sidebar">
        <div style="padding: 0 30px; font-weight: bold; font-size: 1.2em; margin-bottom: 30px;">CNBS Portal</div>
        <a href="landing_page.php" class="menu-item"><i class="fas fa-arrow-left"></i> Back to Board</a>
    </div>

    <div class="main-content">
        <div class="container">
<div class="card">
<?php if ($is_admin): ?>

<form action="update_notice_process.php" method="POST">
    <input type="hidden" name="notice_id" value="<?= $notice['notice_id'] ?>">

    <label style="font-weight:600;">Category</label><br>
    <input type="text" name="category"
           value="<?= htmlspecialchars($notice['category']) ?>"
           style="width:100%; padding:12px; border-radius:10px; border:var(--glass-border); margin-bottom:15px;">

    <label style="font-weight:600;">Title</label><br>
    <input type="text" name="title"
           value="<?= htmlspecialchars($notice['title']) ?>"
           style="width:100%; padding:12px; border-radius:10px; border:var(--glass-border); margin-bottom:15px;"
           required>

    <label style="font-weight:600;">Priority</label><br>
    <select name="priority"
            style="width:100%; padding:12px; border-radius:10px; border:var(--glass-border); margin-bottom:15px;">
        <option value="Low" <?= $notice['priority']=='Low'?'selected':'' ?>>Low</option>
        <option value="Medium" <?= $notice['priority']=='Medium'?'selected':'' ?>>Medium</option>
        <option value="High" <?= $notice['priority']=='High'?'selected':'' ?>>High</option>
    </select>

    <label style="font-weight:600;">Message</label>
    <textarea name="details" rows="6"
              style="width:100%; padding:15px; border-radius:12px; border:var(--glass-border);">
        <?= htmlspecialchars($notice['details']) ?>
    </textarea>

    <button type="submit" class="btn-comment" style="margin-top:15px;">
        UPDATE NOTICE
    </button>
</form>

<?php else: ?>

    <span class="tag"><?= htmlspecialchars($notice['category'] ?? 'General') ?></span>
    <span style="opacity:0.6; font-size: 0.9em; margin-left: 10px;">
        Posted on <?= date('M d, Y', strtotime($notice['notice_date'])) ?>
    </span>

    <h1 style="margin-top: 15px; margin-bottom: 10px;">
        <?= htmlspecialchars($notice['title']) ?>
    </h1>

    <hr style="border: 0; border-top: 1px solid rgba(0,0,0,0.1); margin: 20px 0;">

    <div style="line-height: 1.8; font-size: 1.1em; white-space: pre-wrap;">
        <?= htmlspecialchars($notice['details']) ?>
    </div>

<?php endif; ?>
</div>


            <div style="margin-top: 40px;">
                <h3 style="margin-bottom: 20px;"><i class="fas fa-comments"></i> Resident Comments</h3>
                
                <?php if(isset($_SESSION['user_id'])): ?>
                <div class="card" style="padding: 25px; margin-bottom: 20px;">
                    <form action="post_comment.php" method="POST">
                        <input type="hidden" name="notice_id" value="<?= $notice_id ?>">
                        <textarea name="comment_text" rows="3" placeholder="Add a comment..." required></textarea>
                        <button type="submit" class="btn-comment">POST COMMENT</button>
                        <div style="clear: both;"></div>
                    </form>
                </div>
                <?php endif; ?>

                <div id="comments-list">
                    <?php if(mysqli_num_rows($comments_result) > 0): ?>
                        <?php while($c = mysqli_fetch_assoc($comments_result)): ?>
                            <div class="comment-box">
                                <strong>@<?= htmlspecialchars($c['username']) ?></strong>
                                <span style="font-size: 0.8em; opacity: 0.5; margin-left: 10px;"><?= date('H:i, M d', strtotime($c['created_at'])) ?></span>
                                <p style="margin: 10px 0 0 0; line-height: 1.5;"><?= nl2br(htmlspecialchars($c['comment_text'])) ?></p>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p style="text-align: center; opacity: 0.5;">No comments yet.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>