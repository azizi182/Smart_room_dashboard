<?php
session_start();
require_once "api/db.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST["name"]);
    $email = trim($_POST["email"]);
    $password = $_POST["password"];
    $confirm_password = $_POST["confirm_password"];

    if (empty($name) || empty($email) || empty($password) || empty($confirm_password)) {
        $message = "Please fill in all fields.";
    } elseif ($password !== $confirm_password) {
        $message = "Password and confirm password do not match.";
    } else {
        try {
            $check = $conn->prepare("SELECT * FROM users WHERE user_email = :email");
            $check->bindParam(":email", $email);
            $check->execute();

            if ($check->rowCount() > 0) {
                $message = "Email already registered.";
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                $stmt = $conn->prepare("
                    INSERT INTO users (user_name, user_email, user_password)
                    VALUES (:name, :email, :password)
                ");

                $stmt->bindParam(":name", $name);
                $stmt->bindParam(":email", $email);
                $stmt->bindParam(":password", $hashed_password);

                if ($stmt->execute()) {
                    header("Location: login.php?registered=success");
                    exit();
                } else {
                    $message = "Registration failed.";
                }
            }
        } catch (PDOException $e) {
            $message = "Database error: " . $e->getMessage();
        }
    }
}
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

    <?php if (!empty($message)) { ?>
      <p style="color:red; margin-bottom:10px;"><?php echo $message; ?></p>
    <?php } ?>

    <form action="register.php" method="POST">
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