<?php
session_start();
require 'config.php';

// Only admin access
if (!isset($_SESSION['email']) || $_SESSION['email'] !== 'admin@gmail.com') {
    header('Location: login.php');
    exit;
}

$message = "";
$edit_mode = false;
$edit_id = 0;
$title_value = "";
$date_value = "";

// Handle delete request
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    $conn->query("DELETE FROM announcements WHERE id=$delete_id");
    $message = "🗑️ Announcement deleted successfully!";
}

// Handle edit request: populate form
if (isset($_GET['edit_id'])) {
    $edit_id = intval($_GET['edit_id']);
    $result = $conn->query("SELECT * FROM announcements WHERE id=$edit_id")->fetch_assoc();
    if ($result) {
        $edit_mode = true;
        $title_value = $result['title'];
        $date_value = $result['announcement_date'];
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $announcement_date = $_POST['announcement_date'];

    if (isset($_POST['edit_id']) && !empty($_POST['edit_id'])) {
        // Update existing announcement
        $edit_id = intval($_POST['edit_id']);
        $stmt = $conn->prepare("UPDATE announcements SET title=?, announcement_date=? WHERE id=?");
        $stmt->bind_param("ssi", $title, $announcement_date, $edit_id);
        if ($stmt->execute()) {
            $message = "✏️ Announcement updated successfully!";
        } else {
            $message = "❌ Error: " . $conn->error;
        }
        $stmt->close();
    } else {
        // Insert new announcement
        $stmt = $conn->prepare("INSERT INTO announcements (title, announcement_date) VALUES (?, ?)");
        $stmt->bind_param("ss", $title, $announcement_date);
        if ($stmt->execute()) {
            $message = "✅ Announcement added successfully!";
        } else {
            $message = "❌ Error: " . $conn->error;
        }
        $stmt->close();
    }
}

// Fetch all announcements
$announcements = $conn->query("SELECT * FROM announcements ORDER BY created_at DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin - Announcements</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
body {font-family: Arial, sans-serif; background: #f9f9f9; margin: 0; padding: 0; display: flex;}
main {margin-left: 260px; background: #fff; border-radius: 10px; padding: 25px; width: calc(100% - 300px); min-height: 100vh; box-sizing: border-box; box-shadow: 0 0 10px rgba(0,0,0,0.1);}
h2, h3 {color: #333; margin-bottom: 15px;}

/* Form styling */
.course-form {display: flex; flex-direction: column; gap: 10px; margin-bottom: 25px; background: #f7faff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 6px rgba(0,0,0,0.1);}
.course-form label {font-weight: bold;}
.course-form input {padding: 8px; border: 1px solid #ccc; border-radius: 5px;}
.course-form button {background: #3498db; color: #fff; padding: 10px; border: none; border-radius: 5px; cursor: pointer;}
.course-form button:hover {background: #2980b9;}

/* Scrollable list */
.announcement-list {max-height: 400px; overflow-y: auto; border: 1px solid #ddd; border-radius: 6px;}

/* Table */
.course-table {width: 100%; border-collapse: collapse;}
.course-table th, .course-table td {border-bottom: 1px solid #ddd; padding: 10px; text-align: left;}
.course-table th {background: #3498db; color: #fff; position: sticky; top: 0;}
.course-table tr:nth-child(even) {background: #f2f2f2;}
.course-table td.actions {display: flex; gap: 10px;}
.course-table td.actions a {padding: 5px 10px; border-radius: 5px; font-size: 0.9em; text-decoration: none; color: #fff;}
.course-table td.actions a.delete-btn {background: #e74c3c;}
.course-table td.actions a.delete-btn:hover {background: #c0392b;}
.course-table td.actions a.edit-btn {background: #f39c12;}
.course-table td.actions a.edit-btn:hover {background: #d35400;}
</style>
<?php include 'admin_sidebar.php'; ?>
<main>
<h2>📢 <?php echo $edit_mode ? "Edit Announcement" : "Add New Announcement"; ?></h2>

<?php if(isset($message) && $message): ?>
<p style="color:#2c3e50; background:#d1f7d1; padding:10px; border-radius:8px;"><?php echo $message; ?></p>
<?php endif; ?>

<form method="POST" class="course-form">
    <label>Title:</label>
    <input type="text" name="title" value="<?php echo htmlspecialchars($title_value); ?>" required>

    <label>Date:</label>
    <input type="date" name="announcement_date" value="<?php echo $date_value; ?>" required>

    <?php if($edit_mode): ?>
        <input type="hidden" name="edit_id" value="<?php echo $edit_id; ?>">
    <?php endif; ?>

    <button type="submit"><?php echo $edit_mode ? "Update Announcement" : "Add Announcement"; ?></button>
</form>

<h3>📋 All Announcements</h3>
<div class="announcement-list">
    <table class="course-table">
        <tr>
            <th>ID</th>
            <th>Title</th>
            <th>Date</th>
            <th>Actions</th>
        </tr>
        <?php while($a = $announcements->fetch_assoc()): ?>
        <tr>
            <td><?php echo $a['id']; ?></td>
            <td><?php echo htmlspecialchars($a['title']); ?></td>
            <td><?php echo $a['announcement_date']; ?></td>
            <td class="actions">
                <a href="?edit_id=<?php echo $a['id']; ?>" class="edit-btn">Edit</a>
                <a href="?delete_id=<?php echo $a['id']; ?>" class="delete-btn" onclick="return confirm('Are you sure you want to delete this announcement?');">Delete</a>
            </td>
        </tr>
        <?php endwhile; ?>
    </table>
</div>
</main>
</body>
</html>
