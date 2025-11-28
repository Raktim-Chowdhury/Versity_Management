<?php
session_start();
require 'config.php';

if (!isset($_SESSION['email']) || $_SESSION['email'] !== 'admin@gmail.com') {
    header('Location: login.php');
    exit;
}

// Fetch all users
$result = $conn->query("SELECT id, username, email, role FROM users");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Users</title>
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
    h2 {
        color:#333;
        margin-bottom:20px;
    }
    table {
        width:100%;
        border-collapse:collapse;
        border-radius:8px;
        overflow:hidden;
        background:#fff;
    }
    th, td {
        padding:12px;
        border-bottom:1px solid #ddd;
        text-align:left;
    }
    th {
        background:#3498db;
        color:#fff;
        font-weight:600;
    }
    tr:hover {
        background:#f4faff;
    }
    .btn {
        background:#3498db;
        color:#fff;
        padding:6px 12px;
        text-decoration:none;
        border-radius:5px;
        transition:background 0.2s;
    }
    .btn:hover {
        background:#2980b9;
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
</style>
</head>
<body>
<?php include 'admin_sidebar.php'; ?>
<main>
    <a href="admin.php" class="back-btn">⬅ Back to Dashboard</a>
    <h2>All Users</h2>

    <table>
        <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Email</th>
            <th>Role</th>
            <th>Action</th>
        </tr>
        <?php while($row = $result->fetch_assoc()): ?>
        <tr>
            <td><?= $row['id'] ?></td>
            <td><?= htmlspecialchars($row['username']) ?></td>
            <td><?= htmlspecialchars($row['email']) ?></td>
            <td><?= htmlspecialchars($row['role']) ?></td>
            <td>
                <a href="user_detail.php?id=<?= $row['id'] ?>" class="btn">View Details</a>
            </td>
        </tr>
        <?php endwhile; ?>
    </table>
</main>

</body>
</html>
