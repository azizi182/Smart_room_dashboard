<?php
header("Content-Type: application/json");
require_once "db.php";

$device_id = $_GET["device_id"] ?? "";

if (empty($device_id)) {
    echo json_encode([
        "status" => "error",
        "message" => "Device ID is required"
    ]);
    exit();
}

try {
    // Latest sensor data for cards
    $latestStmt = $conn->prepare("
        SELECT *
        FROM sensor_data
        WHERE device_id = :device_id
        ORDER BY id DESC
        LIMIT 1
    ");
    $latestStmt->bindParam(":device_id", $device_id);
    $latestStmt->execute();
    $latest = $latestStmt->fetch(PDO::FETCH_ASSOC);

    // All data for line chart trend
    $chartStmt = $conn->prepare("
        SELECT *
        FROM sensor_data
        WHERE device_id = :device_id
        ORDER BY id ASC
    ");
    $chartStmt->bindParam(":device_id", $device_id);
    $chartStmt->execute();
    $chart_history = $chartStmt->fetchAll(PDO::FETCH_ASSOC);

    // Latest 10 only for table
    $tableStmt = $conn->prepare("
        SELECT *
        FROM sensor_data
        WHERE device_id = :device_id
        ORDER BY id DESC
        LIMIT 10
    ");
    $tableStmt->bindParam(":device_id", $device_id);
    $tableStmt->execute();
    $table_history = $tableStmt->fetchAll(PDO::FETCH_ASSOC);

    // Total records in database for this device
    $countStmt = $conn->prepare("
        SELECT COUNT(*) AS total_records
        FROM sensor_data
        WHERE device_id = :device_id
    ");
    $countStmt->bindParam(":device_id", $device_id);
    $countStmt->execute();
    $countData = $countStmt->fetch(PDO::FETCH_ASSOC);

    echo json_encode([
        "status" => "success",
        "latest" => $latest,
        "chart_history" => $chart_history,
        "table_history" => $table_history,
        "total_records" => $countData["total_records"]
    ]);

} catch (PDOException $e) {
    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
}
?>