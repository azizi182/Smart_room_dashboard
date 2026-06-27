<?php
session_start();
require_once "api/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$userId = $_SESSION["user_id"];
$userName = $_SESSION["user_name"];

// Get user's devices
$stmt = $conn->prepare("SELECT * FROM devices WHERE user_id = :user_id ORDER BY created_at DESC");
$stmt->bindParam(":user_id", $userId);
$stmt->execute();
$devices = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Devices | Smart Room System</title>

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
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 16px;
    }

    .topbar h1 {
      margin: 0;
      font-size: 28px;
    }

    .topbar p {
      margin: 8px 0 0;
      color: var(--text-muted);
    }

    .add-btn {
      background: var(--primary);
      color: white;
      text-decoration: none;
      padding: 12px 16px;
      border-radius: 12px;
      font-weight: bold;
      white-space: nowrap;
    }

    .device-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
      gap: 20px;
    }

    .device-card {
      background: var(--bg-card);
      padding: 22px;
      border-radius: 18px;
      box-shadow: 0 8px 20px var(--shadow);
      border: 1px solid var(--border-color);
    }

    .device-card h3 {
      margin: 0 0 10px;
    }

    .device-card p {
      color: var(--text-muted);
      margin: 6px 0;
    }

    .device-status {
      display: inline-block;
      margin: 12px 0;
      padding: 7px 10px;
      border-radius: 999px;
      background: rgba(22, 163, 74, 0.12);
      color: var(--success);
      font-size: 13px;
      font-weight: bold;
    }

    .open-btn {
      display: inline-block;
      margin-top: 10px;
      background: var(--primary);
      color: white;
      text-decoration: none;
      padding: 10px 14px;
      border-radius: 10px;
      font-size: 14px;
      font-weight: bold;
    }

    .empty-box {
      background: var(--bg-card);
      border-radius: 18px;
      padding: 30px;
      text-align: center;
      border: 1px solid var(--border-color);
      box-shadow: 0 8px 20px var(--shadow);
    }

    @media (max-width: 768px) {
      .layout {
        flex-direction: column;
      }

      .sidebar {
        width: 100%;
      }

      .topbar {
        flex-direction: column;
        align-items: flex-start;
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
        <a href="devices.php" class="active-link">Devices</a>
        <a href="profile.php">User Profile</a>
        <a href="logout.php">Logout</a>
      </nav>
    </div>

    <button class="theme-toggle" onclick="toggleTheme()" title="Toggle theme">
      <span class="toggle-circle" id="themeIcon">🌙</span>
    </button>
  </aside>

  <main class="main-content">

    <div class="topbar">
      <div>
        <h1>My Devices</h1>
        <p>Welcome, <?php echo htmlspecialchars($userName); ?>. Add or select your ESP32 device.</p>
      </div>

      <a href="add_device.php" class="add-btn">+ Add Device</a>
    </div>

    <?php if (count($devices) > 0) { ?>
      <div class="device-grid">
        <?php foreach ($devices as $device) { ?>
          <div class="device-card">
            <h3><?php echo htmlspecialchars($device["device_name"]); ?></h3>

            <p><strong>Device ID:</strong> <?php echo htmlspecialchars($device["device_id"]); ?></p>
            <p><strong>Location:</strong> <?php echo htmlspecialchars($device["location"]); ?></p>

            <span class="device-status"><?php echo htmlspecialchars($device["status"]); ?></span>

            <br>

            <a class="open-btn" href="dashboard.php?device_id=<?php echo urlencode($device["device_id"]); ?>">
              Open Dashboard
            </a>
          </div>
        <?php } ?>
      </div>
    <?php } else { ?>
      <div class="empty-box">
        <h2>No device added yet</h2>
        <p>Please add your ESP32 device first before viewing sensor dashboard.</p>
        <a href="add_device.php" class="add-btn">+ Add First Device</a>
      </div>
    <?php } ?>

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