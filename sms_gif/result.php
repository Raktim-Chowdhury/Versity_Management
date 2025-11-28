<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$message = "";

// Fetch student info for sidebar
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Fetch enrolled courses for dropdown
$stmt = $conn->prepare("
    SELECT c.id, c.course_name
    FROM enrollments e
    JOIN courses c ON e.course_id = c.id
    WHERE e.user_id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$enrolledCourses = $stmt->get_result();
$stmt->close();

// Handle course selection
$selected_course_id = null;
$results = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['course_id'])) {
    $selected_course_id = intval($_POST['course_id']);

    // Fetch results for selected course
    $stmt = $conn->prepare("
        SELECT r.exam_type, r.marks, r.grade, c.course_name
        FROM results r
        JOIN courses c ON r.course_id = c.id
        WHERE r.user_id = ? AND r.course_id = ?
        ORDER BY r.id DESC
    ");
    $stmt->bind_param("ii", $user_id, $selected_course_id);
    $stmt->execute();
    $results = $stmt->get_result();
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Student Results</title>
<link rel="stylesheet" href="assets/dashboard.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
.main-content { padding:25px; }
h2 { margin-bottom:20px; }
.result-form select, .result-form button {
    padding:10px 15px; margin-right:10px; border-radius:6px; border:1px solid #ccc; font-size:1em;
}
.result-form button { background:#3498db; color:#fff; border:none; cursor:pointer; transition:0.3s; }
.result-form button:hover { background:#2980b9; }
.result-table { width:100%; border-collapse: collapse; margin-top:20px; }
.result-table th, .result-table td { padding:12px 15px; border:1px solid #ddd; text-align:center; }
.result-table th { background:#3498db; color:#fff; }
.result-table tr:nth-child(even) { background:#f5f7fa; }
.message { color:#2c3e50; background:#f9e0e0; padding:10px; border-radius:6px; margin-top:20px; text-align:center; }
</style>
</head>
<body>
<div class="dashboard-container">
    <?php include 'sidebar.php'; ?>

    <main class="main-content">
        <h2>📊 My Results</h2>

        <form method="POST" class="result-form">
            <select name="course_id" required>
                <option value="">-- Select Course --</option>
                <?php while($c = $enrolledCourses->fetch_assoc()): ?>
                    <option value="<?php echo $c['id']; ?>" <?php if($selected_course_id == $c['id']) echo 'selected'; ?>>
                        <?php echo htmlspecialchars($c['course_name']); ?>
                    </option>
                <?php endwhile; ?>
            </select>
            <button type="submit"><i class="fa-solid fa-search"></i> View Results</button>
        </form>

        <?php if($selected_course_id !== null): ?>
            <?php if($results && $results->num_rows > 0): ?>
                <table class="result-table">
                    <tr>
                        <th>Course</th>
                        <th>Exam Type</th>
                        <th>Marks</th>
                        <th>Grade</th>
                    </tr>
                    <?php while($r = $results->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($r['course_name']); ?></td>
                            <td><?php echo htmlspecialchars($r['exam_type']); ?></td>
                            <td><?php echo $r['marks']; ?></td>
                            <td><?php echo htmlspecialchars($r['grade']); ?></td>
                        </tr>
                    <?php endwhile; ?>
                </table>
            <?php else: ?>
                <div class="message">Result not Published</div>
            <?php endif; ?>
        <?php endif; ?>

    </main>
</div>
</body>
</html>
