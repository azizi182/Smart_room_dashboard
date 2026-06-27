<?php
session_start();
require_once "api/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$userId = $_SESSION["user_id"];
$userName = $_SESSION["user_name"];

// User must select device first
if (!isset($_GET["device_id"]) || empty($_GET["device_id"])) {
    header("Location: devices.php");
    exit();
}

$deviceId = $_GET["device_id"];

// Check device belongs to current logged-in user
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
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Dashboard | Smart Room System</title>

  <!-- Chart.js -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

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
      --warning: #f59e0b;
      --danger: #dc2626;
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
      --warning: #fbbf24;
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
      letter-spacing: 0.5px;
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
      position: relative;
    }

    .theme-toggle .toggle-circle {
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

    body.dark .theme-toggle .toggle-circle {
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

    .back-link:hover {
      text-decoration: underline;
    }

    .topbar {
      background: var(--bg-card);
      padding: 24px;
      border-radius: 18px;
      box-shadow: 0 8px 20px var(--shadow);
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 24px;
      border: 1px solid var(--border-color);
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

    .status {
      padding: 10px 14px;
      border-radius: 999px;
      font-size: 14px;
      font-weight: bold;
      white-space: nowrap;
    }

    .status.normal {
      background: rgba(22, 163, 74, 0.12);
      color: var(--success);
    }

    .cards {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 20px;
      margin-bottom: 24px;
    }

    .card {
      background: var(--bg-card);
      border-radius: 18px;
      padding: 22px;
      box-shadow: 0 8px 20px var(--shadow);
      border: 1px solid var(--border-color);
      transition: 0.2s;
      min-height: 135px;
    }

    .card:hover {
      transform: translateY(-4px);
    }

    .card h3 {
      margin: 0 0 12px;
      font-size: 16px;
      color: var(--text-muted);
    }

    .card .value {
      font-size: 26px;
      font-weight: bold;
      margin: 0 0 8px;
      color: var(--text-main);
      word-break: break-word;
    }

    .card span {
      color: var(--text-muted);
      font-size: 14px;
    }

    .warning-card {
      border-left: 5px solid var(--warning);
    }

    .chart-box,
    .table-box {
      background: var(--bg-card);
      border-radius: 18px;
      padding: 24px;
      box-shadow: 0 8px 20px var(--shadow);
      border: 1px solid var(--border-color);
      margin-bottom: 24px;
    }

    .chart-box {
      height: 420px;
    }

    .chart-header,
    .table-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 14px;
      margin-bottom: 12px;
    }

    .chart-header h2,
    .table-header h2 {
      margin: 0;
    }

    .chart-control,
    .table-control {
      display: flex;
      align-items: center;
      gap: 10px;
      color: var(--text-muted);
      font-size: 14px;
      flex-wrap: wrap;
    }

    .chart-control input {
      width: 150px;
    }

    .table-control select {
      padding: 9px 12px;
      border-radius: 10px;
      border: 1px solid var(--border-color);
      background: var(--bg-main);
      color: var(--text-main);
      outline: none;
    }

    .small-muted {
      color: var(--text-muted);
      font-size: 14px;
      margin: 6px 0 0;
    }

    canvas {
      max-height: 280px;
    }

    .table-responsive {
      overflow-x: auto;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 14px;
      min-width: 850px;
    }

    th,
    td {
      padding: 13px;
      text-align: left;
      border-bottom: 1px solid var(--border-color);
      color: var(--text-main);
    }

    th {
      color: var(--text-muted);
      font-size: 14px;
    }

    td {
      font-size: 14px;
    }

    .status-label {
      display: inline-block;
      padding: 6px 10px;
      border-radius: 999px;
      font-size: 12px;
      font-weight: bold;
    }

    .status-normal {
      background: rgba(22, 163, 74, 0.12);
      color: var(--success);
    }

    .status-warning {
      background: rgba(245, 158, 11, 0.15);
      color: var(--warning);
    }

    @media (max-width: 1100px) {
      .cards {
        grid-template-columns: repeat(2, 1fr);
      }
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

      .main-content {
        padding: 18px;
      }

      .chart-header,
      .table-header {
        flex-direction: column;
        align-items: flex-start;
      }
    }

    @media (max-width: 700px) {
      .cards {
        grid-template-columns: 1fr;
      }
    }
  </style>
</head>

<body>

<div class="layout">

  <!-- Sidebar -->
  <aside class="sidebar">
    <div>
      <h2>Smart Room</h2>

      <nav>
        <a href="devices.php">Devices</a>
        <a href="dashboard.php?device_id=<?php echo urlencode($deviceId); ?>" class="active-link">Dashboard</a>
        <a href="settings.php?device_id=<?php echo urlencode($deviceId); ?>">Settings</a>
        <a href="profile.php">User Profile</a>
        <a href="logout.php">Logout</a>
      </nav>
    </div>

    <div class="theme-area">
      <button class="theme-toggle" onclick="toggleTheme()" id="themeToggle" title="Toggle theme">
        <span class="toggle-circle" id="themeIcon">🌙</span>
      </button>
    </div>
  </aside>

  <!-- Main Content -->
  <main class="main-content">

    <a href="devices.php" class="back-link">← Back to Devices</a>

    <section class="page-section active">

      <div class="topbar">
        <div>
          <h1>Main Dashboard</h1>

          <p>
            Welcome, <?php echo htmlspecialchars($userName); ?>.
            Real-time monitoring for selected IoT device.
          </p>

          <div class="device-info">
            <span class="device-badge">
              Device ID: <?php echo htmlspecialchars($device["device_id"]); ?>
            </span>

            <span class="device-badge">
              Name: <?php echo htmlspecialchars($device["device_name"]); ?>
            </span>

            <span class="device-badge">
              Location: <?php echo htmlspecialchars($device["location"]); ?>
            </span>
          </div>
        </div>

        <span class="status normal" id="topSystemStatus">Waiting for Device Data</span>
      </div>

      <!-- 3x3 Sensor Cards -->
      <div class="cards">

        <div class="card">
          <h3>Temperature</h3>
          <p class="value" id="temperatureValue">-- °C</p>
          <span>DHT11 temperature reading</span>
        </div>

        <div class="card">
          <h3>Humidity</h3>
          <p class="value" id="humidityValue">-- %</p>
          <span>DHT11 humidity reading</span>
        </div>

        <div class="card">
          <h3>LDR Sensor</h3>
          <p class="value" id="lightStatusValue">Waiting</p>
          <span id="lightValue">Light Value: --</span>
        </div>

        <div class="card">
          <h3>Active IR Sensor</h3>
          <p class="value" id="irStatusValue">Waiting</p>
          <span id="irValue">IR Value: --</span>
        </div>

        <div class="card">
          <h3>Microphone Sensor</h3>
          <p class="value" id="soundStatusValue">Waiting</p>
          <span id="soundValue">Sound Value: --</span>
        </div>

        <div class="card warning-card">
          <h3>System Status</h3>
          <p class="value" id="systemStatusValue">Waiting</p>
          <span id="warningCountValue">Warning Count: -- / 5</span>
        </div>

        <div class="card">
          <h3>Buzzer</h3>
          <p class="value" id="buzzerValue">--</p>
          <span>Turns ON when warning limit is reached</span>
        </div>

        <div class="card">
          <h3>Last Update</h3>
          <p class="value" id="lastUpdateValue" style="font-size:18px;">--</p>
          <span>Latest sensor data time</span>
        </div>

        <div class="card">
          <h3>Total Records</h3>
          <p class="value" id="recordCountValue">--</p>
          <span>Records loaded in dashboard</span>
        </div>

      </div>

      <!-- Chart -->
      <div class="chart-box">
        <div class="chart-header">
          <div>
            <h2>Sensor Line Chart</h2>
            <<p class="small-muted">Line chart shows all sensor records from the database.</p>
          </div>

          <div class="chart-control">
  <strong>All records trend</strong>
</div>
        </div>

        <canvas id="sensorChart"></canvas>
      </div>

      <!-- Table -->
      <div class="table-box">
        <div class="table-header">
          <h2>Latest Sensor Records</h2>

          <div class="table-control">
            <label for="statusFilter">Filter Status:</label>
            <select id="statusFilter">
              <option value="ALL">All</option>
              <option value="NORMAL">Normal</option>
              <option value="WARNING">Warning</option>
            </select>
          </div>
        </div>

        <div class="table-responsive">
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
            <tbody id="sensorTableBody">
              <tr>
                <td colspan="7">No sensor data available yet for this device.</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

    </section>

  </main>
</div>

<script>
  const DEVICE_ID = "<?php echo htmlspecialchars($deviceId); ?>";

  let sensorChart = null;
  let latestTableData = [];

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

    loadEmptyChart();
    loadSensorData();

    document.getElementById("statusFilter").addEventListener("change", function () {
      updateTable(latestTableData);
    });

    // Auto refresh every 5 seconds
    setInterval(loadSensorData, 5000);
  };

  function loadEmptyChart() {
    const chartCanvas = document.getElementById("sensorChart");

    if (!chartCanvas) return;

    const ctx = chartCanvas.getContext("2d");

    sensorChart = new Chart(ctx, {
      type: "line",
      data: {
        labels: [],
        datasets: [
          {
            label: "Temperature",
            data: [],
            borderWidth: 2,
            tension: 0.4
          },
          {
            label: "Humidity",
            data: [],
            borderWidth: 2,
            tension: 0.4
          },
          {
            label: "Sound",
            data: [],
            borderWidth: 2,
            tension: 0.4
          },
          {
            label: "Light",
            data: [],
            borderWidth: 2,
            tension: 0.4
          }
        ]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        animation: false,
        plugins: {
          legend: {
            position: "bottom"
          }
        },
        scales: {
          y: {
            beginAtZero: true
          }
        }
      }
    });
  }

  function loadSensorData() {
    fetch("api/get_sensor_data.php?device_id=" + encodeURIComponent(DEVICE_ID))
      .then(response => response.json())
      .then(data => {
        console.log(data);

        if (data.status !== "success") {
          console.log(data.message);
          return;
        }

        if (!data.latest) {
          return;
        }

        const latest = data.latest;

        latestTableData = data.table_history || [];

        document.getElementById("temperatureValue").textContent =
          latest.temperature + " °C";

        document.getElementById("humidityValue").textContent =
          latest.humidity + " %";

        document.getElementById("lightStatusValue").textContent =
          latest.light_status;

        document.getElementById("lightValue").textContent =
          "Light Value: " + latest.light_value;

        document.getElementById("irStatusValue").textContent =
          latest.ir_status;

        document.getElementById("irValue").textContent =
          "IR Value: " + latest.ir_value;

        document.getElementById("soundStatusValue").textContent =
          latest.sound_status;

        document.getElementById("soundValue").textContent =
          "Sound Value: " + latest.sound_ao;

        document.getElementById("systemStatusValue").textContent =
          latest.system_status;

        document.getElementById("warningCountValue").textContent =
          "Warning Count: " + latest.warning_count + " / 5";

        document.getElementById("buzzerValue").textContent =
          latest.buzzer_status;

        document.getElementById("lastUpdateValue").textContent =
          latest.created_at;

        // This now shows all records in database
        document.getElementById("recordCountValue").textContent =
          data.total_records;

        document.getElementById("topSystemStatus").textContent =
          latest.system_status;

        updateTopStatusStyle(latest.system_status);

        // Chart uses all database data
        updateChart(data.chart_history || []);

        // Table uses latest 10 only
        updateTable(latestTableData);
      })
      .catch(error => {
        console.log("Error loading sensor data:", error);
      });
  }

  function updateTopStatusStyle(status) {
    const topStatus = document.getElementById("topSystemStatus");

    topStatus.classList.remove("normal");

    if (status === "WARNING") {
      topStatus.style.background = "rgba(245, 158, 11, 0.15)";
      topStatus.style.color = "var(--warning)";
    } else {
      topStatus.style.background = "rgba(22, 163, 74, 0.12)";
      topStatus.style.color = "var(--success)";
    }
  }

  function updateChart(history) {
    if (!sensorChart || !history) return;

    const labels = history.map(row => row.created_at);
    const temperature = history.map(row => parseFloat(row.temperature));
    const humidity = history.map(row => parseFloat(row.humidity));
    const sound = history.map(row => parseInt(row.sound_ao));
    const light = history.map(row => parseInt(row.light_value));

    sensorChart.data.labels = labels;
    sensorChart.data.datasets[0].data = temperature;
    sensorChart.data.datasets[1].data = humidity;
    sensorChart.data.datasets[2].data = sound;
    sensorChart.data.datasets[3].data = light;

    sensorChart.update();
  }

  function updateTable(history) {
    const tableBody = document.getElementById("sensorTableBody");
    const selectedStatus = document.getElementById("statusFilter").value;

    if (!history || history.length === 0) {
      tableBody.innerHTML = `
        <tr>
          <td colspan="7">No sensor data available yet for this device.</td>
        </tr>
      `;
      return;
    }

    let tableData = [...history];

    if (selectedStatus !== "ALL") {
      tableData = tableData.filter(row => row.system_status === selectedStatus);
    }

    if (tableData.length === 0) {
      tableBody.innerHTML = `
        <tr>
          <td colspan="7">No records found for selected status.</td>
        </tr>
      `;
      return;
    }

    let rows = "";

    tableData.forEach(row => {
      let statusClass = "status-normal";

      if (row.system_status === "WARNING") {
        statusClass = "status-warning";
      }

      rows += `
        <tr>
          <td>${row.created_at}</td>
          <td>${row.temperature} °C</td>
          <td>${row.humidity} %</td>
          <td>${row.sound_status} (${row.sound_ao})</td>
          <td>${row.light_status} (${row.light_value})</td>
          <td>${row.ir_status} (${row.ir_value})</td>
          <td>
            <span class="status-label ${statusClass}">
              ${row.system_status}
            </span>
          </td>
        </tr>
      `;
    });

    tableBody.innerHTML = rows;
  }
</script>

</body>
</html>