<?php
// Later you can add login session checking here
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Login | Smart Room System</title>
  <link rel="stylesheet" href="style.css">
</head>
<body class="auth-body">

  <div class="auth-container">
    <h2>Smart Room System</h2>
    <p>Login to monitor your IoT sensors</p>

    <form action="dashboard.php" method="POST">
      <label>Email</label>
      <input type="email" name="email" placeholder="Enter email" required>

      <label>Password</label>
      <input type="password" name="password" placeholder="Enter password" required>

      <button type="submit">Login</button>
    </form>

    <p class="auth-link">
      Don't have an account?
      <a href="register.php">Register here</a>
    </p>
  </div>

</body>
</html>