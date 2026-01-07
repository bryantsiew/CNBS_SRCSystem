<?php
include 'database.php';
session_start();

// Security check: redirect to login if not authenticated
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// ===== Fetch Bookmarks for Logged-in User =====
$user_id = $_SESSION['user_id'];

// Get full bookmarked notices (for Saved Notices section)
$bookmarks_res = mysqli_query($conn, "
    SELECT n.*
    FROM bookmarks b
    JOIN notices n ON b.notice_id = n.notice_id
    WHERE b.user_id = $user_id
    ORDER BY b.created_at DESC
");

// Get only bookmarked notice IDs (for icon state)
$bookmarked_ids = [];
$bookmark_id_res = mysqli_query($conn, "
    SELECT notice_id FROM bookmarks WHERE user_id = $user_id
");
while ($b = mysqli_fetch_assoc($bookmark_id_res)) {
    $bookmarked_ids[] = $b['notice_id'];
}


// 1. Fetch Banner Settings
$banner_res = mysqli_query($conn, "SELECT setting_value FROM settings WHERE setting_key = 'banner_text'");
$banner_text = mysqli_fetch_assoc($banner_res)['setting_value'] ?? "Welcome to CNBS Portal";

$status_res = mysqli_query($conn, "SELECT setting_value FROM settings WHERE setting_key = 'banner_status'");
$banner_status = mysqli_fetch_assoc($status_res)['setting_value'] ?? 'inactive';

// 2. Search & Filter Logic (NO DESIGN CHANGE)
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$category = isset($_GET['category']) ? $_GET['category'] : 'all';

$sql = "SELECT * FROM notices WHERE 1=1";

// Search by title or details
if ($search !== '') {
    $safe_search = mysqli_real_escape_string($conn, $search);
    $sql .= " AND (title LIKE '%$safe_search%' OR details LIKE '%$safe_search%')";
}

// Filter by category
if ($category !== 'all') {
    $safe_category = mysqli_real_escape_string($conn, $category);
    $sql .= " AND category = '$safe_category'";
}

$sql .= " ORDER BY notice_date DESC LIMIT 5";

$notices_result = mysqli_query($conn, $sql);


// 3. Fetch All Notice Dates for the Calendar dots
$events_res = mysqli_query($conn, "SELECT notice_id, notice_date FROM notices");
$events_data = [];
while($ev = mysqli_fetch_assoc($events_res)) {
    $events_data[] = ['date' => $ev['notice_date'], 'id' => $ev['notice_id']];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Community Board - Home</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        /* YOUR EXACT CSS FROM landing_page.html */
        :root {
            --bg-gradient: linear-gradient(135deg, #dcf8c6 0%, #f0f2f5 100%);
            --glass-bg: rgba(255, 255, 255, 0.65);
            --glass-sidebar: rgba(62, 98, 72, 0.85);
            --glass-border: 1px solid rgba(255, 255, 255, 0.5);
            --text-main: #111b21; --text-muted: #54656f; --accent: #3e6248;
            --backdrop: blur(12px); --shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.15);
        }
        body.dark-mode {
            --bg-gradient: linear-gradient(135deg, #0b141a 0%, #202c33 100%);
            --glass-bg: rgba(32, 44, 51, 0.75);
            --glass-sidebar: rgba(11, 20, 26, 0.9);
            --glass-border: 1px solid rgba(255, 255, 255, 0.08);
            --text-main: #e9edef; --text-muted: #8696a0; --accent: #00a884;
        }
        body { margin: 0; font-family: 'Segoe UI', sans-serif; background: var(--bg-gradient); color: var(--text-main); display: flex; min-height: 100vh; transition: 0.5s; }
        
        /* Sidebar */
        .sidebar { width: 260px; background: var(--glass-sidebar); backdrop-filter: var(--backdrop); color: white; display: flex; flex-direction: column; padding: 20px 0; position: fixed; height: 100vh; box-shadow: 4px 0 15px rgba(0,0,0,0.1); z-index: 1000; }
        .brand { font-size: 1.5rem; font-weight: bold; padding: 0 24px 30px; letter-spacing: 1px; color: #fff; border-bottom: 1px solid rgba(255,255,255,0.1); margin-bottom: 20px; }
        .menu-item { padding: 14px 24px; color: rgba(255,255,255,0.8); text-decoration: none; display: flex; align-items: center; gap: 12px; transition: 0.3s; font-size: 0.95rem; }
        .menu-item:hover, .menu-item.active { background: rgba(255,255,255,0.1); color: white; border-left: 4px solid #fff; }
        
        /* Main Content */
        .main-content { margin-left: 260px; padding: 40px; width: calc(100% - 260px); }
        .banner { background: var(--accent); color: white; padding: 20px; border-radius: 15px; margin-bottom: 30px; display: flex; align-items: center; gap: 15px; box-shadow: var(--shadow); }
        
        /* Dashboard Grid */
        .dashboard-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 30px; }
        .card { background: var(--glass-bg); backdrop-filter: var(--backdrop); border: var(--glass-border); border-radius: 20px; padding: 25px; box-shadow: var(--shadow); }
        
        /* Table */
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th { text-align: left; color: var(--text-muted); font-size: 0.85rem; padding: 10px; border-bottom: 1px solid rgba(0,0,0,0.05); }
        td { padding: 15px 10px; border-bottom: 1px solid rgba(0,0,0,0.05); font-size: 0.95rem; }
        .badge { padding: 4px 8px; border-radius: 6px; font-size: 0.75rem; font-weight: bold; }
        .badge-maintenance { background: #e3f2fd; color: #1e88e5; }
        
        /* Calendar UI */
        .calendar-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .calendar-grid { display: grid; grid-template-columns: repeat(7, 1fr); gap: 5px; text-align: center; }
        .calendar-day { padding: 10px; font-size: 0.85rem; border-radius: 8px; cursor: pointer; position: relative; }
        .calendar-day:hover { background: rgba(0,0,0,0.05); }
        .event-dot { width: 5px; height: 5px; background: var(--accent); border-radius: 50%; position: absolute; bottom: 5px; left: 50%; transform: translateX(-50%); }

        /* === FIT PAGE TO WINDOW (NO DESIGN CHANGE) === */

/* Ensure full viewport height */
html, body {
    height: 100%;
}

/* Make main content fill the screen */
.main-content {
    min-height: 100vh;
    box-sizing: border-box;
}

/* Let dashboard stretch vertically */
.dashboard-grid {
    align-items: stretch;
}

/* Ensure cards can grow */
.card {
    height: 100%;
}

/* ===== Sidebar bottom buttons spacing fix ===== */

/* Slight gap above Dark Mode */
.sidebar .menu-item[onclick] {
    margin-bottom: 6px;
}

/* Slightly lift Logout button */
.sidebar a[href="logout.php"] {
    margin-bottom: 14px;
}

/* ===== Search & Filter Bar (from HTML design) ===== */

.top-bar {
    height: 70px;
    background: var(--glass-bg);
    backdrop-filter: var(--backdrop);
    border-radius: 16px;
    display: flex;
    align-items: center;
    padding: 0 25px;
    margin-bottom: 25px;
    box-shadow: var(--shadow);
}

.search-box {
    background: rgba(0,0,0,0.05);
    padding: 8px 15px;
    border-radius: 20px;
    width: 100%;
    max-width: 420px;
    display: flex;
    align-items: center;
    color: var(--text-muted);
    border: 1px solid rgba(255,255,255,0.2);
}

.search-box input {
    border: none;
    background: transparent;
    outline: none;
    margin-left: 10px;
    color: var(--text-main);
    width: 100%;
}

.filter-bar {
    display: flex;
    gap: 12px;
    align-items: center;
    margin-bottom: 25px;
}

.filter-bar select {
    padding: 10px 14px;
    border-radius: 8px;
    border: var(--glass-border);
    background: rgba(255,255,255,0.2);
    color: var(--text-main);
}

.filter-bar button {
    padding: 10px 18px;
    border-radius: 8px;
    border: none;
    background: var(--accent);
    color: white;
    cursor: pointer;
    box-shadow: 0 4px 10px rgba(0,0,0,0.1);
}

/* ===== Make filter bar same width as search bar ===== */
.filter-bar {
    width: 100%;
    max-width: 420px;   /* SAME as .search-box */
}

.filter-bar form {
    width: 100%;
    display: flex;
    gap: 12px;
}

/* ===== FORCE FILTER BAR TO MATCH SEARCH BAR WIDTH ===== */
.card.filter-bar {
    padding: 0 !important;        /* remove card padding */
    background: transparent;      /* remove card background */
    box-shadow: none;             /* remove card shadow */
    border: none;                 /* remove card border */
    max-width: 420px;             /* EXACT search bar width */
}

.card.filter-bar form {
    width: 100%;
    display: flex;
    align-items: center;
    gap: 12px;
}

/* ===== Group search + filter tightly ===== */
.top-bar-group {
    margin-bottom: 20px; /* controls gap before dashboard */
}

/* Pull filter closer to search */
.filter-bar {
    margin-top: -10px;
    margin-bottom: 10px;
}


    </style>
</head>
<body class="<?= isset($_COOKIE['theme']) && $_COOKIE['theme'] == 'dark' ? 'dark-mode' : '' ?>">

    <div class="sidebar">
        <div class="brand"><i class="fas fa-leaf"></i> CNBS Portal</div>
        
        <?php if ($_SESSION['role'] === 'admin'): ?>
            <a href="admin_post.php" class="menu-item"><i class="fas fa-arrow-left"></i> Back to Board</a>
        <?php else: ?>
            <a href="landing_page.php" class="menu-item active"><i class="fas fa-home"></i> Home</a>
        <?php endif; ?>

        <a href="notices.php" class="menu-item"><i class="fas fa-bullhorn"></i> All Notices</a>
        <a href="edit_profile.php" class="menu-item"><i class="fas fa-user"></i> My Profile</a>
        <div style="flex:1"></div>
        <div class="menu-item" onclick="toggleTheme()" style="cursor:pointer;"><i class="fas fa-moon"></i> Dark Mode</div>
        <a href="logout.php" class="menu-item"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>

    <div class="main-content">
        <?php if($banner_status == 'active'): ?>
        <div class="banner">
            <i class="fas fa-info-circle fa-lg"></i>
            <div>
                <strong>System Notice:</strong> <?= htmlspecialchars($banner_text) ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- ===== Search Bar (UI ONLY) ===== -->
<div class="top-bar-group">
    <div class="top-bar-group">

    <!-- Search Bar -->
    <div class="top-bar">
        <div class="search-box">
            <i class="fas fa-search"></i>
            <form method="GET" style="width:100%; display:flex;">
        <input type="text" name="search"
              placeholder="Search announcements..."
                value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">

            </form>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="card filter-bar">
        <strong style="color:var(--accent);">FILTER:</strong>
        <form method="GET" style="width:100%; display:flex;">
        <select name="category">
         <option value="all" <?= ($_GET['category'] ?? 'all') == 'all' ? 'selected' : '' ?>>All Categories</option>
         <option value="Maintenance" <?= ($_GET['category'] ?? '') == 'Maintenance' ? 'selected' : '' ?>>Maintenance</option>
          <option value="Event" <?= ($_GET['category'] ?? '') == 'Event' ? 'selected' : '' ?>>Events</option>
        </select>

            <button type="submit">Apply</button>
        </form>
    </div>

</div>
<!-- ===== Saved Notices (Bookmarks) ===== -->
<div class="card" style="margin-bottom: 30px; height: auto;">
    <h3>
        <i class="fas fa-bookmark" style="color: #FFD700; margin-right: 10px;"></i>
        Saved Notices
    </h3>

    <table>
        <thead>
            <tr>
                <th>DATE</th>
                <th>TITLE</th>
                <th>CATEGORY</th>
                <th>ACTION</th>
            </tr>
        </thead>

        <tbody>
        <?php if (mysqli_num_rows($bookmarks_res) > 0): ?>
            <?php while ($bm = mysqli_fetch_assoc($bookmarks_res)): ?>
                <tr onclick="window.location.href='notice_detail.php?id=<?= $bm['notice_id'] ?>'" style="cursor:pointer;">
                    <td style="color: var(--text-muted);">
                        <?= date('M d', strtotime($bm['notice_date'])) ?>
                    </td>
                    <td><strong><?= htmlspecialchars($bm['title']) ?></strong></td>
                    <td><?= htmlspecialchars($bm['category']) ?></td>
                    <td style="text-align:center;">
                        <i class="fas fa-bookmark" style="color:#FFD700;"></i>
                    </td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="4" style="text-align:center; color: var(--text-muted); padding: 20px;">
                    No saved notices yet.
                </td>
            </tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>


        <div class="dashboard-grid">
            <div class="card">
                <h3><i class="fas fa-clock"></i> Recent Announcements</h3>
                <table>
                     <thead>
               <tr><th>DATE</th><th>TITLE</th><th>CATEGORY</th><th>SAVE</th></tr>
                </thead>

<tbody>
<?php while ($row = mysqli_fetch_assoc($notices_result)): ?>
<tr>
    <!-- DATE -->
    <td onclick="window.location.href='notice_detail.php?id=<?= $row['notice_id'] ?>'"
        style="cursor:pointer; color: var(--text-muted);">
        <?= date('M d', strtotime($row['notice_date'])) ?>
    </td>

    <!-- TITLE -->
    <td onclick="window.location.href='notice_detail.php?id=<?= $row['notice_id'] ?>'"
        style="cursor:pointer;">
        <strong><?= htmlspecialchars($row['title']) ?></strong>
    </td>

    <!-- CATEGORY -->
    <td onclick="window.location.href='notice_detail.php?id=<?= $row['notice_id'] ?>'"
        style="cursor:pointer;">
        <span class="badge badge-maintenance"><?= htmlspecialchars($row['category']) ?></span>
    </td>

    <!-- SAVE -->
    <td style="text-align:center;">
        <form action="process_bookmark.php" method="POST">
            <input type="hidden" name="notice_id" value="<?= $row['notice_id'] ?>">
            <input type="hidden" name="action" value="toggle">

            <button type="submit"
                style="background:none;border:none;cursor:pointer;"
                title="Bookmark">
                <i class="<?= in_array($row['notice_id'], $bookmarked_ids) ? 'fas' : 'far' ?> fa-bookmark"
                   style="color: <?= in_array($row['notice_id'], $bookmarked_ids) ? '#FFD700' : 'var(--text-muted)' ?>;">
                </i>
            </button>
        </form>
    </td>
</tr>
<?php endwhile; ?>
</tbody>

                </table>
            </div>

            <div class="card">
                <div class="calendar-header">
                    <button onclick="changeMonth(-1)" style="border:none; background:none; cursor:pointer;"><i class="fas fa-chevron-left"></i></button>
                    <h4 id="monthDisplay" style="margin:0;"></h4>
                    <button onclick="changeMonth(1)" style="border:none; background:none; cursor:pointer;"><i class="fas fa-chevron-right"></i></button>
                </div>
                <div class="calendar-grid" id="calendarGrid"></div>
            </div>
        </div>
    </div>

    <script>
        // Calendar Logic with PHP Data
        let nav = 0;
        const eventsFromDB = <?= json_encode($events_data) ?>;

        function loadCalendar() {
            const dt = new Date();
            if (nav !== 0) dt.setMonth(new Date().getMonth() + nav);

            const day = dt.getDate();
            const month = dt.getMonth();
            const year = dt.getFullYear();

            const firstDayOfMonth = new Date(year, month, 1).getDay();
            const daysInMonth = new Date(year, month + 1, 0).getDate();

            document.getElementById('monthDisplay').innerText = dt.toLocaleDateString('en-us', { month: 'long', year: 'numeric' });
            const calendar = document.getElementById('calendarGrid');
            calendar.innerHTML = '';

            for(let i = 0; i < firstDayOfMonth; i++) {
                calendar.appendChild(document.createElement('div'));
            }

            for(let i = 1; i <= daysInMonth; i++) {
                const dayDiv = document.createElement('div');
                dayDiv.className = 'calendar-day';
                dayDiv.innerText = i;
                const dateString = `${year}-${(month + 1).toString().padStart(2, '0')}-${i.toString().padStart(2, '0')}`;
                const event = eventsFromDB.find(e => e.date === dateString);

                if(event) {
                    const dot = document.createElement('div');
                    dot.className = 'event-dot';
                    dayDiv.appendChild(dot);
                    dayDiv.onclick = () => window.location.href = `notice_detail.php?id=${event.id}`;
                }
                calendar.appendChild(dayDiv);
            }
        }

        function changeMonth(direction) {
            nav += direction;
            loadCalendar();
        }

        function toggleTheme() {
            document.body.classList.toggle("dark-mode");
            document.cookie = "theme=" + (document.body.classList.contains('dark-mode') ? 'dark' : 'light') + ";path=/";
        }

        loadCalendar();


    </script>
</body>
</html>