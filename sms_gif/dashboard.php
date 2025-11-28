<?php
session_start();
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch student info
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Fetch enrolled courses
$stmt = $conn->prepare("
    SELECT c.id, c.course_name, c.instructor, c.credit
    FROM enrollments e
    JOIN courses c ON e.course_id = c.id
    WHERE e.user_id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$courses = $stmt->get_result();
$stmt->close();

// Fetch attendance per course
$stmt = $conn->prepare("
    SELECT c.course_name, a.total_classes, a.attended
    FROM attendance a
    JOIN courses c ON a.course_id = c.id
    WHERE a.user_id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$attendance_records = $stmt->get_result();
$stmt->close();

// Fetch latest 5 results from database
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

// Fetch announcements
$announcements_result = $conn->query("SELECT title, announcement_date FROM announcements ORDER BY announcement_date DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Student Dashboard</title>
<link rel="stylesheet" href="assets/dashboard.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
/* Custom attendance bar inside card */
.card-pink ul { list-style:none; padding:0; }
.card-pink li { margin-bottom:10px; }
.attendance-bar { background:#eee; border-radius:4px; height:8px; width:100%; margin-top:3px; }
.attendance-bar .filled { background:#fa709a; height:100%; border-radius:4px; }
</style>
</head>
<body>
<div class="dashboard-container">
    <?php include 'sidebar.php'; ?>

    <main class="main-content">

        <!-- Motivation GIF -->
        <div class="card gif-card">
            <div class="gif-content">
                <div class="gif-left">
                    <h3>Motivation for Today</h3>
                    <p>"Push yourself, because no one else is going to do it for you."</p>
                </div>
                <div class="gif-right">
                    <img src="assets/card gif.gif" alt="Motivational GIF">
                </div>
            </div>
        </div>

        <!-- Top Cards -->
        <div class="cards-top">
            <div class="card card-blue">
                <h3>Student Info</h3>
                <p><strong>Name:</strong> <?php echo htmlspecialchars($user['username']); ?></p>
                <p><strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?></p>
                <p><strong>Enrolled Courses:</strong> <?php echo $courses->num_rows; ?></p>
            </div>

            <div class="card card-green">
                <h3>Enrolled Courses</h3>
                <ul>
                    <?php while($c = $courses->fetch_assoc()): ?>
                        <li>
                            <?php 
                                echo htmlspecialchars($c['course_name']) . " - " . 
                                     htmlspecialchars($c['instructor']) . " - " . 
                                     htmlspecialchars($c['credit']); 
                            ?>
                        </li>
                    <?php endwhile; ?>
                </ul>
            </div>

            <div class="card card-pink">
                <h3>Attendance</h3>
                <?php if($attendance_records->num_rows > 0): ?>
                    <ul>
                        <?php while($a = $attendance_records->fetch_assoc()): 
                            $percentage = ($a['total_classes'] > 0) ? round(($a['attended']/$a['total_classes'])*100) : 0;
                        ?>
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

            <div class="card card-purple">
                <h3>Latest Results</h3>
                <?php if($results->num_rows > 0): ?>
                    <ul>
                        <?php while($r = $results->fetch_assoc()): ?>
                            <li>
                                <strong><?php echo htmlspecialchars($r['course_name']); ?></strong> 
                                - <?php echo htmlspecialchars($r['exam_type']); ?> : 
                                <?php echo $r['marks']; ?> 
                                (<?php echo htmlspecialchars($r['grade']); ?>)
                            </li>
                        <?php endwhile; ?>
                    </ul>
                <?php else: ?>
                    <p>No results yet.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Bottom Section -->
        <div class="bottom-section">
            <div class="card announcements-card">
                <h3>Announcements</h3>
                <ul>
                    <?php
                    if ($announcements_result && $announcements_result->num_rows > 0) {
                        while ($a = $announcements_result->fetch_assoc()) {
                            echo '<li><strong>' . htmlspecialchars($a['title']) . '</strong> - <em>' . date('d M Y', strtotime($a['announcement_date'])) . '</em></li>';
                        }
                    } else {
                        echo '<li>No announcements yet.</li>';
                    }
                    ?>
                </ul>
            </div>

            <div class="card progress-card">
                <h3>Progress Overview</h3>
                <canvas id="progressChart"></canvas>
            </div>
        </div>
    </main>
</div>

<script>
const ctx = document.getElementById('progressChart');
new Chart(ctx, {
    type: 'pie',
    data: {
        labels: ['Completed', 'Ongoing', 'Pending'],
        datasets: [{ data: [65, 25, 10], backgroundColor: ['#43e97b', '#4facfe', '#fa709a'] }]
    },
    options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
});
</script>
</body>
</html>
