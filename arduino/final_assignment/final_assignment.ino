//muhammad azizi 301310
//final project
#include <WiFi.h>
#include <HTTPClient.h>
#include <ArduinoJson.h>
#include <Wire.h>
#include <Adafruit_GFX.h>
#include <Adafruit_SSD1306.h>
#include "DHT.h"

// ====== WIFI AND BACKEND VARIABLE ======
const char* WIFI_SSID = "iPhone";
const char* WIFI_PASS = "12345678";  
const char* SERVER_BASE = "http://172.20.10.2/dashboard_smart_room";
const char* DEVICE_ID = "ESP32_ROOM_01";

// Upload every 5 seconds
unsigned long uploadInterval = 5000;
unsigned long lastUploadTime = 0;


// ====== GPIO COMPONENT ======
// OLED setup
#define SCREEN_WIDTH 128
#define SCREEN_HEIGHT 64
#define OLED_SDA 21
#define OLED_SCL 22
Adafruit_SSD1306 display(SCREEN_WIDTH, SCREEN_HEIGHT, &Wire, -1);
bool oledOK = false;

// DHT11 setup
#define DHT_PIN 4
#define DHT_TYPE DHT11

// Microphone setup
#define MIC_AO_PIN 32

// Active IR sensor setup
#define IR_PIN 26

// Photosensor / LDR setup
#define LDR_PIN 13

// Buzzer setup
#define BUZZER_PIN 23

// Button setup
#define BUTTON_PIN 25

DHT dht(DHT_PIN, DHT_TYPE);

// OLED page control
int displayPage = 0;   // 0=A, 1=B, 2=C, 3=D
int totalPages = 4;

bool lastButtonState = HIGH;
unsigned long lastDebounceTime = 0;
unsigned long debounceDelay = 250;
unsigned long sensorInterval = 1000;
unsigned long displayInterval = 1000;
unsigned long serialInterval = 3000;

unsigned long lastSensorTime = 0;
unsigned long lastDisplayTime = 0;
unsigned long lastSerialTime = 0;

// ====== GLOBAL SENSOR VALUES ======
float humidity = 0;
float temperature = 0;

int micAnalog = 0;

int irValue = 0;
int ldrValue = 0;

String soundStatus = "Unknown";
String irStatus = "Unknown";
String lightStatus = "Unknown";

bool tempWarning = false;
bool humidityWarning = false;
bool soundWarning = false;
bool irWarning = false;
bool lightWarning = false;

int warningCount = 0;

String systemStatus = "NORMAL";
String buzzerStatus = "OFF";


// ====== WIFI CONNECTION ======
void wifiConnection() {
  if (WiFi.status() == WL_CONNECTED) {
    return;
  }

  WiFi.mode(WIFI_STA);

  Serial.print("Connecting to WiFi: ");
  Serial.println(WIFI_SSID);

  if (strlen(WIFI_PASS) == 0) {
    WiFi.begin(WIFI_SSID);
  } else {
    WiFi.begin(WIFI_SSID, WIFI_PASS);
  }

  int retry = 0;

  while (WiFi.status() != WL_CONNECTED && retry < 30) {
    delay(500);
    Serial.print(".");
    retry++;
  }

  Serial.println();

  if (WiFi.status() == WL_CONNECTED) {
    Serial.println("WiFi connected");
    Serial.print("ESP32 IP Address: ");
    Serial.println(WiFi.localIP());
  } else {
    Serial.println("WiFi connection failed");
  }
}

// ====== SETUP OLED ======
void setupOLED() {
  Wire.begin(OLED_SDA, OLED_SCL);

  oledOK = display.begin(SSD1306_SWITCHCAPVCC, 0x3C);

  if (!oledOK) {
    Serial.println("OLED not found. Try 0x3D or check wiring.");
    return;
  }

  display.clearDisplay();
  display.setTextColor(WHITE);
  display.setTextSize(1);
  display.setCursor(0, 0);
  display.println("Smart Room System");
  display.println("Starting...");
  display.println("Button: Change Page");
  display.display();
}

// ====== READ SENSOR VALUES ======
void readSensors() {
  humidity = dht.readHumidity();
  temperature = dht.readTemperature();

  micAnalog = analogRead(MIC_AO_PIN);


  irValue = digitalRead(IR_PIN);

  // If your LDR uses DO pin, use digitalRead
  ldrValue = digitalRead(LDR_PIN);

  // Sound status
  if (micAnalog < 500) {
    soundStatus = "Quiet";
    soundWarning = false;
  } else if (micAnalog < 1500) {
    soundStatus = "Normal";
    soundWarning = false;
  } else {
    soundStatus = "Loud";
    soundWarning = true;
  }

  // IR status
  if (irValue == LOW) {
    irStatus = "Object Detected";
    irWarning = true;
  } else {
    irStatus = "No Object";
    irWarning = false;
  }

  // LDR status
  if (ldrValue == HIGH) {
    lightStatus = "Dark";
    lightWarning = true;
  } else {
    lightStatus = "Normal Light";
    lightWarning = false;
  }

  // DHT warning
  tempWarning = false;
  humidityWarning = false;

  if (!isnan(temperature) && temperature > 35) {
    tempWarning = true;
  }

  if (!isnan(humidity) && humidity > 80) {
    humidityWarning = true;
  }

  // Count warning
  warningCount = 0;

  if (tempWarning) warningCount++;
  if (humidityWarning) warningCount++;
  if (soundWarning) warningCount++;
  if (lightWarning) warningCount++;
  if (irWarning) warningCount++;

  // System status
  if (warningCount >= 2) {
    systemStatus = "WARNING";
    digitalWrite(BUZZER_PIN, HIGH);
    buzzerStatus = "ON";
  } else {
    systemStatus = "NORMAL";
    digitalWrite(BUZZER_PIN, LOW);
    buzzerStatus = "OFF";
  }
}

// ====== BUTTON FUNCTION ======
void checkButton() {
  static bool lastReading = HIGH;
  static bool stableState = HIGH;
  static unsigned long lastChangeTime = 0;

  bool currentReading = digitalRead(BUTTON_PIN);

  if (currentReading != lastReading) {
    lastChangeTime = millis();
  }

  if ((millis() - lastChangeTime) > debounceDelay) {
    if (currentReading != stableState) {
      stableState = currentReading;

      if (stableState == LOW) {
        displayPage++;

        if (displayPage >= totalPages) {
          displayPage = 0;
        }

        Serial.print("Button pressed. OLED page changed to: ");
        Serial.println(displayPage);

        showOLED();
      }
    }
  }

  lastReading = currentReading;
}

// ====== UPLOAD SENSOR DATA TO PHP API ======
void uploadData() {
  if (WiFi.status() != WL_CONNECTED) {
    Serial.println("Upload failed: WiFi not connected");
    return;
  }

  HTTPClient http;

  String url = String(SERVER_BASE) + "/api/insert_sensor.php";

  url += "?device_id=" + String(DEVICE_ID);
  url += "&temperature=" + String(isnan(temperature) ? 0 : temperature, 2);
  url += "&humidity=" + String(isnan(humidity) ? 0 : humidity, 2);

  url += "&sound_ao=" + String(micAnalog);

  url += "&sound_status=" + soundStatus;

  url += "&light_value=" + String(ldrValue);
  url += "&light_status=" + lightStatus;

  url += "&ir_value=" + String(irValue);
  url += "&ir_status=" + irStatus;

  url += "&warning_count=" + String(warningCount);
  url += "&system_status=" + systemStatus;
  url += "&buzzer_status=" + buzzerStatus;

  url.replace(" ", "%20");

  Serial.println("Uploading data to:");
  Serial.println(url);

  http.begin(url);
  http.setTimeout(3000);

  int httpCode = http.GET();

  if (httpCode > 0) {
    String response = http.getString();

    Serial.print("HTTP Code: ");
    Serial.println(httpCode);

    Serial.print("Server Response: ");
    Serial.println(response);
  } else {
    Serial.print("Upload failed. Error: ");
    Serial.println(http.errorToString(httpCode));
  }

  http.end();
}

// ====== SERIAL OUTPUT ======
void showSerialData() {
  Serial.println("---------- SENSOR DATA ----------");

  Serial.print("WiFi: ");
  Serial.println(WiFi.status() == WL_CONNECTED ? "Connected" : "Disconnected");

  Serial.print("Current OLED Section: ");
  if (displayPage == 0) Serial.println("A - DHT11");
  else if (displayPage == 1) Serial.println("B - LDR");
  else if (displayPage == 2) Serial.println("C - IR");
  else if (displayPage == 3) Serial.println("D - Microphone");

  Serial.println();

  Serial.println("DHT11 Sensor");
  if (isnan(humidity) || isnan(temperature)) {
    Serial.println("DHT11: Failed to read!");
  } else {
    Serial.print("Temperature: ");
    Serial.print(temperature);
    Serial.println(" C");

    Serial.print("Humidity: ");
    Serial.print(humidity);
    Serial.println(" %");
  }

  Serial.println();

  Serial.println("Photosensor / LDR Sensor");
  Serial.print("LDR Value: ");
  Serial.println(ldrValue);
  Serial.print("Light Status: ");
  Serial.println(lightStatus);

  Serial.println();

  Serial.println("Active IR Sensor");
  Serial.print("IR Value: ");
  Serial.println(irValue);
  Serial.print("IR Status: ");
  Serial.println(irStatus);

  Serial.println();

  Serial.println("Microphone Sensor");
  Serial.print("Mic AO Value: ");
  Serial.println(micAnalog);
  Serial.print("Sound Status: ");
  Serial.println(soundStatus);

  Serial.println();

  Serial.println("System");
  Serial.print("Warning Count: ");
  Serial.println(warningCount);
  Serial.print("System Status: ");
  Serial.println(systemStatus);
  Serial.print("Buzzer Status: ");
  Serial.println(buzzerStatus);

  Serial.println("---------------------------------");
  Serial.println();
}

// ====== OLED DISPLAY OUTPUT ======
void showOLED() {
  if (!oledOK) return;

  display.clearDisplay();
  display.setTextColor(WHITE);
  display.setTextSize(1);
  display.setCursor(0, 0);

  if (displayPage == 0) {
    showDHTPage();
  } else if (displayPage == 1) {
    showLDRPage();
  } else if (displayPage == 2) {
    showIRPage();
  } else if (displayPage == 3) {
    showMicPage();
  }

  display.display();
}

// SECTION A - DHT
void showDHTPage() {
  display.println("Section A: DHT11");
  display.println("----------------");

  if (isnan(humidity) || isnan(temperature)) {
    display.println("DHT11 Error!");
  } else {
    display.print("Temp: ");
    display.print(temperature);
    display.println(" C");

    display.print("Hum : ");
    display.print(humidity);
    display.println(" %");

    display.println();

    display.print("Temp Warn: ");
    display.println(tempWarning ? "YES" : "NO");

    display.print("Hum Warn : ");
    display.println(humidityWarning ? "YES" : "NO");
  }

  display.setCursor(0, 56);
  display.println("Press btn: Next");
}

// SECTION B - LDR
void showLDRPage() {
  display.println("Section B: LDR");
  display.println("----------------");

  display.print("LDR Value: ");
  display.println(ldrValue);

  display.print("Light: ");
  display.println(lightStatus);

  display.println();

  display.print("Warning: ");
  display.println(lightWarning ? "YES" : "NO");

  display.setCursor(0, 56);
  display.println("Press btn: Next");
}

// SECTION C - IR
void showIRPage() {
  display.println("Section C: IR");
  display.println("----------------");

  display.print("IR Value: ");
  display.println(irValue);

  display.print("Status: ");
  display.println(irStatus);

  display.println();

  display.print("Warning: ");
  display.println(irWarning ? "YES" : "NO");

  display.setCursor(0, 56);
  display.println("Press btn: Next");
}

// SECTION D - MIC
void showMicPage() {
  display.println("Section D: Mic");
  display.println("----------------");

  display.print("Mic AO: ");
  display.println(micAnalog);

  display.print("Sound: ");
  display.println(soundStatus);

  display.println();

  display.print("Warning: ");
  display.println(soundWarning ? "YES" : "NO");

  display.setCursor(0, 56);
  display.println("Press btn: Next");
}



void setup() {
  Serial.begin(115200);
  delay(1000);

  pinMode(IR_PIN, INPUT);
  pinMode(LDR_PIN, INPUT);
  pinMode(BUZZER_PIN, OUTPUT);
  pinMode(BUTTON_PIN, INPUT_PULLUP);

  digitalWrite(BUZZER_PIN, LOW);

  dht.begin();

  setupOLED();
  wifiConnection();


  Serial.println("=================================");
  Serial.print("Device ID: ");
  Serial.println(DEVICE_ID);
  
  Serial.println("=================================");

  readSensors();
  showSerialData();
  showOLED();
}
  
void loop() {
  // Button must always be checked fast
  checkButton();

  unsigned long currentMillis = millis();

  // Check WiFi only when disconnected
  if (WiFi.status() != WL_CONNECTED) {
    wifiConnection();
  }

  // Read sensor every 1 second
  if (currentMillis - lastSensorTime >= sensorInterval) {
    lastSensorTime = currentMillis;
    readSensors();
  }

  // Update OLED every 1 second
  if (currentMillis - lastDisplayTime >= displayInterval) {
    lastDisplayTime = currentMillis;
    showOLED();
  }

  // Print Serial every 3 seconds only
  if (currentMillis - lastSerialTime >= serialInterval) {
    lastSerialTime = currentMillis;
    showSerialData();
  }

  // Upload every 5 seconds
  if (currentMillis - lastUploadTime >= uploadInterval) {
    lastUploadTime = currentMillis;
    uploadData();
  }
}