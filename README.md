# Smart Room Environment and Safety Monitoring System

## Introduction

The **Smart Room Environment and Safety Monitoring System** is an IoT-based project developed using **ESP32**, multiple sensors, **PHP**, **SQLite**, and a web-based dashboard. This system is designed to monitor room conditions in real time, including temperature, humidity, sound level, light condition, object detection, system status, and buzzer alert.

The ESP32 collects data from sensors and sends the data to a PHP API through WiFi. The data is then stored in an SQLite database and displayed on a dashboard. Users can register, log in, add their ESP32 device, view live sensor data, and configure sensor threshold settings through the web system.

---

## Project Objectives

The objectives of this project are:

1. To develop an IoT-based smart room monitoring system using ESP32.
2. To collect room environment data using multiple sensors.
3. To upload sensor data from ESP32 to a PHP API through WiFi.
4. To store sensor data in an SQLite database.
5. To display real-time sensor readings on a web dashboard.
6. To allow users to configure sensor threshold settings from the dashboard.
7. To provide warning status and buzzer alert when abnormal conditions are detected.

---

## Subject / Course

This project was developed for:

**STTHK3113 Sensor-Based System**

---

## System Features

* User registration and login
* Add and manage ESP32 devices
* Device ID-based monitoring
* Real-time sensor data upload
* Dashboard with sensor cards
* Line chart for sensor trend analysis
* Latest sensor records table
* Filter sensor records by status
* Auto-refresh dashboard
* Settings page for threshold configuration
* Buzzer alert based on warning conditions
* OLED display with button page navigation

---

## Hardware Used

| Component               | Function                                     |
| ----------------------- | -------------------------------------------- |
| ESP32                   | Main microcontroller and WiFi communication  |
| DHT11 Sensor            | Measures temperature and humidity            |
| Microphone Sound Sensor | Detects sound level                          |
| LDR / Photosensor       | Detects light condition                      |
| Active IR Sensor        | Detects object presence                      |
| OLED Display            | Displays sensor readings and status          |
| Push Button             | Changes OLED display page                    |
| Buzzer                  | Produces alert when warning condition occurs |
| Jumper Wires            | Connects components to ESP32                 |
| Breadboard              | Circuit connection platform                  |

---

## GPIO Pin Configuration

| Component        | ESP32 GPIO Pin |
| ---------------- | -------------- |
| DHT11            | GPIO 4         |
| Microphone AO    | GPIO 32        |
| Active IR Sensor | GPIO 26        |
| LDR Sensor       | GPIO 13        |
| Buzzer           | GPIO 23        |
| Button           | GPIO 25        |
| OLED SDA         | GPIO 21        |
| OLED SCL         | GPIO 22        |

---

## Technologies Used

| Technology            | Purpose                         |
| --------------------- | ------------------------------- |
| Arduino IDE           | ESP32 programming               |
| C++                   | ESP32 coding                    |
| PHP                   | Backend API and web system      |
| SQLite                | Database storage                |
| HTML, CSS, JavaScript | Dashboard interface             |
| Chart.js              | Sensor line chart visualization |
| XAMPP                 | Local server environment        |
| ArduinoJson           | Parse settings data from API    |

---

## Project Flow

```text
User Register / Login
        ↓
User Adds ESP32 Device
        ↓
System Saves Device ID, Name, and Location
        ↓
ESP32 Connects to WiFi
        ↓
ESP32 Reads Sensor Data
        ↓
ESP32 Sends Data to PHP API
        ↓
PHP API Stores Data in SQLite Database
        ↓
Dashboard Fetches Sensor Data
        ↓
User Views Cards, Chart, and Latest Records
        ↓
User Updates Settings from Dashboard
        ↓
ESP32 Reads Latest Settings from API
        ↓
ESP32 Applies Threshold and Buzzer Logic
```

---

## Main System Modules

### 1. ESP32 Sensor Module

The ESP32 is responsible for reading sensor values from the connected hardware components. It reads temperature, humidity, sound level, light condition, and object detection status. It also controls the buzzer and OLED display.

### 2. PHP API Module

The PHP API receives data from the ESP32 and stores it in the SQLite database. The API also provides sensor data and settings data to the dashboard and ESP32.

Important API files include:

```text
insert_sensor.php
get_sensor_data.php
get_settings.php
```

### 3. SQLite Database Module

SQLite is used to store users, devices, sensor readings, and device settings. The database allows the system to keep historical sensor data and retrieve it for dashboard display.

Main tables include:

```text
users
devices
sensor_data
device_settings
```

### 4. Web Dashboard Module

The dashboard displays the latest sensor readings using cards, a line chart, and a latest sensor records table. It also supports auto-refresh so users can view updated data without manually refreshing the page.

### 5. Settings Configuration Module

The settings page allows users to configure sensor thresholds such as temperature limit, humidity limit, sound limit, warning count, buzzer status, and upload interval. The ESP32 reads these settings from the API and applies them to its warning logic.

---

## Dashboard Features

The dashboard includes:

* Temperature card
* Humidity card
* LDR sensor card
* IR sensor card
* Microphone sensor card
* System status card
* Buzzer status card
* Last update card
* Total records card
* Sensor line chart
* Latest 10 sensor records
* Status filter
* Auto-refresh every few seconds

---

## Settings Features

The settings page allows users to configure:

* Temperature limit
* Humidity limit
* Sound limit
* Light limit
* Warning count required
* Buzzer enable / disable
* Upload interval

These settings are stored in the database and retrieved by the ESP32 using the `get_settings.php` API.

---

## WiFi Dependency

This system depends on WiFi because the ESP32 needs to communicate with the PHP API to upload sensor data and retrieve dashboard settings. If the ESP32 is not connected to WiFi, new data cannot be uploaded and updated settings cannot be received in real time.

As an improvement, the system can implement automatic WiFi reconnection, WiFi configuration portal, and local storage for previous settings.

---

## Challenges Faced

Several challenges were faced during development:

1. ESP32 upload failed even though the URL worked in the browser.
2. Laptop IP address and ESP32 IP address were different.
3. SQLite database locked error occurred during data insertion.
4. Dashboard did not display data due to JavaScript and API issues.
5. OLED button page change was delayed due to repeated tasks in the loop.
6. Sensor threshold settings required testing and calibration.
7. Wiring and GPIO selection needed to be tested carefully.

---

## Result

The project successfully collects sensor data from the ESP32 and stores it in the SQLite database. The dashboard can display real-time sensor values, show trend analysis using a line chart, and update automatically. The settings page also allows users to configure thresholds that are applied by the ESP32.

---

## Conclusion

The Smart Room Environment and Safety Monitoring System successfully combines hardware sensors, ESP32, PHP API, SQLite database, and a web dashboard into one IoT monitoring system. The system can help users monitor room conditions in real time and detect warning situations through sensor readings and buzzer alerts.
