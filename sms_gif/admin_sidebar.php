<!-- admin_sidebar.php -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
/* === Sidebar Container === */
.sidebar {
    width: 240px;
    height: 100vh;
    background: linear-gradient(135deg, #1e3c72, #2a5298);
    color: #fff;
    position: fixed;
    top: 0;
    left: 0;
    display: flex;
    flex-direction: column;
    align-items: center;
    padding-top: 25px;
    box-shadow: 2px 0 10px rgba(0, 0, 0, 0.15);
    transition: width 0.3s ease;
    z-index: 100;
}

/* === Sidebar Header === */
.sidebar h2 {
    font-size: 1.5em;
    font-weight: 700;
    margin-bottom: 30px;
    color: #f1f1f1;
}

/* === Menu Links === */
.sidebar .menu {
    display: flex;
    flex-direction: column;
    width: 100%;
}

.sidebar .menu a {
    display: flex;
    align-items: center;
    padding: 14px 25px;
    text-decoration: none;
    color: #f0f0f0;
    font-weight: 500;
    font-size: 15px;
    border-left: 4px solid transparent;
    transition: all 0.3s ease;
}

.sidebar .menu a i {
    margin-right: 12px;
    font-size: 18px;
    min-width: 22px;
}

/* === Hover & Active Effects === */
.sidebar .menu a:hover {
    background: rgba(255, 255, 255, 0.1);
    border-left: 4px solid #00f2fe;
    color: #00f2fe;
}

.sidebar .menu a.active {
    background: rgba(255, 255, 255, 0.15);
    border-left: 4px solid #00f2fe;
    color: #00f2fe;
}

/* === Footer === */
.sidebar .footer {
    margin-top: auto;
    padding: 20px;
    font-size: 0.85em;
    opacity: 0.7;
}

/* === Responsive Design === */
@media (max-width: 768px) {
    .sidebar {
        width: 70px;
        align-items: center;
    }
    .sidebar h2 {
        display: none;
    }
    .sidebar .menu a {
        justify-content: center;
        padding: 14px 0;
    }
    .sidebar .menu a span {
        display: none;
    }
    .sidebar .footer {
        display: none;
    }
}
</style>

<aside class="sidebar">
    <h2>Admin Panel</h2>

    <nav class="menu">
        <a href="admin.php" class="<?= basename($_SERVER['PHP_SELF']) == 'admin.php' ? 'active' : '' ?>">
            <i class="fa-solid fa-gauge"></i> <span>Dashboard</span>
        </a>
        <a href="manage_user.php" class="<?= basename($_SERVER['PHP_SELF']) == 'manage_user.php' ? 'active' : '' ?>">
            <i class="fa-solid fa-user-group"></i> <span>Users</span>
        </a>
        <a href="add_courses.php" class="<?= basename($_SERVER['PHP_SELF']) == 'add_courses.php' ? 'active' : '' ?>">
            <i class="fa-solid fa-book"></i> <span>Courses</span>
        </a>
        <a href="assignment.php" class="<?= basename($_SERVER['PHP_SELF']) == 'assignment.php' ? 'active' : '' ?>">
            <i class="fa-solid fa-file-upload"></i> <span>Assignments</span>
        </a>
        <a href="announcement.php" class="<?= basename($_SERVER['PHP_SELF']) == 'announcement.php' ? 'active' : '' ?>">
            <i class="fa-solid fa-bullhorn"></i> <span>Announcements</span>
        </a>
        <a href="logout.php">
            <i class="fa-solid fa-right-from-bracket"></i> <span>Logout</span>
        </a>
    </nav>

    <div class="footer">
        <p>© <?= date('Y'); ?> The Red Insurance</p>
    </div>
</aside>
