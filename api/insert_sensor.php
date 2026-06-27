<?php
header("Content-Type: application/json");
require_once "db.php";

if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    echo json_encode([
        "status" => "error",
        "message" => "Only GET request allowed"
    ]);
    exit();
}

$device_id = $_GET["device_id"] ?? "";

if (empty($device_id)) {
    echo json_encode([
        "status" => "error",
        "message" => "Device ID is required"
    ]);
    exit();
}

// Check if device exists in devices table
$check = $conn->prepare("SELECT * FROM devices WHERE device_id = :device_id");
$check->bindParam(":device_id", $device_id);
$check->execute();

$device = $check->fetch(PDO::FETCH_ASSOC);

if (!$device) {
    echo json_encode([
        "status" => "error",
        "message" => "Device not registered. Please add this device ID in dashboard first.",
        "device_id" => $device_id
    ]);
    exit();
}

// Get sensor values
$temperature = $_GET["temperature"] ?? null;
$humidity = $_GET["humidity"] ?? null;

$sound_ao = $_GET["sound_ao"] ?? null;
$sound_status = $_GET["sound_status"] ?? "Unknown";

$light_value = $_GET["light_value"] ?? null;
$light_status = $_GET["light_status"] ?? "Unknown";

$ir_value = $_GET["ir_value"] ?? null;
$ir_status = $_GET["ir_status"] ?? "Unknown";

$warning_count = $_GET["warning_count"] ?? 0;
$system_status = $_GET["system_status"] ?? "NORMAL";
$buzzer_status = $_GET["buzzer_status"] ?? "OFF";

try {
    $stmt = $conn->prepare("
        INSERT INTO sensor_data (
            device_id,
            temperature,
            humidity,
            sound_ao,
            sound_status,
            light_value,
            light_status,
            ir_value,
            ir_status,
            warning_count,
            system_status,
            buzzer_status
        ) VALUES (
            :device_id,
            :temperature,
            :humidity,
            :sound_ao,
            :sound_status,
            :light_value,
            :light_status,
            :ir_value,
            :ir_status,
            :warning_count,
            :system_status,
            :buzzer_status
        )
    ");

    $stmt->bindParam(":device_id", $device_id);
    $stmt->bindParam(":temperature", $temperature);
    $stmt->bindParam(":humidity", $humidity);
    $stmt->bindParam(":sound_ao", $sound_ao);
    $stmt->bindParam(":sound_status", $sound_status);
    $stmt->bindParam(":light_value", $light_value);
    $stmt->bindParam(":light_status", $light_status);
    $stmt->bindParam(":ir_value", $ir_value);
    $stmt->bindParam(":ir_status", $ir_status);
    $stmt->bindParam(":warning_count", $warning_count);
    $stmt->bindParam(":system_status", $system_status);
    $stmt->bindParam(":buzzer_status", $buzzer_status);

    $stmt->execute();

    // Update device status to Online
    $updateDevice = $conn->prepare("
        UPDATE devices 
        SET status = 'Online'
        WHERE device_id = :device_id
    ");
    $updateDevice->bindParam(":device_id", $device_id);
    $updateDevice->execute();

    echo json_encode([
        "status" => "success",
        "message" => "Sensor data inserted successfully",
        "device_id" => $device_id
    ]);

} catch (PDOException $e) {
    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
}
?>