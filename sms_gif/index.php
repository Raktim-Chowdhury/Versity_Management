<?php
// index.php (register)
session_start();
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php'); exit;
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Register — Student</title>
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
        <h2>Create account</h2>

        <?php if (!empty($_GET['m'])): ?>
          <div class="msg"><?php echo htmlspecialchars($_GET['m']); ?></div>
        <?php endif; ?>

        <form id="registerForm" method="post" action="register.php" onsubmit="return validateRegister();">
          <label>Username</label>
          <input name="username" id="username" type="text" placeholder="Your name" required>

          <label>Email</label>
          <input name="email" id="email" type="email" placeholder="you@example.com" required>

          <label>Password</label>
          <input name="password" id="password" type="password" placeholder="At least 6 characters" required>

          <label>Confirm Password</label>
          <input name="confirm_password" id="confirm_password" type="password" placeholder="Repeat password" required>

          <button class="btn" type="submit">Register</button>

          <p class="small">Already registered? <a href="login.php">Login here</a></p>
        </form>
      </div>
    </div>
  </div>

  <script src="assets/script.js"></script>
</body>
</html>
