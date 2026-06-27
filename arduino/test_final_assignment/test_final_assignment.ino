// muhammad azizi 301310
// final project - sensor testing only

#include <Wire.h>
#include <Adafruit_GFX.h>
#include <Adafruit_SSD1306.h>
#include "DHT.h"

// ====== OLED SETUP ======
#define SCREEN_WIDTH 128
#define SCREEN_HEIGHT 64
#define OLED_SDA 21
#define OLED_SCL 22

Adafruit_SSD1306 display(SCREEN_WIDTH, SCREEN_HEIGHT, &Wire, -1);
bool oledOK = false;

// ====== DHT11 SETUP ======
#define DHT_PIN 4
#define DHT_TYPE DHT11
DHT dht(DHT_PIN, DHT_TYPE);

// ====== MICROPHONE SETUP ======
#define MIC_AO_PIN 32
//#define MIC_DO_PIN 27

// ====== ACTIVE IR SENSOR ======
#define IR_PIN 26

// ====== LDR SENSOR ======
// Your current LDR uses GPIO13, suitable for digital DO reading
#define LDR_PIN 13

// ====== BUZZER ======
#define BUZZER_PIN 23

// ====== BUTTON ======
#define BUTTON_PIN 25

// ====== OLED PAGE CONTROL ======
int displayPage = 0;   // 0=DHT11, 1=LDR, 2=IR, 3=MIC, 4=SYSTEM
int totalPages = 5;

bool lastButtonState = HIGH;
unsigned long lastDebounceTime = 0;
unsigned long debounceDelay = 250;

// ====== SENSOR VALUES ======
float humidity = 0;
float temperature = 0;

//int micDigital = 0;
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

// ====== SETUP OLED ======
void setupOLED() {
  Wire.begin(OLED_SDA, OLED_SCL);

  oledOK = display.begin(SSD1306_SWITCHCAPVCC, 0x3C);

  if (!oledOK) {
    Serial.println("OLED not found. Try address 0x3D or check wiring.");
    return;
  }

  display.clearDisplay();
  display.setTextColor(WHITE);
  display.setTextSize(1);
  display.setCursor(0, 0);
  display.println("Smart Room System");
  display.println("Sensor Test Mode");
  display.println("No WiFi / No API");
  display.println("Button: Change Page");
  display.display();

  delay(2000);
}

// ====== READ SENSOR VALUES ======
void readSensors() {
  humidity = dht.readHumidity();
  temperature = dht.readTemperature();

  //micDigital = digitalRead(MIC_DO_PIN);
  micAnalog = analogRead(MIC_AO_PIN);
  irValue = digitalRead(IR_PIN);
  ldrValue = digitalRead(LDR_PIN);
  

  // ====== MICROPHONE STATUS ======
  // Most microphone modules:
  // LOW = sound detected
  // HIGH = quiet
  if (micAnalog < 1000) {
    soundStatus = "Quiet";
    soundWarning = false;
  } else {
    soundStatus = "Loud";
    soundWarning = true;
  }

  // ====== IR STATUS ======
  // Most IR sensors:
  // LOW = object detected
  // HIGH = no object
  if (irValue == LOW) {
    irStatus = "Object Detected";
    irWarning = true;
  } else {
    irStatus = "No Object";
    irWarning = false;
  }

  // ====== LDR STATUS ======
  // Some LDR modules:
  // LOW = dark
  // HIGH = normal / bright
  if (ldrValue == HIGH) {
    lightStatus = "Dark";
    lightWarning = true;
  } else {
    lightStatus = "Normal Light";
    lightWarning = false;
  }

  // ====== DHT WARNING ======
  tempWarning = false;
  humidityWarning = false;

  if (!isnan(temperature) && temperature > 35) {
    tempWarning = true;
  }

  if (!isnan(humidity) && humidity > 80) {
    humidityWarning = true;
  }

  // ====== COUNT WARNINGS ======
  warningCount = 0;

  if (tempWarning) warningCount++;
  if (humidityWarning) warningCount++;
  if (soundWarning) warningCount++;
  if (lightWarning) warningCount++;
  if (irWarning) warningCount++;

  // ====== SYSTEM STATUS ======
  // Buzzer ON if 2 or more warnings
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
  bool buttonState = digitalRead(BUTTON_PIN);

  if (buttonState == LOW && lastButtonState == HIGH) {
    if (millis() - lastDebounceTime > debounceDelay) {
      displayPage++;

      if (displayPage >= totalPages) {
        displayPage = 0;
      }

      Serial.print("Button pressed. OLED page changed to: ");
      Serial.println(displayPage);

      lastDebounceTime = millis();
    }
  }

  lastButtonState = buttonState;
}

// ====== SERIAL OUTPUT ======
void showSerialData() {
  Serial.println("---------- SENSOR DATA ----------");

  Serial.print("Current OLED Page: ");
  if (displayPage == 0) Serial.println("Page 1 - DHT11");
  else if (displayPage == 1) Serial.println("Page 2 - LDR");
  else if (displayPage == 2) Serial.println("Page 3 - IR");
  else if (displayPage == 3) Serial.println("Page 4 - Microphone");
  else if (displayPage == 4) Serial.println("Page 5 - System");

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

  Serial.println("LDR Sensor");
  Serial.print("LDR Value: ");
  Serial.println(ldrValue);
  Serial.print("Light Status: ");
  Serial.println(lightStatus);
  Serial.print("Light Warning: ");
  Serial.println(lightWarning ? "YES" : "NO");

  Serial.println();

  Serial.println("Active IR Sensor");
  Serial.print("IR Value: ");
  Serial.println(irValue);
  Serial.print("IR Status: ");
  Serial.println(irStatus);
  Serial.print("IR Warning: ");
  Serial.println(irWarning ? "YES" : "NO");

  Serial.println();

  Serial.println("Microphone Sensor");
  //Serial.print("Mic DO Value: ");
  //Serial.println(micDigital);
  Serial.print("Mic AO Value: ");
  Serial.println(micAnalog);
  Serial.print("Sound Status: ");
  Serial.println(soundStatus);
  Serial.print("Sound Warning: ");
  Serial.println(soundWarning ? "YES" : "NO");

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

// ====== OLED DISPLAY ======
void showOLED() {
  if (!oledOK) return;

  display.clearDisplay();
  display.setTextColor(WHITE);
  display.setTextSize(1);
  display.setCursor(0, 0);

  if (displayPage == 0) {
    showDHTPage();
  } 
  else if (displayPage == 1) {
    showLDRPage();
  } 
  else if (displayPage == 2) {
    showIRPage();
  } 
  else if (displayPage == 3) {
    showMicPage();
  } 
  else if (displayPage == 4) {
    showSystemPage();
  }

  display.display();
}

// ====== OLED PAGE 1: DHT11 ======
void showDHTPage() {
  display.println("Page 1: DHT11");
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

// ====== OLED PAGE 2: LDR ======
void showLDRPage() {
  display.println("Page 2: LDR");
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

// ====== OLED PAGE 3: IR ======
void showIRPage() {
  display.println("Page 3: IR");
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

// ====== OLED PAGE 4: MICROPHONE ======
void showMicPage() {
  display.println("Page 4: Mic");
  display.println("----------------");

  //  display.print("Mic DO: ");
  //  display.println(micDigital);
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

// ====== OLED PAGE 5: SYSTEM ======
void showSystemPage() {
  display.println("Page 5: System");
  display.println("----------------");

  display.print("Warnings: ");
  display.println(warningCount);

  display.print("Status: ");
  display.println(systemStatus);

  display.print("Buzzer: ");
  display.println(buzzerStatus);

  display.println();

  if (systemStatus == "WARNING") {
    display.println("Check condition!");
  } else {
    display.println("Room is normal");
  }

  display.setCursor(0, 56);
  display.println("Press btn: Next");
}

// ====== SETUP ======
void setup() {
  Serial.begin(115200);
  delay(1000);

  //pinMode(MIC_DO_PIN, INPUT);
  pinMode(MIC_AO_PIN, INPUT);
  pinMode(IR_PIN, INPUT);
  pinMode(LDR_PIN, INPUT);
  pinMode(BUZZER_PIN, OUTPUT);
  pinMode(BUTTON_PIN, INPUT_PULLUP);

  digitalWrite(BUZZER_PIN, LOW);

  dht.begin();
  setupOLED();

  Serial.println("=================================");
  Serial.println("Smart Room Sensor Test Started");
  Serial.println("WiFi Removed");
  Serial.println("API Removed");
  Serial.println("OLED + Serial Monitor Only");
  Serial.println("=================================");

  readSensors();
  showSerialData();
  showOLED();
}

// ====== LOOP ======
void loop() {
  checkButton();

  readSensors();
  showSerialData();
  showOLED();

  delay(1000);
}