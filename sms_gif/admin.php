<?php
session_start();
require 'config.php';

if (!isset($_SESSION['email']) || $_SESSION['email'] !== 'admin@gmail.com') {
    header('Location: login.php');
    exit;
}

// Fetch counts
$user_count = $conn->query("SELECT COUNT(*) as total FROM users")->fetch_assoc()['total'];
$course_count = $conn->query("SELECT COUNT(*) as total FROM courses")->fetch_assoc()['total'];
$assignment_count = $conn->query("SELECT COUNT(*) as total FROM assignments")->fetch_assoc()['total'] ?? 0;
$announcement_count = $conn->query("SELECT COUNT(*) as total FROM announcements")->fetch_assoc()['total'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Dashboard</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
/* === General Layout === */
body{font-family:'Segoe UI',Arial,sans-serif;background:#f5f7fa;margin:0;padding:0;display:flex;}
.main-content{margin-left:260px;padding:40px;flex:1;min-height:100vh;box-sizing:border-box;}
h2{color:#222;font-size:1.8em;font-weight:600;margin-bottom:30px;text-align:left;}

/* === Dashboard Grid === */
.dashboard-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:25px;}

/* === Card Style === */
.card{height:160px;border-radius:18px;color:#fff;padding:22px;position:relative;cursor:pointer;
transition:0.3s ease;display:flex;flex-direction:column;justify-content:space-between;box-shadow:0 4px 12px rgba(0,0,0,0.15);}
.card:hover{transform:translateY(-8px);box-shadow:0 12px 25px rgba(0,0,0,0.2);}
.card-icon{font-size:2.8em;position:absolute;top:18px;right:20px;opacity:0.25;}
.card h3{margin:0;font-size:1.3em;font-weight:600;}
.card p{margin:8px 0 0;font-size:1.1em;}

/* === Gradient Themes === */
.card-users{background:linear-gradient(135deg,#43e97b,#38f9d7);}
.card-courses{background:linear-gradient(135deg,#4facfe,#00f2fe);}
.card-assignments{background:linear-gradient(135deg,#fa709a,#fee140);}
.card-announcements{background:linear-gradient(135deg,#f7971e,#ffd200);}

/* === Responsive === */
@media(max-width:768px){
  .main-content{margin-left:80px;padding:25px;}
  .dashboard-cards{grid-template-columns:repeat(auto-fit,minmax(180px,1fr));}
}
</style>
</head>
<body>

<?php include 'admin_sidebar.php'; ?>

<main class="main-content">
    <h2>👨‍💼 Admin Dashboard</h2>
    
 <div class="welcome-card" style="
    margin:20px 0 30px 0;
    background:#fff;
    padding:45px 30px;
    border-radius:18px;
    box-shadow:0 4px 15px rgba(0,0,0,0.1);
    max-width:1600px;
    display:flex; 
    align-items:center; 
    gap:850px;
">
    <!-- Text on Left -->
    <div class="welcome-text">
        <h3 style="margin:0; font-size:1.5em; color:#222;">👋 Welcome Back, Admin!</h3>
        <p style="margin-top:15px; color:#555; font-size:1.2em;">Hope you have a productive day managing your portal.</p>
    </div>

    <!-- GIF on Right -->
    <div class="welcome-gif" style="flex-shrink:0;">
        <img src="assets/girl.gif" alt="Welcome GIF" style="height:170px; width: 200px;;"> <!-- increased height -->
    </div>
</div>





    <!-- Dashboard Cards -->
    <div class="dashboard-cards">
        <div class="card card-users" id="usersCard">
            <i class="fa-solid fa-user card-icon"></i>
            <h3>Users</h3>
            <p>Total: <?= $user_count ?></p>
        </div>

        <div class="card card-courses" id="coursesCard">
            <i class="fa-solid fa-book card-icon"></i>
            <h3>Courses</h3>
            <p>Total: <?= $course_count ?></p>
        </div>

        <div class="card card-assignments" id="assignmentsCard">
            <i class="fa-solid fa-file-upload card-icon"></i>
            <h3>Assignments</h3>
            <p>Total: <?= $assignment_count ?></p>
        </div>

        <div class="card card-announcements" id="announcementsCard">
            <i class="fa-solid fa-bullhorn card-icon"></i>
            <h3>Announcements</h3>
            <p>Total: <?= $announcement_count ?></p>
        </div>
    </div>
</main>


<script>
document.getElementById('usersCard').addEventListener('click',()=>{window.location.href='manage_user.php';});
document.getElementById('coursesCard').addEventListener('click',()=>{window.location.href='add_courses.php';});
document.getElementById('assignmentsCard').addEventListener('click',()=>{window.location.href='assignment.php';});
document.getElementById('announcementsCard').addEventListener('click',()=>{window.location.href='announcement.php';});
</script>

</body>
</html>
