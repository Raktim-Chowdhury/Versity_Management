<?php
// logout.php
session_start();
session_unset();
session_destroy();
header('Location: login.php?m=' . urlencode('Logged out successfully.'));
exit;
