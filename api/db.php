<?php
$db_path = __DIR__ . '/smart_room.db';

try {
    $conn = new PDO("sqlite:" . $db_path);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->exec("PRAGMA foreign_keys = ON");

   // USERS table
$conn->exec("
CREATE TABLE IF NOT EXISTS users (
    user_id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_name TEXT NOT NULL,
    user_email TEXT NOT NULL UNIQUE,
    user_password TEXT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
)
");

// DEVICES table
$conn->exec("
CREATE TABLE IF NOT EXISTS devices (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER,
    device_id TEXT NOT NULL UNIQUE,
    device_name TEXT NOT NULL,
    location TEXT,
    status TEXT DEFAULT 'Offline',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id)
)
");

// SENSOR DATA table
$conn->exec("
CREATE TABLE IF NOT EXISTS sensor_data (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    device_id TEXT NOT NULL,

    temperature REAL,
    humidity REAL,

    sound_ao INTEGER,
    sound_status TEXT,

    light_value INTEGER,
    light_status TEXT,

    ir_value INTEGER,
    ir_status TEXT,

    warning_count INTEGER,
    system_status TEXT,
    buzzer_status TEXT,

    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (device_id) REFERENCES devices(device_id)
)
");

// DEVICE SETTINGS table
$conn->exec("
CREATE TABLE IF NOT EXISTS device_settings (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    device_id TEXT NOT NULL UNIQUE,

    temp_limit REAL DEFAULT 35,
    humidity_limit REAL DEFAULT 80,
    sound_limit INTEGER DEFAULT 77,
    light_limit INTEGER DEFAULT 11,

    warning_required INTEGER DEFAULT 3,
    buzzer_enabled TEXT DEFAULT 'Enable',
    upload_interval INTEGER DEFAULT 5,

    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (device_id) REFERENCES devices(device_id)
)
");

    

} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
?>