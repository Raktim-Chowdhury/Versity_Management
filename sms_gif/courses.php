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


// ----------------------
// Handle Enroll in Course
// ----------------------
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['enroll_course'])) {
    $course_id = intval($_POST['course_id']);

    // Check how many courses the student is already enrolled in
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM enrollments WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $countResult = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($countResult['total'] >= 6) {
        $message = "⚠️ You can only enroll in a maximum of 6 courses.";
    } else {
        // Enroll the student
        $stmt = $conn->prepare("INSERT IGNORE INTO enrollments (user_id, course_id) VALUES (?, ?)");
        $stmt->bind_param("ii", $user_id, $course_id);
        if ($stmt->execute()) {
            $message = "✅ Enrolled successfully!";
        } else {
            $message = "❌ Error: " . $conn->error;
        }
        $stmt->close();
    }
}


// ----------------------
// Fetch Enrolled Courses
// ----------------------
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

// ----------------------
// Fetch All Available Courses
// ----------------------
$allCourses = $conn->query("SELECT * FROM courses ORDER BY course_name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>My Courses</title>
<link rel="stylesheet" href="assets/dashboard.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
<div class="dashboard-container">
    <!-- Sidebar -->
    <?php include 'sidebar.php'; ?>

    <main class="main-content">
        <h2>Course Management</h2>

        <?php if($message): ?>
            <p style="color:#2c3e50; background:#d1f7d1; padding:10px; border-radius:8px;">
                <?php echo $message; ?>
            </p>
        <?php endif; ?>

       

        <!-- Enroll in Existing Course -->
        <form method="POST" class="course-form" style="margin-top:30px;">
            <h3>Enroll in a Course</h3>
            <select name="course_id" required>
                <option value="">-- Select a Course --</option>
                <?php while($row = $allCourses->fetch_assoc()): ?>
                    <option value="<?php echo $row['id']; ?>">
                        <?php echo htmlspecialchars($row['course_name']) . " | Instructor: " . htmlspecialchars($row['instructor']) . " | Credit: " . $row['credit']; ?>
                    </option>
                <?php endwhile; ?>
            </select>
            <button type="submit" name="enroll_course">Enroll</button>
        </form>

        <!-- Display Enrolled Courses -->
        <h3 style="margin-top:40px;">📘 My Enrolled Courses</h3>
        <table class="course-table">
            <tr>
                <th>ID</th>
                <th>Course Name</th>
                <th>Instructor</th>
                <th>Credit</th>
            </tr>
            <?php while($row = $enrolledCourses->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $row['id']; ?></td>
                    <td><?php echo htmlspecialchars($row['course_name']); ?></td>
                    <td><?php echo htmlspecialchars($row['instructor']); ?></td>
                    <td><?php echo $row['credit']; ?></td>
                </tr>
            <?php endwhile; ?>
        </table>
    </main>
</div>
</body>
</html>
