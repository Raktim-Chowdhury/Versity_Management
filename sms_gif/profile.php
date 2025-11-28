<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$message = "";

// Fetch student info
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Handle profile picture upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['profile_pic'])) {
    if ($_FILES['profile_pic']['error'] === 0) {
        $ext = pathinfo($_FILES['profile_pic']['name'], PATHINFO_EXTENSION);
        $filename = "uploads/profile_" . $user_id . "_" . time() . "." . $ext;

        if (!is_dir('uploads')) mkdir('uploads', 0755, true);

        if (move_uploaded_file($_FILES['profile_pic']['tmp_name'], $filename)) {
            $stmt = $conn->prepare("UPDATE users SET profile_pic = ? WHERE id = ?");
            $stmt->bind_param("si", $filename, $user_id);
            $stmt->execute();
            $stmt->close();
            $message = "✅ Profile picture updated!";
            $user['profile_pic'] = $filename;
        } else {
            $message = "❌ Failed to upload image.";
        }
    } else {
        $message = "⚠️ Please select a valid image file.";
    }
}

// Fetch enrolled courses
$stmt = $conn->prepare("
    SELECT c.id, c.course_name, c.instructor, c.credit
    FROM enrollments e
    JOIN courses c ON e.course_id = c.id
    WHERE e.user_id = ?
    ORDER BY c.id DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$enrolledCourses = $stmt->get_result();
$stmt->close();

// Fetch attendance
$stmt = $conn->prepare("
    SELECT c.course_name, a.total_classes, a.attended
    FROM attendance a
    JOIN courses c ON a.course_id = c.id
    WHERE a.user_id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$attendanceRecords = $stmt->get_result();
$stmt->close();

// Fetch last 5 results
$stmt = $conn->prepare("
    SELECT r.marks, r.grade, r.exam_type, c.course_name
    FROM results r
    JOIN courses c ON r.course_id = c.id
    WHERE r.user_id = ?
    ORDER BY r.id DESC
    LIMIT 5
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$results = $stmt->get_result();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Student Profile</title>
<link rel="stylesheet" href="assets/dashboard.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
body { font-family: Arial, sans-serif; background:#f5f7fa; }

/* Main layout */
.main-content { padding:40px; display:flex; justify-content:center; flex-direction:column; align-items:center; gap:30px; }

/* Profile Card - Taller */
.profile-card {
    background:#fff; 
    width:450px;          /* Keep width same */
    padding:120px 20px 40px 20px; /* Increased top & bottom padding for taller card */
    border-radius:15px; 
    box-shadow:0 6px 20px rgba(0,0,0,0.15); 
    text-align:center; 
    position:relative;
    color:#000; /* Black font */
}
.profile-pic-container {
    width:140px; height:140px;   /* Slightly bigger profile picture */
    border-radius:50%; 
    overflow:hidden;
    margin:-100px auto 25px auto; 
    border:4px solid #3498db;
}
.profile-pic-container img { width:100%; height:100%; object-fit:cover; }
.profile-card h2 { margin:12px 0 8px 0; font-size:1.8em; color:#000; }
.profile-card p { color:#000; margin:6px 0; font-size:1em; }

/* Upload Button */
.upload-btn { margin-top:18px; }
.upload-btn input[type=file] { display:none; }
.upload-btn label {
    background:#3498db; color:#fff; padding:12px 25px; border-radius:8px;
    cursor:pointer; transition:0.3s; display:inline-block; font-weight:bold;
}
.upload-btn label:hover { background:#2980b9; }
.message { margin-top:18px; background:#d1f7d1; padding:12px; border-radius:8px; color:#2c3e50; }

/* Cards Layout */
.cards-container { display:flex; flex-wrap:wrap; justify-content:center; gap:20px; width:100%; max-width:1000px; }
.card { background:#fff; padding:25px; border-radius:15px; box-shadow:0 6px 20px rgba(0,0,0,0.15); flex:1; min-width:280px; color:#000; }
.card h3 { margin-bottom:18px; color:#000; }
.card ul { list-style:none; padding:0; margin:0; }
.card ul li { margin-bottom:12px; }

/* Attendance Bar */
.attendance-bar { background:#eee; border-radius:5px; height:10px; width:100%; margin-top:5px; }
.attendance-bar .filled { background:#fa709a; height:100%; border-radius:5px; }
</style>


</head>
<body>
<div class="dashboard-container">
    <?php include 'sidebar.php'; ?>

    <main class="main-content">

        <!-- Profile Card -->
        <div class="profile-card">
            <div class="profile-pic-container">
                <img src="<?php echo $user['profile_pic'] ? htmlspecialchars($user['profile_pic']) : 'assets/user.png'; ?>" alt="Profile Picture">
            </div>
            <h2><?php echo htmlspecialchars($user['username']); ?></h2>
            <p><i class="fa-solid fa-envelope"></i> <?php echo htmlspecialchars($user['email']); ?></p>
            <p><i class="fa-solid fa-calendar-plus"></i> Joined: <?php echo date('d M Y', strtotime($user['created_at'])); ?></p>

            <form method="POST" enctype="multipart/form-data" class="upload-btn">
                <input type="file" name="profile_pic" id="profile_pic" accept="image/*" onchange="this.form.submit()">
                <label for="profile_pic"><i class="fa-solid fa-upload"></i> Change Profile Picture</label>
            </form>

            <?php if($message): ?>
                <div class="message"><?php echo $message; ?></div>
            <?php endif; ?>
        </div>

        <!-- Cards: Enrolled Courses, Attendance, Last Results -->
        <div class="cards-container">

            <!-- Enrolled Courses -->
            <div class="card">
                <h3>📘 Enrolled Courses</h3>
                <?php if($enrolledCourses->num_rows > 0): ?>
                <ul>
                    <?php while($c = $enrolledCourses->fetch_assoc()): ?>
                        <li><?php echo htmlspecialchars($c['course_name']) . " | Instructor: " . htmlspecialchars($c['instructor']); ?></li>
                    <?php endwhile; ?>
                </ul>
                <?php else: ?>
                    <p>No courses enrolled.</p>
                <?php endif; ?>
            </div>

            <!-- Attendance -->
            <div class="card">
                <h3>📊 Attendance</h3>
                <?php if($attendanceRecords->num_rows > 0): ?>
                <ul>
                    <?php while($a = $attendanceRecords->fetch_assoc()): 
                        $percentage = ($a['total_classes']>0)? round(($a['attended']/$a['total_classes'])*100) : 0; ?>
                        <li>
                            <strong><?php echo htmlspecialchars($a['course_name']); ?>:</strong> 
                            <?php echo $a['attended'] . '/' . $a['total_classes']; ?> (<?php echo $percentage; ?>%)
                            <div class="attendance-bar">
                                <div class="filled" style="width:<?php echo $percentage; ?>%;"></div>
                            </div>
                        </li>
                    <?php endwhile; ?>
                </ul>
                <?php else: ?>
                    <p>No attendance records yet.</p>
                <?php endif; ?>
            </div>

            <!-- Last 5 Results -->
            <div class="card">
                <h3>🏆 Last 5 Results</h3>
                <?php if($results->num_rows > 0): ?>
                <ul>
                    <?php while($r = $results->fetch_assoc()): ?>
                        <li><?php echo htmlspecialchars($r['course_name']) . " | " . htmlspecialchars($r['exam_type']) . " : " . $r['marks'] . " (" . htmlspecialchars($r['grade']) . ")"; ?></li>
                    <?php endwhile; ?>
                </ul>
                <?php else: ?>
                    <p>No results published yet.</p>
                <?php endif; ?>
            </div>

        </div>

    </main>
</div>
</body>
</html>
