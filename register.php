<?php
// Later you can add register backend here
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Register | Smart Room System</title>
  <link rel="stylesheet" href="style.css">
</head>
<body class="auth-body">

  <div class="auth-container">
    <h2>Create Account</h2>
    <p>Register to use Smart Room System</p>

    <form action="login.php" method="POST">
      <label>Full Name</label>
      <input type="text" name="name" placeholder="Enter full name" required>

      <label>Email</label>
      <input type="email" name="email" placeholder="Enter email" required>

      <label>Password</label>
      <input type="password" name="password" placeholder="Enter password" required>

      <label>Confirm Password</label>
      <input type="password" name="confirm_password" placeholder="Confirm password" required>

      <button type="submit">Register</button>
    </form>

    <p class="auth-link">
      Already have an account?
      <a href="login.php">Login here</a>
    </p>
  </div>

</body>
</html>