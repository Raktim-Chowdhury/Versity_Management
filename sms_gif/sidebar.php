<!-- sidebar.php -->
<aside class="sidebar">
    <div class="profile">
        <img src="<?php 
            echo !empty($user['profile_pic']) ? htmlspecialchars($user['profile_pic']) : 'assets/user.png'; 
        ?>" alt="profile">
        <h3><?php echo htmlspecialchars($user['username'] ?? 'Guest'); ?></h3>
        <p>Student</p>
    </div>
    <nav class="menu">
        <a href="dashboard.php" class="<?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>"><i class="fa-solid fa-house"></i> Home</a>
        <a href="profile.php" class="<?= basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'active' : '' ?>"><i class="fa-solid fa-user"></i> Profile</a>
        <a href="courses.php" class="<?= basename($_SERVER['PHP_SELF']) == 'courses.php' ? 'active' : '' ?>"><i class="fa-solid fa-book"></i> Courses</a>
        <a href="attendence.php" class="<?= basename($_SERVER['PHP_SELF']) == 'attendence.php' ? 'active' : '' ?>"><i class="fa-solid fa-calendar-check"></i> Attendance</a>
        <a href="result.php" class="<?= basename($_SERVER['PHP_SELF']) == 'result.php' ? 'active' : '' ?>"><i class="fa-solid fa-chart-line"></i> Results</a>
        <a href="stu_assignment.php" class="<?= basename($_SERVER['PHP_SELF']) == 'stu_assignment.php' ? 'active' : '' ?>"><i class="fa-solid fa-file-upload"></i> Assignments</a>
        <a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
    </nav>
</aside>
