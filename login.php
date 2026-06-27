<?php
session_start();
require_once "api/db.php";

$message = "";

if (isset($_GET["registered"]) && $_GET["registered"] == "success") {
    $message = "Registration successful. Please login.";
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST["email"]);
    $password = $_POST["password"];

    if (empty($email) || empty($password)) {
        $message = "Please enter email and password.";
    } else {
        try {
            $stmt = $conn->prepare("SELECT * FROM users WHERE user_email = :email");
            $stmt->bindParam(":email", $email);
            $stmt->execute();

            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user["user_password"])) {
                $_SESSION["user_id"] = $user["user_id"];
                $_SESSION["user_name"] = $user["user_name"];
                $_SESSION["user_email"] = $user["user_email"];

                header("Location: dashboard.php");
                exit();
            } else {
                $message = "Invalid email or password.";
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
  <title>Login | Smart Room System</title>
  <link rel="stylesheet" href="style.css">
</head>
<body class="auth-body">

  <div class="auth-container">
    <h2>Smart Room System</h2>
    <p>Login to monitor your IoT sensors</p>

    <?php if (!empty($message)) { ?>
      <p style="color:red; margin-bottom:10px;"><?php echo $message; ?></p>
    <?php } ?>

    <form action="login.php" method="POST">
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