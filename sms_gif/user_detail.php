<?php
session_start();
require 'config.php';

// Only admin can access
if (!isset($_SESSION['email']) || $_SESSION['email'] !== 'admin@gmail.com') {
    header('Location: login.php');
    exit;
}

// Check if 'id' is passed in URL
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo "<h3 style='color:red;text-align:center;'>⚠️ Invalid or missing user ID.</h3>";
    exit;
}

$user_id = intval($_GET['id']);
$message = "";

// ========================= DELETE SUBMISSION =========================
if (isset($_GET['delete_submission'])) {
    $submission_id = intval($_GET['delete_submission']);

    // Get file name
    $fileResult = $conn->query("SELECT file FROM submissions WHERE id=$submission_id")->fetch_assoc();
    if ($fileResult && !empty($fileResult['file'])) {
        $filePath = "uploads/" . $fileResult['file'];
        if (file_exists($filePath)) {
            unlink($filePath); // delete from uploads
        }
    }

    // Delete from database
    $conn->query("DELETE FROM submissions WHERE id=$submission_id");
    $message = "<p style='color:red;'>🗑️ Submission deleted successfully!</p>";
}

// ========================= FETCH USER DETAILS =========================
$stmt = $conn->prepare("SELECT * FROM users WHERE id=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// If user not found
if (!$user) {
    echo "<h3 style='color:red;text-align:center;'>❌ User not found.</h3>";
    exit;
}

// Fetch enrolled courses
$stmt = $conn->prepare("
    SELECT c.id, c.course_name, c.instructor
    FROM enrollments e
    JOIN courses c ON e.course_id = c.id
    WHERE e.user_id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$courses = $stmt->get_result();
$stmt->close();

// ========================= ADD RESULT =========================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $course_id = intval($_POST['course_id']);
    $exam_type = trim($_POST['exam_type']);
    $marks = intval($_POST['marks']);
    $grade = trim($_POST['grade']);

    if ($exam_type && $marks >= 0 && $marks <= 100 && $grade) {
        $stmt = $conn->prepare("INSERT INTO results (user_id, course_id, exam_type, marks, grade) VALUES (?,?,?,?,?)");
        $stmt->bind_param("iisis", $user_id, $course_id, $exam_type, $marks, $grade);
        if ($stmt->execute()) {
            $message = "<p style='color:green;'>✅ Result added successfully!</p>";
        } else {
            $message = "<p style='color:red;'>❌ Error: ".$conn->error."</p>";
        }
        $stmt->close();
    } else {
        $message = "<p style='color:red;'>⚠️ Please fill all fields correctly.</p>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>User Detail</title>
<link rel="stylesheet" href="assets/dashboard.css">
<style>
    body {
        font-family: Arial, sans-serif;
        background:#f9f9f9;
        margin:0;
        padding:20px;
    }
    main {
        background:#fff;
        border-radius:10px;
        padding:25px;
        max-width:900px;
        margin:auto;
        box-shadow:0 0 10px rgba(0,0,0,0.1);
    }
    h2, h3 {
        color:#333;
        margin-bottom:10px;
    }
    .form-group {
        margin-bottom:12px;
    }
    input, select {
        padding:8px;
        width:100%;
        margin-top:5px;
        border:1px solid #ccc;
        border-radius:5px;
    }
    button {
        padding:10px 18px;
        background:#3498db;
        color:#fff;
        border:none;
        border-radius:5px;
        cursor:pointer;
    }
    button:hover {
        background:#2980b9;
    }
    ul {
        list-style:none;
        padding:0;
    }
    li {
        padding:8px 0;
        border-bottom:1px solid #eee;
    }
    .back-btn {
        background:#27ae60;
        color:white;
        padding:8px 15px;
        border-radius:6px;
        text-decoration:none;
        margin-bottom:15px;
        display:inline-block;
    }
    .back-btn:hover {
        background:#1e8449;
    }
    .delete-btn {
        color: #fff;
        background: #e74c3c;
        padding: 5px 10px;
        border-radius: 5px;
        text-decoration: none;
        font-size: 0.9em;
        margin-left: 10px;
    }
    .delete-btn:hover {
        background: #c0392b;
    }
</style>
</head>
<body>
<?php include 'admin_sidebar.php'; ?>
<main>
    <a href="manage_user.php" class="back-btn">⬅ Back to Users</a>
    <h2>User Details</h2>
    <p><strong>ID:</strong> <?= htmlspecialchars($user['id']) ?></p>
    <p><strong>Name:</strong> <?= htmlspecialchars($user['username']) ?></p>
    <p><strong>Email:</strong> <?= htmlspecialchars($user['email']) ?></p>

    <?= $message ?>

    <h3>Enrolled Courses & Attendance</h3>
    <ul>
        <?php
        if ($courses->num_rows > 0) {
            while ($c = $courses->fetch_assoc()) {
                $stmt = $conn->prepare("SELECT total_classes, attended FROM attendance WHERE user_id=? AND course_id=?");
                $stmt->bind_param("ii", $user_id, $c['id']);
                $stmt->execute();
                $att = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                echo "<li><strong>".htmlspecialchars($c['course_name'])."</strong> 
                (Instructor: ".htmlspecialchars($c['instructor']).") 
                - Attendance: ".($att['attended'] ?? 0)."/".($att['total_classes'] ?? 0)."</li>";
            }
        } else {
            echo "<li>No enrolled courses found.</li>";
        }
        ?>
    </ul>

    <h3>📄 Submitted Assignments</h3>
    <ul>
    <?php
    $stmt = $conn->prepare("
        SELECT s.id, a.title, c.course_name, s.file, s.submitted_at
        FROM submissions s
        JOIN assignments a ON s.assignment_id = a.id
        JOIN courses c ON a.course_id = c.id
        WHERE s.user_id = ?
        ORDER BY s.submitted_at DESC
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $submitted = $stmt->get_result();
    $stmt->close();

    if ($submitted->num_rows > 0) {
        while ($s = $submitted->fetch_assoc()) {
            echo "<li>
                <strong>".htmlspecialchars($s['course_name'])."</strong> — 
                ".htmlspecialchars($s['title'])."<br>
                📅 Submitted: ".htmlspecialchars($s['submitted_at'])."<br>
                📎 <a href='uploads/".htmlspecialchars($s['file'])."' target='_blank'>View</a>
                <a href='user_detail.php?id=$user_id&delete_submission=".$s['id']."' class='delete-btn' onclick=\"return confirm('Are you sure you want to delete this submission?');\">Delete</a>
            </li>";
        }
    } else {
        echo "<li>No assignments submitted yet.</li>";
    }
    ?>
    </ul>

    <h3>Add Result</h3>
    <form method="POST">
        <div class="form-group">
            <label>Course</label>
            <select name="course_id" required>
                <option value="">-- Select Course --</option>
                <?php
                $stmt = $conn->prepare("
                    SELECT c.id, c.course_name
                    FROM enrollments e
                    JOIN courses c ON e.course_id=c.id
                    WHERE e.user_id=?
                ");
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                $user_courses = $stmt->get_result();
                while ($uc = $user_courses->fetch_assoc()) {
                    echo "<option value='{$uc['id']}'>".htmlspecialchars($uc['course_name'])."</option>";
                }
                $stmt->close();
                ?>
            </select>
        </div>
        <div class="form-group">
            <label>Exam Type</label>
            <input type="text" name="exam_type" required>
        </div>
        <div class="form-group">
            <label>Marks</label>
            <input type="number" name="marks" min="0" max="100" required>
        </div>
        <div class="form-group">
            <label>Grade</label>
            <input type="text" name="grade" required>
        </div>
        <button type="submit">Add Result</button>
    </form>
</main>
</body>
</html>
