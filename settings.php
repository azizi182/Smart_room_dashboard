<?php
session_start();
require_once "api/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$userId = $_SESSION["user_id"];

if (!isset($_GET["device_id"]) || empty($_GET["device_id"])) {
    header("Location: devices.php");
    exit();
}

$deviceId = $_GET["device_id"];

// Check device belongs to logged-in user
$stmt = $conn->prepare("
    SELECT * FROM devices
    WHERE device_id = :device_id
    AND user_id = :user_id
");

$stmt->bindParam(":device_id", $deviceId);
$stmt->bindParam(":user_id", $userId);
$stmt->execute();

$device = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$device) {
    header("Location: devices.php");
    exit();
}

// Get settings
$stmt = $conn->prepare("
    SELECT * FROM device_settings
    WHERE device_id = :device_id
");

$stmt->bindParam(":device_id", $deviceId);
$stmt->execute();

$settings = $stmt->fetch(PDO::FETCH_ASSOC);

// If settings not exist, create default setting
if (!$settings) {
    $insert = $conn->prepare("
        INSERT INTO device_settings
        (device_id, temp_limit, humidity_limit, sound_limit, light_limit, warning_required, buzzer_enabled, upload_interval)
        VALUES
        (:device_id, 35, 80, 1000, 11, 2, 'Enable', 5)
    ");
    $insert->bindParam(":device_id", $deviceId);
    $insert->execute();

    $stmt->execute();
    $settings = $stmt->fetch(PDO::FETCH_ASSOC);
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $temp_limit = $_POST["temp_limit"];
    $humidity_limit = $_POST["humidity_limit"];
    $sound_limit = $_POST["sound_limit"];
    $light_limit = $_POST["light_limit"];
    $warning_required = $_POST["warning_required"];
    $buzzer_enabled = $_POST["buzzer_enabled"];
    $upload_interval = $_POST["upload_interval"];

    try {
        $update = $conn->prepare("
            UPDATE device_settings
            SET
                temp_limit = :temp_limit,
                humidity_limit = :humidity_limit,
                sound_limit = :sound_limit,
                light_limit = :light_limit,
                warning_required = :warning_required,
                buzzer_enabled = :buzzer_enabled,
                upload_interval = :upload_interval,
                updated_at = CURRENT_TIMESTAMP
            WHERE device_id = :device_id
        ");

        $update->bindParam(":temp_limit", $temp_limit);
        $update->bindParam(":humidity_limit", $humidity_limit);
        $update->bindParam(":sound_limit", $sound_limit);
        $update->bindParam(":light_limit", $light_limit);
        $update->bindParam(":warning_required", $warning_required);
        $update->bindParam(":buzzer_enabled", $buzzer_enabled);
        $update->bindParam(":upload_interval", $upload_interval);
        $update->bindParam(":device_id", $deviceId);

        if ($update->execute()) {
            $message = "Settings updated successfully.";

            $stmt->execute();
            $settings = $stmt->fetch(PDO::FETCH_ASSOC);
        } else {
            $message = "Failed to update settings.";
        }
    } catch (PDOException $e) {
        $message = "Database error: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Settings | Smart Room System</title>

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

    .back-link {
      color: var(--primary);
      text-decoration: none;
      font-weight: bold;
      font-size: 14px;
      display: inline-block;
      margin-bottom: 18px;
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

    .device-info {
      margin-top: 10px;
      display: flex;
      flex-wrap: wrap;
      gap: 10px;
    }

    .device-badge {
      display: inline-block;
      padding: 8px 12px;
      border-radius: 999px;
      background: rgba(37, 99, 235, 0.12);
      color: var(--primary);
      font-size: 13px;
      font-weight: bold;
    }

    .message {
      background: rgba(22, 163, 74, 0.12);
      color: var(--success);
      padding: 12px 14px;
      border-radius: 12px;
      margin-bottom: 18px;
      font-weight: bold;
    }

    .settings-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
      gap: 20px;
    }

    .settings-card {
      background: var(--bg-card);
      padding: 22px;
      border-radius: 18px;
      box-shadow: 0 8px 20px var(--shadow);
      border: 1px solid var(--border-color);
    }

    .settings-card h3 {
      margin-top: 0;
      margin-bottom: 18px;
      color: var(--text-main);
    }

    label {
      display: block;
      margin: 12px 0 6px;
      color: var(--text-muted);
      font-size: 14px;
      font-weight: bold;
    }

    input,
    select {
      width: 100%;
      padding: 12px;
      border-radius: 10px;
      border: 1px solid var(--border-color);
      background: var(--bg-main);
      color: var(--text-main);
      outline: none;
    }

    input:focus,
    select:focus {
      border-color: var(--primary);
    }

    .save-btn {
      margin-top: 24px;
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
        <a href="dashboard.php?device_id=<?php echo urlencode($deviceId); ?>">Dashboard</a>
        <a href="settings.php?device_id=<?php echo urlencode($deviceId); ?>" class="active-link">Settings</a>
        <a href="profile.php">User Profile</a>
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

    <a href="dashboard.php?device_id=<?php echo urlencode($deviceId); ?>" class="back-link">← Back to Dashboard</a>

    <section>
      <div class="topbar">
        <h1>Device Settings</h1>
        <p>Set threshold and configuration for the selected ESP32 device.</p>

        <div class="device-info">
          <span class="device-badge">Device ID: <?php echo htmlspecialchars($device["device_id"]); ?></span>
          <span class="device-badge">Name: <?php echo htmlspecialchars($device["device_name"]); ?></span>
          <span class="device-badge">Location: <?php echo htmlspecialchars($device["location"]); ?></span>
        </div>
      </div>

      <?php if (!empty($message)) { ?>
        <div class="message"><?php echo htmlspecialchars($message); ?></div>
      <?php } ?>

      <form action="settings.php?device_id=<?php echo urlencode($deviceId); ?>" method="POST">
        <div class="settings-grid">

          <div class="settings-card">
            <h3>DHT11 Threshold</h3>

            <label>Temperature Limit °C</label>
            <input type="number" step="0.1" name="temp_limit" value="<?php echo htmlspecialchars($settings["temp_limit"]); ?>">

            <label>Humidity Limit %</label>
            <input type="number" step="0.1" name="humidity_limit" value="<?php echo htmlspecialchars($settings["humidity_limit"]); ?>">
          </div>

          <div class="settings-card">
            <h3>Microphone Threshold</h3>

            <label>Sound Limit</label>
            <input type="number" name="sound_limit" value="<?php echo htmlspecialchars($settings["sound_limit"]); ?>">

            <label>Sound Alert</label>
            <select name="sound_alert">
              <option selected>Enable</option>
              <option>Disable</option>
            </select>
          </div>

          <div class="settings-card">
            <h3>LDR Threshold</h3>

            <label>Dark Limit</label>
            <input type="number" name="light_limit" value="<?php echo htmlspecialchars($settings["light_limit"]); ?>">

            <label>Light Alert</label>
            <select name="light_alert">
              <option selected>Enable</option>
              <option>Disable</option>
            </select>
          </div>

          <div class="settings-card">
            <h3>IR Sensor</h3>

            <label>Object Detection Alert</label>
            <select name="ir_alert">
              <option selected>Enable</option>
              <option>Disable</option>
            </select>

            <label>IR Logic</label>
            <select name="ir_logic">
              <option selected>LOW = Object Detected</option>
              <option>HIGH = Object Detected</option>
            </select>
          </div>

          <div class="settings-card">
            <h3>Device Configuration</h3>

            <label>Device ID</label>
            <input type="text" value="<?php echo htmlspecialchars($deviceId); ?>" readonly>

            <label>Upload Interval Seconds</label>
            <input type="number" name="upload_interval" value="<?php echo htmlspecialchars($settings["upload_interval"]); ?>">
          </div>

          <div class="settings-card">
            <h3>Buzzer Setting</h3>

            <label>Warning Count Required</label>
            <input type="number" name="warning_required" value="<?php echo htmlspecialchars($settings["warning_required"]); ?>">

            <label>Buzzer Status</label>
            <select name="buzzer_enabled">
              <option <?php if ($settings["buzzer_enabled"] == "Enable") echo "selected"; ?>>Enable</option>
              <option <?php if ($settings["buzzer_enabled"] == "Disable") echo "selected"; ?>>Disable</option>
            </select>
          </div>

        </div>

        <button type="submit" class="save-btn">Save Settings</button>
      </form>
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