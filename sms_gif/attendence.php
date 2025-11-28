<?php
session_start();
require 'config.php';

// Check student login
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$message = "";

// Fetch user info for sidebar
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Fetch user's enrolled courses
$stmt = $conn->prepare("
    SELECT c.id, c.course_name 
    FROM enrollments e
    JOIN courses c ON e.course_id = c.id
    WHERE e.user_id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$courses = $stmt->get_result();
$stmt->close();

// Handle attendance submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['course_id'])) {
    $course_id = intval($_POST['course_id']);
    $stmt = $conn->prepare("SELECT * FROM attendance WHERE user_id = ? AND course_id = ?");
    $stmt->bind_param("ii", $user_id, $course_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $stmt_update = $conn->prepare("UPDATE attendance SET total_classes = total_classes + 1, attended = attended + 1 WHERE user_id = ? AND course_id = ?");
        $stmt_update->bind_param("ii", $user_id, $course_id);
        $stmt_update->execute();
        $stmt_update->close();
    } else {
        $stmt_insert = $conn->prepare("INSERT INTO attendance (user_id, course_id, total_classes, attended) VALUES (?, ?, 1, 1)");
        $stmt_insert->bind_param("ii", $user_id, $course_id);
        $stmt_insert->execute();
        $stmt_insert->close();
    }
    $message = "✅ Attendance recorded!";
}

// Fetch user's attendance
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
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Attendance</title>
<link rel="stylesheet" href="assets/dashboard.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
    .main-content h2 { color: #2c3e50; margin-bottom: 15px; }
    .attendance-form { display: flex; gap: 10px; margin-bottom: 25px; flex-wrap: wrap; }
    .attendance-form select, .attendance-form button {
        padding: 10px 15px; border-radius: 8px; border: 1px solid #ccc; font-size: 1em;
    }
    .attendance-form button {
        background: #4facfe; color: #fff; border: none; cursor: pointer;
        transition: 0.3s;
    }
    .attendance-form button:hover { background: #00f2fe; }
    .course-table { width: 100%; border-collapse: collapse; margin-top: 20px; }
    .course-table th, .course-table td {
        padding: 12px 15px; text-align: center; border-bottom: 1px solid #ddd;
    }
    .course-table th { background: #2980b9; color: #fff; }
    .course-table tr:nth-child(even) { background: #f5f7fa; }
    .message { color:#2c3e50; background:#d1f7d1; padding:10px; border-radius:8px; margin-bottom:15px; }
</style>
</head>
<body>
<div class="dashboard-container">
    <?php include 'sidebar.php'; ?>

    <main class="main-content">
        <h2>Mark Attendance</h2>

        <?php if($message): ?>
            <div class="message"><?php echo $message; ?></div>
        <?php endif; ?>

        <form method="POST" class="attendance-form">
            <select name="course_id" required>
                <option value="">-- Select Course --</option>
                <?php while($c = $courses->fetch_assoc()): ?>
                    <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['course_name']); ?></option>
                <?php endwhile; ?>
            </select>
            <button type="submit"><i class="fa-solid fa-check"></i> Mark Attendance</button>
        </form>

        <h3>My Attendance</h3>
        <table class="course-table">
            <tr>
                <th>Course</th>
                <th>Total Classes</th>
                <th>Attended</th>
                <th>Percentage</th>
            </tr>
            <?php while($a = $attendance_records->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($a['course_name']); ?></td>
                    <td><?php echo $a['total_classes']; ?></td>
                    <td><?php echo $a['attended']; ?></td>
                    <td><?php echo ($a['total_classes']>0)? round(($a['attended']/$a['total_classes'])*100).'%' : '0%'; ?></td>
                </tr>
            <?php endwhile; ?>
        </table>
    </main>
</div>
</body>
</html>
