<?php
session_start();
require 'config.php';

// Admin check
if (!isset($_SESSION['email']) || $_SESSION['email'] !== 'admin@gmail.com') {
    header('Location: login.php');
    exit;
}

$message = "";

// Handle Add Course
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_course'])) {
    $course_name = trim($_POST['course_name']);
    $instructor = trim($_POST['instructor']);
    $credit = intval($_POST['credit']);

    if (!empty($course_name)) {
        $stmt = $conn->prepare("INSERT INTO courses (course_name, instructor, credit) VALUES (?, ?, ?)");
        $stmt->bind_param("ssi", $course_name, $instructor, $credit);
        if ($stmt->execute()) {
            $message = "✅ Course added successfully!";
        } else {
            $message = "❌ Error: " . $conn->error;
        }
        $stmt->close();
    } else {
        $message = "⚠️ Please fill out the course name.";
    }
}

// Handle Delete
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    $stmt = $conn->prepare("DELETE FROM courses WHERE id = ?");
    $stmt->bind_param("i", $delete_id);
    if ($stmt->execute()) {
        $message = "✅ Course deleted successfully!";
    } else {
        $message = "❌ Error: " . $conn->error;
    }
    $stmt->close();
}

// Fetch all courses
$courses = $conn->query("SELECT * FROM courses ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin - Courses</title>
<link rel="stylesheet" href="assets/dashboard.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
body {font-family: Arial, sans-serif; background:#f9f9f9; margin:0; padding:0; display:flex;}
main {margin-left:260px; background:#fff; border-radius:10px; padding:25px; width:calc(100% - 300px); min-height:100vh; box-shadow:0 0 10px rgba(0,0,0,0.1); box-sizing:border-box;}
h2, h3 {color:#333; margin-bottom:15px;}

/* Form Styling */
.course-form {display:flex; flex-direction:column; gap:10px; margin-bottom:25px; background:#f7faff; padding:20px; border-radius:8px; box-shadow:0 2px 6px rgba(0,0,0,0.1);}
.course-form label {font-weight:bold; color:#333;}
.course-form input {padding:8px; border:1px solid #ccc; border-radius:5px; width:100%;}
.course-form button {background:#3498db; color:#fff; padding:10px; border:none; border-radius:5px; cursor:pointer; width:150px;}
.course-form button:hover {background:#2980b9;}

/* Scrollable Table */
.course-list {max-height:400px; overflow-y:auto; border:1px solid #ddd; border-radius:6px; margin-top:15px;}
.course-table {width:100%; border-collapse:collapse; background:#fff;}
.course-table th, .course-table td {border-bottom:1px solid #ddd; padding:10px; text-align:left;}
.course-table th {background:#3498db; color:#fff; position:sticky; top:0;}
.course-table tr:nth-child(even) {background:#f2f2f2;}
.course-table a, .course-table button {text-decoration:none; color:#fff; background:#3498db; padding:5px 10px; border:none; border-radius:5px; cursor:pointer; margin-right:5px;}
.course-table a:hover, .course-table button:hover {background:#2980b9;}
</style>
<?php include 'admin_sidebar.php'; ?>
<main>
<h2>📚 Add New Course</h2>

<?php if($message): ?>
<p style="color:#2c3e50; background:#d1f7d1; padding:10px; border-radius:8px;">
    <?php echo $message; ?>
</p>
<?php endif; ?>

<!-- Add Course Form -->
<form method="POST" class="course-form">
    <label>Course Name:</label>
    <input type="text" name="course_name" required>

    <label>Instructor:</label>
    <input type="text" name="instructor">

    <label>Credit:</label>
    <input type="number" name="credit" min="1" max="6" value="3">

    <button type="submit" name="add_course">Add Course</button>
</form>

<!-- Scrollable Course List -->
<h3>📋 All Courses</h3>
<div class="course-list">
    <table class="course-table">
        <tr>
            <th>ID</th>
            <th>Course Name</th>
            <th>Instructor</th>
            <th>Credit</th>
            <th>Actions</th>
        </tr>
        <?php while($c = $courses->fetch_assoc()): ?>
        <tr>
            <td><?= $c['id'] ?></td>
            <td><?= htmlspecialchars($c['course_name']) ?></td>
            <td><?= htmlspecialchars($c['instructor']) ?></td>
            <td><?= $c['credit'] ?></td>
            <td>
                <!-- Edit Button -->
                <a href="edit_course.php?id=<?= $c['id'] ?>"><i class="fa-solid fa-pen-to-square"></i> Edit</a>
                <!-- Delete Button -->
                <a href="?delete_id=<?= $c['id'] ?>" onclick="return confirm('Are you sure to delete this course?');">
                    <i class="fa-solid fa-trash"></i> Delete
                </a>
            </td>
        </tr>
        <?php endwhile; ?>
    </table>
</div>
</main>
</body>
</html>
