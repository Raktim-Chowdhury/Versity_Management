<?php
session_start();
require 'config.php';

// Only admin access
if (!isset($_SESSION['email']) || $_SESSION['email'] !== 'admin@gmail.com') {
    header('Location: login.php');
    exit;
}

// Handle delete request
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);

    // Delete file from server if exists
    $fileResult = $conn->query("SELECT file FROM assignments WHERE id=$delete_id")->fetch_assoc();
    if ($fileResult && !empty($fileResult['file']) && file_exists("uploads/".$fileResult['file'])) {
        unlink("uploads/".$fileResult['file']);
    }

    // Delete record
    $conn->query("DELETE FROM assignments WHERE id=$delete_id");
    $message = "🗑️ Assignment deleted successfully!";
}

// Fetch courses for dropdown
$courses = $conn->query("SELECT id, course_name FROM courses ORDER BY course_name ASC");

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $course_id = intval($_POST['course_id']);
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $submission_date = $_POST['submission_date'];

    // Handle file upload
    $file_name = "";
    if (isset($_FILES['assignment_file']) && $_FILES['assignment_file']['error'] == 0) {
        if (!is_dir("uploads")) {
            mkdir("uploads", 0777, true); // create folder if not exists
        }
        $file_name = time() . "_" . basename($_FILES['assignment_file']['name']);
        move_uploaded_file($_FILES['assignment_file']['tmp_name'], "uploads/" . $file_name);
    }

    $stmt = $conn->prepare("INSERT INTO assignments (course_id, title, description, submission_date, file) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issss", $course_id, $title, $description, $submission_date, $file_name);
    if ($stmt->execute()) {
        $message = "✅ Assignment added successfully!";
    } else {
        $message = "❌ Error: " . $conn->error;
    }
    $stmt->close();
}

// Fetch all assignments
$assignments = $conn->query("SELECT a.*, c.course_name FROM assignments a JOIN courses c ON a.course_id = c.id ORDER BY a.created_at DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin - Assignments</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
body {
    font-family: Arial, sans-serif;
    background: #f9f9f9;
    margin: 0;
    padding: 0;
    display: flex;
}

/* Sidebar offset */
main {
    margin-left: 260px;
    background: #fff;
    border-radius: 10px;
    padding: 25px;
    width: calc(100% - 300px);
    min-height: 100vh;
    box-shadow: 0 0 10px rgba(0,0,0,0.1);
    box-sizing: border-box;
}

h2, h3 {
    color: #333;
    margin-bottom: 15px;
}

/* === Form Styling === */
.course-form {
    display: flex;
    flex-direction: column;
    gap: 10px;
    margin-bottom: 25px;
    background: #f7faff;
    padding: 20px;
    border-radius: 8px;
    box-shadow: 0 2px 6px rgba(0,0,0,0.1);
}
.course-form label {
    font-weight: bold;
    color: #333;
}
.course-form input, .course-form select, .course-form textarea {
    padding: 8px;
    border: 1px solid #ccc;
    border-radius: 5px;
    width: 100%;
}
.course-form button {
    background: #3498db;
    color: #fff;
    padding: 10px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
}
.course-form button:hover {
    background: #2980b9;
}

/* === Scrollable Assignment List === */
.assignment-list {
    max-height: 400px;         /* fixed height for scroll */
    overflow-y: auto;
    margin-top: 15px;
    border: 1px solid #ddd;
    border-radius: 6px;
}

/* Table Styling */
.course-table {
    width: 100%;
    border-collapse: collapse;
    background: #fff;
}
.course-table th, .course-table td {
    border-bottom: 1px solid #ddd;
    padding: 10px;
    text-align: left;
}
.course-table th {
    background: #3498db;
    color: #fff;
    position: sticky;
    top: 0;                    /* keeps header visible when scrolling */
}
.course-table tr:nth-child(even) {
    background: #f2f2f2;
}

/* Actions column */
.course-table td.actions {
    display: flex;
    gap: 10px;
    align-items: center;
}
.course-table td.actions a.delete-btn {
    background: #e74c3c;
    color: #fff;
    padding: 5px 10px;
    border-radius: 5px;
    text-decoration: none;
    font-size: 0.9em;
    transition: 0.2s;
}
.course-table td.actions a.delete-btn:hover {
    background: #c0392b;
}
.course-table a {
    color: #3498db;
    text-decoration: none;
}
.course-table a:hover {
    text-decoration: underline;
}
</style>
<?php include 'admin_sidebar.php'; ?>
<main>
    <h2>📄 Add New Assignment</h2>

    <?php if(isset($message) && $message): ?>
        <p style="color:#2c3e50; background:#d1f7d1; padding:10px; border-radius:8px;">
            <?php echo $message; ?>
        </p>
    <?php endif; ?>

    <!-- Form -->
    <form method="POST" enctype="multipart/form-data" class="course-form">
        <label>Course:</label>
        <select name="course_id" required>
            <option value="">Select Course</option>
            <?php while($c = $courses->fetch_assoc()): ?>
                <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['course_name']); ?></option>
            <?php endwhile; ?>
        </select>

        <label>Title:</label>
        <input type="text" name="title" required>

        <label>Description:</label>
        <textarea name="description"></textarea>

        <label>Submission Date:</label>
        <input type="date" name="submission_date" required>

        <label>Upload File:</label>
        <input type="file" name="assignment_file">

        <button type="submit">Add Assignment</button>
    </form>

    <!-- Scrollable Assignment List -->
    <h3>📋 All Assignments</h3>
    <div class="assignment-list">
        <table class="course-table">
            <tr>
                <th>ID</th>
                <th>Course</th>
                <th>Title</th>
                <th>Submission Date</th>
                <th>File & Actions</th>
            </tr>
            <?php while($a = $assignments->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $a['id']; ?></td>
                    <td><?php echo htmlspecialchars($a['course_name']); ?></td>
                    <td><?php echo htmlspecialchars($a['title']); ?></td>
                    <td><?php echo $a['submission_date']; ?></td>
                    <td class="actions">
                        <?php if($a['file']): ?>
                            <a href="uploads/<?php echo $a['file']; ?>" target="_blank">View File</a>
                        <?php else: ?>
                            N/A
                        <?php endif; ?>
                        <a href="?delete_id=<?php echo $a['id']; ?>" class="delete-btn" onclick="return confirm('Are you sure you want to delete this assignment?');">
                            Delete
                        </a>
                    </td>
                </tr>
            <?php endwhile; ?>
        </table>
    </div>
</main>
</body>
</html>
