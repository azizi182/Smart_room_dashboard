<?php
// Later you can add session and database connection here

$userName = "Irfan";
$deviceId = "ESP32_ROOM_01";

// Dummy latest sensor data first
$temperature = 30;
$humidity = 75;
$soundStatus = "Quiet";
$soundValue = 65;
$lightStatus = "Normal Light";
$ldrValue = 18;
$irStatus = "No Object";
$irValue = 1;
$warningCount = 1;
$buzzerStatus = "OFF";
$systemStatus = "Normal";
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Dashboard | Smart Room System</title>
  <link rel="stylesheet" href="style.css">

  <!-- Chart.js -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

  <div class="layout">

    <!-- Sidebar -->
    <aside class="sidebar">
      <h2>Smart Room</h2>

      <nav>
        <a href="#" onclick="showSection('dashboard')">Dashboard</a>
        <a href="#" onclick="showSection('settings')">Settings</a>
        <a href="#" onclick="showSection('profile')">User Profile</a>
        <a href="login.php">Logout</a>
      </nav>

      <button class="theme-btn" onclick="toggleTheme()">Dark / Light</button>
    </aside>

    <!-- Main Content -->
    <main class="main-content">

      <!-- Dashboard Section -->
      <section id="dashboard" class="page-section active">
        <div class="topbar">
          <div>
            <h1>Main Dashboard</h1>
            <p>Welcome, <?php echo $userName; ?>. Real-time monitoring for your IoT sensors.</p>
          </div>

          <span class="status normal">Device Connected</span>
        </div>

        <div class="cards">

          <div class="card">
            <h3>DHT11 Sensor</h3>
            <p class="value"><?php echo $temperature; ?>°C</p>
            <span>Humidity: <?php echo $humidity; ?>%</span>
          </div>

          <div class="card">
            <h3>LDR Sensor</h3>
            <p class="value"><?php echo $lightStatus; ?></p>
            <span>Light Value: <?php echo $ldrValue; ?></span>
          </div>

          <div class="card">
            <h3>Active IR Sensor</h3>
            <p class="value"><?php echo $irStatus; ?></p>
            <span>IR Value: <?php echo $irValue; ?></span>
          </div>

          <div class="card">
            <h3>Microphone Sensor</h3>
            <p class="value"><?php echo $soundStatus; ?></p>
            <span>AO Value: <?php echo $soundValue; ?></span>
          </div>

          <div class="card warning-card">
            <h3>System Status</h3>
            <p class="value"><?php echo $systemStatus; ?></p>
            <span>Warning Count: <?php echo $warningCount; ?> / 5</span>
          </div>

          <div class="card">
            <h3>Buzzer</h3>
            <p class="value"><?php echo $buzzerStatus; ?></p>
            <span>Turns ON when 3 warnings detected</span>
          </div>

        </div>

        <div class="chart-box">
          <h2>Sensor Line Chart</h2>
          <canvas id="sensorChart"></canvas>
        </div>

        <div class="table-box">
          <h2>Latest Sensor Records</h2>

          <table>
            <thead>
              <tr>
                <th>Time</th>
                <th>Temperature</th>
                <th>Humidity</th>
                <th>Sound</th>
                <th>Light</th>
                <th>IR</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td>10:00 AM</td>
                <td>30°C</td>
                <td>75%</td>
                <td>Quiet</td>
                <td>Normal</td>
                <td>No Object</td>
                <td>Normal</td>
              </tr>
              <tr>
                <td>10:05 AM</td>
                <td>31°C</td>
                <td>78%</td>
                <td>Loud</td>
                <td>Dark</td>
                <td>Detected</td>
                <td>Warning</td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <!-- Settings Section -->
      <section id="settings" class="page-section">
        <h1>Device Settings</h1>
        <p>Set threshold and configuration for each sensor</p>

        <form action="#" method="POST">
          <div class="settings-grid">

            <div class="settings-card">
              <h3>DHT11 Threshold</h3>

              <label>Temperature Limit °C</label>
              <input type="number" name="temp_limit" value="35">

              <label>Humidity Limit %</label>
              <input type="number" name="humidity_limit" value="80">
            </div>

            <div class="settings-card">
              <h3>Microphone Threshold</h3>

              <label>Sound AO Limit</label>
              <input type="number" name="sound_limit" value="77">

              <label>Sound Alert</label>
              <select name="sound_alert">
                <option>Enable</option>
                <option>Disable</option>
              </select>
            </div>

            <div class="settings-card">
              <h3>LDR Threshold</h3>

              <label>Dark Limit</label>
              <input type="number" name="ldr_limit" value="11">

              <label>Light Alert</label>
              <select name="light_alert">
                <option>Enable</option>
                <option>Disable</option>
              </select>
            </div>

            <div class="settings-card">
              <h3>IR Sensor</h3>

              <label>Object Detection Alert</label>
              <select name="ir_alert">
                <option>Enable</option>
                <option>Disable</option>
              </select>

              <label>IR Logic</label>
              <select name="ir_logic">
                <option>LOW = Object Detected</option>
                <option>HIGH = Object Detected</option>
              </select>
            </div>

            <div class="settings-card">
              <h3>Device Configuration</h3>

              <label>Device ID</label>
              <input type="text" name="device_id" value="<?php echo $deviceId; ?>">

              <label>Upload Interval Seconds</label>
              <input type="number" name="upload_interval" value="5">
            </div>

            <div class="settings-card">
              <h3>Buzzer Setting</h3>

              <label>Warning Count Required</label>
              <input type="number" name="warning_count" value="3">

              <label>Buzzer Status</label>
              <select name="buzzer_status">
                <option>Enable</option>
                <option>Disable</option>
              </select>
            </div>

          </div>

          <button type="submit" class="save-btn">Save Settings</button>
        </form>
      </section>

      <!-- Profile Section -->
      <section id="profile" class="page-section">
        <h1>User Profile</h1>
        <p>Manage your account information</p>

        <form action="#" method="POST" class="profile-card">
          <div class="avatar">I</div>

          <label>Full Name</label>
          <input type="text" name="name" value="M Irfan">

          <label>Email</label>
          <input type="email" name="email" value="irfan@example.com">

          <label>Role</label>
          <input type="text" name="role" value="System Admin">

          <label>Device Assigned</label>
          <input type="text" name="device_id" value="<?php echo $deviceId; ?>">

          <button type="submit" class="save-btn">Update Profile</button>
        </form>
      </section>

    </main>
  </div>

  <script src="script.js"></script>
</body>
</html>