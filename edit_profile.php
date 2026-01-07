<?php
session_start();
include 'database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$query = "SELECT * FROM users WHERE user_id = '$user_id'";
$result = mysqli_query($conn, $query);
$user = mysqli_fetch_assoc($result);

// Logic for Profile Picture or Initial
$profile_pic = $user['profile_pic']; // Assuming column name is profile_pic
$u_name = htmlspecialchars($user['name'] ?? 'User');
$initial = strtoupper(substr($u_name, 0, 1));

$back_link = (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') ? 'admin_post.php' : 'landing_page.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Profile - CNBS</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --bg-body: #f0f2f5; --bg-sidebar: #3e6248; --bg-header: #ffffff;
            --bg-card: #ffffff; --text-main: #111b21; --text-muted: #667781;
            --accent: #3e6248; --border: #e9edef; --input-bg: #f0f2f5;
        }
        body.dark-mode {
            --bg-body: #111b21; --bg-sidebar: #202c33; --bg-header: #202c33;
            --bg-card: #111b21; --text-main: #e9edef; --text-muted: #8696a0;
            --border: #222d34; --input-bg: #2a3942;
        }
        body { margin: 0; font-family: 'Segoe UI', sans-serif; background: var(--bg-body); color: var(--text-main); display: flex; transition: 0.3s; }
        .sidebar { width: 280px; background: var(--bg-sidebar); color: white; height: 100vh; position: fixed; display: flex; flex-direction: column; }
        .main-content { margin-left: 280px; width: 100%; min-height: 100vh; }
        .header { background: var(--bg-header); padding: 20px 40px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border); }
        .card { background: var(--bg-card); margin: 40px; padding: 40px; border-radius: 16px; border: 1px solid var(--border); max-width: 800px; }
        
        /* Profile Image Styles */
        .profile-avatar { width: 100px; height: 100px; border-radius: 50%; background: var(--accent); color: white; display: flex; align-items: center; justify-content: center; font-size: 40px; font-weight: bold; margin-bottom: 20px; overflow: hidden; border: 3px solid var(--border); }
        .profile-avatar img { width: 100%; height: 100%; object-fit: cover; }
        
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; }
        label { display: block; margin-bottom: 8px; font-weight: 600; font-size: 0.9em; color: var(--text-muted); }
        input, select { width: 100%; padding: 12px; border-radius: 8px; border: 1px solid var(--border); background: var(--input-bg); color: var(--text-main); box-sizing: border-box; }
        .btn { background: var(--accent); color: white; border: none; padding: 14px 28px; border-radius: 8px; font-weight: bold; cursor: pointer; margin-top: 20px; }
        .menu-item { padding: 15px 30px; color: rgba(255,255,255,0.7); text-decoration: none; display: flex; align-items: center; gap: 15px; }
        .menu-item.active { background: rgba(255,255,255,0.1); color: white; border-left: 4px solid white; }
    </style>
</head>
<body class="<?= (isset($_COOKIE['theme']) && $_COOKIE['theme'] == 'dark') ? 'dark-mode' : '' ?>">

    <div class="sidebar">
        <div style="padding: 40px 30px; font-size: 1.5em; font-weight: bold;">CNBS</div>
        <a href="<?= $back_link ?>" class="menu-item"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
        <a href="#" class="menu-item active"><i class="fas fa-user-edit"></i> Edit Profile</a>
        <div style="flex:1"></div>
        <div class="menu-item" onclick="toggleTheme()" style="cursor:pointer;"><i class="fas fa-adjust"></i> Toggle Theme</div>
    </div>

    <div class="main-content">
        <div class="header">
            <h2>Profile Settings</h2>
        </div>

        <div class="card">
            <div id="profile-section">
                <form action="update_profile_process.php" method="POST" enctype="multipart/form-data">
                    
                    <div class="profile-avatar">
                        <?php if(!empty($profile_pic) && file_exists("uploads/profile_pics/".$profile_pic)): ?>
                            <img src="uploads/profile_pics/<?= $profile_pic ?>" alt="Profile">
                        <?php else: ?>
                            <?= $initial ?>
                        <?php endif; ?>
                    </div>

                    <div style="margin-bottom: 30px;">
                        <label>Change Profile Picture</label>
                        <input type="file" name="profile_image" accept="image/*" style="padding: 5px;">
                    </div>

                    <div class="form-grid">
                        <div>
                            <label>Full Name</label>
                            <input type="text" name="name" value="<?= $u_name ?>" required>

                            <label style="margin-top:20px;">Username</label>
                            <input type="text" name="username" value="<?= htmlspecialchars($user['username']) ?>" required>

                            <label style="margin-top:20px;">Unit / Block</label>
                            <select name="unit">
                                <option value="A" <?= ($user['unit'] == 'A') ? 'selected' : ''; ?>>Block A</option>
                                <option value="B" <?= ($user['unit'] == 'B') ? 'selected' : ''; ?>>Block B</option>
                                <option value="C" <?= ($user['unit'] == 'C') ? 'selected' : ''; ?>>Block C</option>
                            </select>
                        </div>

                        <div>
                            <label>New Password (Optional)</label>
                            <input type="password" name="new_pass" placeholder="Leave empty to keep current">
                            
                            <hr style="border-color: var(--border); margin: 30px 0; opacity: 0.5;">
                            
                            <label style="color: #ef5350;">🔒 Verify Current Password</label>
                            <input type="password" name="current_pass" required placeholder="Enter current password">

                            <button type="submit" class="btn">Update Profile</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function toggleTheme() {
            document.body.classList.toggle("dark-mode");
            const isDark = document.body.classList.contains('dark-mode');
            document.cookie = "theme=" + (isDark ? 'dark' : 'light') + ";path=/;max-age=31536000";
        }
    </script>
</body>
</html>