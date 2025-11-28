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

// Fetch assignments
$assignments = $conn->query("
    SELECT a.id, c.course_name, a.title, a.description, a.file
    FROM assignments a
    JOIN courses c ON a.course_id = c.id
    ORDER BY a.created_at DESC
");

// Handle file submission by student
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_assignment'])) {
    $assignment_id = intval($_POST['assignment_id']);

    if (isset($_FILES['assignment_file']) && $_FILES['assignment_file']['error'] == 0) {
        $file_name = time() . "_" . basename($_FILES['assignment_file']['name']);
        if (move_uploaded_file($_FILES['assignment_file']['tmp_name'], "uploads/" . $file_name)) {
            // Save submission record (optional)
            $stmt = $conn->prepare("INSERT INTO submissions (assignment_id, user_id, file, submitted_at) VALUES (?, ?, ?, NOW())");
            $stmt->bind_param("iis", $assignment_id, $user_id, $file_name);
            $stmt->execute();
            $stmt->close();
            $message = "✅ Assignment submitted successfully!";
        } else {
            $message = "❌ Failed to upload file.";
        }
    } else {
        $message = "⚠️ Please select a file to upload.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Assignments</title>
<link rel="stylesheet" href="assets/dashboard.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
body { font-family: Arial, sans-serif; margin:0; padding:0; display:flex; }
main { margin-left:260px; padding:25px; width:calc(100% - 300px); min-height:100vh; }
h2, h3 { margin-bottom:15px; }

/* === Assignment Form === */
.assignment-form {
    background:#f7faff;
    padding:20px;
    border-radius:8px;
    box-shadow:0 2px 6px rgba(0,0,0,0.1);
    margin-bottom:20px;
    width: 60%;
    margin-right: 60px; /* moved slightly right */
}
.assignment-form label { font-weight:bold; display:block; margin-bottom:5px; }
.assignment-form input, .assignment-form select { padding:8px; width:100%; margin-bottom:10px; border:1px solid #ccc; border-radius:5px; }
.assignment-form button { padding:10px; background:#3498db; color:#fff; border:none; border-radius:5px; cursor:pointer; }
.assignment-form button:hover { background:#2980b9; }

/* === Scrollable Assignment List === */
.assignment-list { max-height:400px; overflow-y:auto; border:1px solid #ddd; border-radius:6px; padding:0 10px; margin-right:50px; } /* aligned with form */
.assignment-table { width:100%; border-collapse:collapse; }
.assignment-table th, .assignment-table td { border-bottom:1px solid #ddd; padding:10px; text-align:left; }
.assignment-table th { background:#3498db; color:#fff; position:sticky; top:0; }
.assignment-table tr:nth-child(even) { background:#f2f2f2; }
.assignment-table a { color:#3498db; text-decoration:none; }
.assignment-table a:hover { text-decoration:underline; }
</style>
<?php include 'sidebar.php'; ?>
<main>
    <h2>📄 Assignments</h2>

    <?php if($message): ?>
        <p style="background:#d1f7d1; padding:10px; border-radius:6px;"><?php echo $message; ?></p>
    <?php endif; ?>

    <!-- Assignment Submission Form -->
    <form method="POST" enctype="multipart/form-data" class="assignment-form">
        <h3>Submit Assignment</h3>
        <label>Select Assignment:</label>
        <select name="assignment_id" required>
            <option value="">-- Select Assignment --</option>
            <?php while($a = $assignments->fetch_assoc()): ?>
                <option value="<?php echo $a['id']; ?>">
                    <?php echo htmlspecialchars($a['course_name']." | ".$a['title']); ?>
                </option>
            <?php endwhile; ?>
        </select>

        <label>Upload File:</label>
        <input type="file" name="assignment_file" required>

        <button type="submit" name="submit_assignment">Submit</button>
    </form>

    <!-- Assignment List -->
    <h3>📋 All Assignments</h3>
    <div class="assignment-list">
        <table class="assignment-table">
            <tr>
                <th>Course</th>
                <th>Title</th>
                <th>Description</th>
                <th>View File</th>
            </tr>
            <?php
            // Re-fetch assignments for the list
            $assignments_list = $conn->query("
                SELECT a.id, c.course_name, a.title, a.description, a.file
                FROM assignments a
                JOIN courses c ON a.course_id = c.id
                ORDER BY a.created_at DESC
            ");
            while($row = $assignments_list->fetch_assoc()):
            ?>
            <tr>
                <td><?php echo htmlspecialchars($row['course_name']); ?></td>
                <td><?php echo htmlspecialchars($row['title']); ?></td>
                <td><?php echo htmlspecialchars($row['description']); ?></td>
                <td>
                    <?php if($row['file']): ?>
                        <a href="uploads/<?php echo $row['file']; ?>" target="_blank">View</a>
                    <?php else: ?>
                        N/A
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>
</main>
</body>
</html>
