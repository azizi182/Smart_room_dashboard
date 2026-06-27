<?php
session_start();
require_once "api/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$userId = $_SESSION["user_id"];
$message = "";

// Get latest user data
$stmt = $conn->prepare("SELECT * FROM users WHERE user_id = :user_id");
$stmt->bindParam(":user_id", $userId);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    session_destroy();
    header("Location: login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $userName = trim($_POST["name"]);
    $userEmail = trim($_POST["email"]);

    if (empty($userName) || empty($userEmail)) {
        $message = "Name and email cannot be empty.";
    } else {
        try {
            $update = $conn->prepare("
                UPDATE users
                SET user_name = :user_name,
                    user_email = :user_email
                WHERE user_id = :user_id
            ");

            $update->bindParam(":user_name", $userName);
            $update->bindParam(":user_email", $userEmail);
            $update->bindParam(":user_id", $userId);

            if ($update->execute()) {
                $_SESSION["user_name"] = $userName;
                $_SESSION["user_email"] = $userEmail;

                $message = "Profile updated successfully.";

                $stmt->execute();
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
            } else {
                $message = "Failed to update profile.";
            }
        } catch (PDOException $e) {
            $message = "Database error: " . $e->getMessage();
        }
    }
}

// Count user's devices
$countStmt = $conn->prepare("SELECT COUNT(*) AS total_devices FROM devices WHERE user_id = :user_id");
$countStmt->bindParam(":user_id", $userId);
$countStmt->execute();
$countData = $countStmt->fetch(PDO::FETCH_ASSOC);
$totalDevices = $countData["total_devices"];
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>User Profile | Smart Room System</title>

  <style>
    :root {
      --bg-main: #f4f7fb;
      --bg-card: #ffffff;
      --bg-sidebar: #111827;
      --bg-sidebar-hover: #1f2937;
      --text-main: #111827;
      --text-muted: #6b7280;
      --text-sidebar: #ffffff;
      --border-color: #e5e7eb;
      --primary: #2563eb;
      --success: #16a34a;
      --shadow: rgba(0, 0, 0, 0.08);
    }

    body.dark {
      --bg-main: #0f172a;
      --bg-card: #1e293b;
      --bg-sidebar: #020617;
      --bg-sidebar-hover: #1e293b;
      --text-main: #f8fafc;
      --text-muted: #cbd5e1;
      --text-sidebar: #ffffff;
      --border-color: #334155;
      --primary: #60a5fa;
      --success: #22c55e;
      --shadow: rgba(0, 0, 0, 0.35);
    }

    * {
      box-sizing: border-box;
    }

    body {
      margin: 0;
      font-family: Arial, sans-serif;
      background: var(--bg-main);
      color: var(--text-main);
      transition: 0.3s ease;
    }

    .layout {
      display: flex;
      min-height: 100vh;
    }

    .sidebar {
      width: 250px;
      background: var(--bg-sidebar);
      color: var(--text-sidebar);
      padding: 24px 18px;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
    }

    .sidebar h2 {
      margin: 0 0 30px;
      font-size: 24px;
    }

    .sidebar nav {
      display: flex;
      flex-direction: column;
      gap: 12px;
    }

    .sidebar nav a {
      color: var(--text-sidebar);
      text-decoration: none;
      padding: 12px 14px;
      border-radius: 10px;
      transition: 0.2s;
      font-size: 15px;
    }

    .sidebar nav a:hover,
    .sidebar nav a.active-link {
      background: var(--bg-sidebar-hover);
    }

    .theme-area {
      margin-top: 30px;
    }

    .theme-toggle {
      width: 76px;
      height: 38px;
      border: none;
      border-radius: 999px;
      background: #334155;
      padding: 4px;
      cursor: pointer;
      display: flex;
      align-items: center;
      transition: 0.3s ease;
    }

    .toggle-circle {
      width: 30px;
      height: 30px;
      border-radius: 50%;
      background: #ffffff;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 15px;
      transition: 0.3s ease;
      box-shadow: 0 4px 10px rgba(0,0,0,0.25);
    }

    body.dark .theme-toggle {
      background: #2563eb;
    }

    body.dark .toggle-circle {
      transform: translateX(38px);
    }

    .main-content {
      flex: 1;
      padding: 28px;
    }

    .topbar {
      background: var(--bg-card);
      padding: 24px;
      border-radius: 18px;
      box-shadow: 0 8px 20px var(--shadow);
      border: 1px solid var(--border-color);
      margin-bottom: 24px;
    }

    .topbar h1 {
      margin: 0;
      font-size: 28px;
    }

    .topbar p {
      margin: 8px 0 0;
      color: var(--text-muted);
    }

    .profile-layout {
      display: grid;
      grid-template-columns: 1fr 320px;
      gap: 22px;
      align-items: start;
    }

    .profile-card,
    .summary-card {
      background: var(--bg-card);
      padding: 26px;
      border-radius: 18px;
      box-shadow: 0 8px 20px var(--shadow);
      border: 1px solid var(--border-color);
    }

    .avatar {
      width: 82px;
      height: 82px;
      border-radius: 50%;
      background: var(--primary);
      color: white;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 34px;
      font-weight: bold;
      margin-bottom: 20px;
    }

    label {
      display: block;
      margin: 12px 0 6px;
      color: var(--text-muted);
      font-size: 14px;
      font-weight: bold;
    }

    input {
      width: 100%;
      padding: 12px;
      border-radius: 10px;
      border: 1px solid var(--border-color);
      background: var(--bg-main);
      color: var(--text-main);
      outline: none;
    }

    input:focus {
      border-color: var(--primary);
    }

    .save-btn {
      margin-top: 22px;
      padding: 13px 22px;
      border: none;
      border-radius: 12px;
      background: var(--primary);
      color: white;
      font-weight: bold;
      cursor: pointer;
    }

    .save-btn:hover {
      opacity: 0.9;
    }

    .message {
      background: rgba(22, 163, 74, 0.12);
      color: var(--success);
      padding: 12px 14px;
      border-radius: 12px;
      margin-bottom: 18px;
      font-weight: bold;
    }

    .summary-card h3 {
      margin-top: 0;
    }

    .summary-item {
      padding: 14px 0;
      border-bottom: 1px solid var(--border-color);
    }

    .summary-item:last-child {
      border-bottom: none;
    }

    .summary-item span {
      color: var(--text-muted);
      font-size: 14px;
    }

    .summary-item strong {
      display: block;
      margin-top: 6px;
      font-size: 20px;
    }

    .device-btn {
      display: inline-block;
      margin-top: 18px;
      background: var(--primary);
      color: white;
      text-decoration: none;
      padding: 12px 14px;
      border-radius: 12px;
      font-weight: bold;
      font-size: 14px;
    }

    @media (max-width: 900px) {
      .profile-layout {
        grid-template-columns: 1fr;
      }
    }

    @media (max-width: 768px) {
      .layout {
        flex-direction: column;
      }

      .sidebar {
        width: 100%;
      }

      .main-content {
        padding: 18px;
      }
    }
  </style>
</head>
<body>

<div class="layout">

  <aside class="sidebar">
    <div>
      <h2>Smart Room</h2>

      <nav>
        <a href="devices.php">Devices</a>
        <a href="profile.php" class="active-link">User Profile</a>
        <a href="logout.php">Logout</a>
      </nav>
    </div>

    <div class="theme-area">
      <button class="theme-toggle" onclick="toggleTheme()" title="Toggle theme">
        <span class="toggle-circle" id="themeIcon">🌙</span>
      </button>
    </div>
  </aside>

  <main class="main-content">

    <section>
      <div class="topbar">
        <h1>User Profile</h1>
        <p>Manage your account information and view your device summary.</p>
      </div>

      <?php if (!empty($message)) { ?>
        <div class="message"><?php echo htmlspecialchars($message); ?></div>
      <?php } ?>

      <div class="profile-layout">

        <form action="profile.php" method="POST" class="profile-card">
          <div class="avatar">
            <?php echo strtoupper(substr($user["user_name"], 0, 1)); ?>
          </div>

          <label>Full Name</label>
          <input type="text" name="name" value="<?php echo htmlspecialchars($user["user_name"]); ?>">

          <label>Email</label>
          <input type="email" name="email" value="<?php echo htmlspecialchars($user["user_email"]); ?>">

          <label>Role</label>
          <input type="text" value="System User" readonly>

          <button type="submit" class="save-btn">Update Profile</button>
        </form>

        <div class="summary-card">
          <h3>Account Summary</h3>

          <div class="summary-item">
            <span>User ID</span>
            <strong><?php echo htmlspecialchars($user["user_id"]); ?></strong>
          </div>

          <div class="summary-item">
            <span>Total Devices</span>
            <strong><?php echo htmlspecialchars($totalDevices); ?></strong>
          </div>

          <div class="summary-item">
            <span>Registered At</span>
            <strong style="font-size:15px;"><?php echo htmlspecialchars($user["created_at"]); ?></strong>
          </div>

          <a href="devices.php" class="device-btn">View My Devices</a>
        </div>

      </div>
    </section>

  </main>
</div>

<script>
  function toggleTheme() {
    document.body.classList.toggle("dark");

    const icon = document.getElementById("themeIcon");

    if (document.body.classList.contains("dark")) {
      localStorage.setItem("theme", "dark");
      icon.textContent = "☀️";
    } else {
      localStorage.setItem("theme", "light");
      icon.textContent = "🌙";
    }
  }

  window.onload = function () {
    const savedTheme = localStorage.getItem("theme");
    const icon = document.getElementById("themeIcon");

    if (savedTheme === "dark") {
      document.body.classList.add("dark");
      icon.textContent = "☀️";
    } else {
      icon.textContent = "🌙";
    }
  };
</script>

</body>
</html>