<?php
session_start();
require_once "api/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$userId = $_SESSION["user_id"];
$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $device_id = trim($_POST["device_id"]);
    $device_name = trim($_POST["device_name"]);
    $location = trim($_POST["location"]);

    if (empty($device_id) || empty($device_name) || empty($location)) {
        $message = "Please fill in all fields.";
    } else {
        try {
            $check = $conn->prepare("SELECT * FROM devices WHERE device_id = :device_id");
            $check->bindParam(":device_id", $device_id);
            $check->execute();

            if ($check->rowCount() > 0) {
                $message = "Device ID already exists. Please use another Device ID.";
            } else {
                $stmt = $conn->prepare("
                    INSERT INTO devices (user_id, device_id, device_name, location, status)
                    VALUES (:user_id, :device_id, :device_name, :location, 'Offline')
                ");

                $stmt->bindParam(":user_id", $userId);
                $stmt->bindParam(":device_id", $device_id);
                $stmt->bindParam(":device_name", $device_name);
                $stmt->bindParam(":location", $location);

                if ($stmt->execute()) {
                    $setting = $conn->prepare("
                        INSERT OR IGNORE INTO device_settings 
                        (device_id, temp_limit, humidity_limit, sound_limit, light_limit, warning_required, buzzer_enabled, upload_interval)
                        VALUES
                        (:device_id, 35, 80, 1000, 11, 3, 'Enable', 5)
                    ");

                    $setting->bindParam(":device_id", $device_id);
                    $setting->execute();

                    header("Location: devices.php");
                    exit();
                } else {
                    $message = "Failed to add device.";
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
  <title>Add Device | Smart Room System</title>

  <style>
    :root {
      --bg-main: #f4f7fb;
      --bg-card: #ffffff;
      --text-main: #111827;
      --text-muted: #6b7280;
      --border-color: #e5e7eb;
      --primary: #2563eb;
      --danger: #dc2626;
      --shadow: rgba(0, 0, 0, 0.08);
    }

    body.dark {
      --bg-main: #0f172a;
      --bg-card: #1e293b;
      --text-main: #f8fafc;
      --text-muted: #cbd5e1;
      --border-color: #334155;
      --primary: #60a5fa;
      --danger: #f87171;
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
      min-height: 100vh;
      padding: 30px;
    }

    .container {
      max-width: 600px;
      margin: 0 auto;
      background: var(--bg-card);
      padding: 28px;
      border-radius: 18px;
      box-shadow: 0 8px 20px var(--shadow);
      border: 1px solid var(--border-color);
    }

    h1 {
      margin-top: 0;
    }

    p {
      color: var(--text-muted);
    }

    label {
      display: block;
      margin: 14px 0 6px;
      color: var(--text-muted);
      font-weight: bold;
      font-size: 14px;
    }

    input {
      width: 100%;
      padding: 13px;
      border-radius: 10px;
      border: 1px solid var(--border-color);
      background: var(--bg-main);
      color: var(--text-main);
      outline: none;
    }

    input:focus {
      border-color: var(--primary);
    }

    .btn-row {
      display: flex;
      gap: 12px;
      margin-top: 22px;
    }

    button,
    a.btn {
      border: none;
      padding: 12px 16px;
      border-radius: 10px;
      text-decoration: none;
      cursor: pointer;
      font-weight: bold;
      font-size: 14px;
    }

    button {
      background: var(--primary);
      color: white;
    }

    a.btn {
      background: #e5e7eb;
      color: #111827;
    }

    .message {
      color: var(--danger);
      font-weight: bold;
    }

    .hint {
      background: var(--bg-main);
      border: 1px solid var(--border-color);
      padding: 14px;
      border-radius: 12px;
      margin-bottom: 16px;
      color: var(--text-muted);
      font-size: 14px;
    }
  </style>
</head>
<body>

<div class="container">
  <h1>Add New Device</h1>
  <p>Register your ESP32 device before viewing sensor dashboard.</p>

  <div class="hint">
    
    Example: <strong>ESP32_ROOM_01</strong>
  </div>

  <?php if (!empty($message)) { ?>
    <p class="message"><?php echo $message; ?></p>
  <?php } ?>

  <form method="POST" action="add_device.php">
    <label>Device ID</label>
    <input type="text" name="device_id" placeholder="Example: ESP32_ROOM_01" required>

    <label>Device Name</label>
    <input type="text" name="device_name" placeholder="Example: Smart Room Device 1" required>

    <label>Location</label>
    <input type="text" name="location" placeholder="Example: Room A" required>

    <div class="btn-row">
      <button type="submit">Save Device</button>
      <a href="devices.php" class="btn">Cancel</a>
    </div>
  </form>
</div>

<script>
  window.onload = function () {
    const savedTheme = localStorage.getItem("theme");

    if (savedTheme === "dark") {
      document.body.classList.add("dark");
    }
  };
</script>

</body>
</html>