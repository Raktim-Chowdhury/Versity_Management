<?php
// login.php (form)
session_start();
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php'); exit;
   
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1"/>
  <title>Login — Student</title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
   <div class="container">
    <div class="left">
     
      <img src="assets/school.gif" alt="side GIF" class="side-gif">
      <div class="slogan">Igniting the innovative self</div>
    </div>

    <div class="right">
      <div class="card">
        <h2>Login</h2>

        <?php if (!empty($_GET['m'])): ?>
          <div class="msg"><?php echo htmlspecialchars($_GET['m']); ?></div>
        <?php endif; ?>

        <form id="loginForm" method="post" action="login_process.php" onsubmit="return validateLogin();">
          <label>Email</label>
          <input name="email" id="login_email" type="email" placeholder="you@example.com" required>

          <label>Password</label>
          <input name="password" id="login_password" type="password" placeholder="Password" required>

          <button class="btn" type="submit">Login</button>

          <p class="small">Don't have an account? <a href="index.php">Register</a></p>
        </form>
      </div>
    </div>
  </div>

  <script src="assets/script.js"></script>
</body>
</html>
