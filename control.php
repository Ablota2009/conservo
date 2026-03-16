#include <Wire.h>
#include <LiquidCrystal_I2C.h>

LiquidCrystal_I2C lcd(0x3F, 16, 2);

int leds[] = {2, 3, 4, 5, 6, 7, 8, 9, 10, 11};
int pirPin = 12;

unsigned long stateStartTime = 0;
unsigned long lastScrollTime = 0;
int scrollIndex = 0;

const unsigned long WELCOME_DURATION = 5000;
const unsigned long LED_DURATION = 5000;
const unsigned long GOODBYE_DURATION = 5000;

const String WELCOME_TEXT = "Welcome Master! >w<";
const String GOODBYE_TEXT = "Goodbye Master! :(";

enum State {IDLE, WELCOME, LED_WAIT, GOODBYE, TYPING};
State currentState = IDLE;

String currentText = "";
String inputString = "";
String typingBuffer = "";
boolean stringComplete = false;
boolean motionEnabled = false;
boolean lcdTypingMode = false;

void setup() {
  Serial.begin(9600);
  inputString.reserve(200);
  typingBuffer.reserve(32);
  
  pinMode(pirPin, INPUT);
  for (int i = 0; i < 10; i++) {
    pinMode(leds[i], OUTPUT);
    digitalWrite(leds[i], LOW);
  }
  
  Wire.begin();
  lcd.init();
  lcd.backlight();
  lcd.clear();
  lcd.setCursor(0, 0);
  lcd.print("System Ready");
  lcd.setCursor(0, 1);
  lcd.print("Motion OFF");
  delay(2000);
  lcd.clear();
  lcd.noBacklight();
  
  Serial.println("SYSTEM:READY|MOTION_EN:0");
}

void loop() {
  checkTypingInput();
  
  if (stringComplete) {
    processCommand(inputString);
    inputString = "";
    stringComplete = false;
  }
  
  int motion = LOW;
  if (motionEnabled) {
    motion = digitalRead(pirPin);
  }
  
  static unsigned long lastSend = 0;
  if (millis() - lastSend > 500) {
    sendStatusToHTML(motion);
    lastSend = millis();
  }
  
  switch(currentState) {
    case IDLE:
      if (motion == HIGH && motionEnabled && !lcdTypingMode) {
        currentState = WELCOME;
        stateStartTime = millis();
        scrollIndex = 0;
        allLEDsOn();
        lcd.backlight();
        lcd.clear();
        currentText = WELCOME_TEXT;
      }
      else if (currentText.length() > 0 && !lcdTypingMode) {
        displayTextOnLCD();
      }
      break;
      
    case WELCOME:
      if (millis() - stateStartTime >= WELCOME_DURATION) {
        currentState = LED_WAIT;
        stateStartTime = millis();
      }
      scrollText();
      break;
      
    case LED_WAIT:
      if (millis() - stateStartTime >= (LED_DURATION - WELCOME_DURATION)) {
        allLEDsOff();
        currentState = GOODBYE;
        stateStartTime = millis();
        scrollIndex = 0;
        lcd.clear();
        lcd.backlight();
        currentText = GOODBYE_TEXT;
      }
      break;
      
    case GOODBYE:
      scrollText();
      if (millis() - stateStartTime >= GOODBYE_DURATION) {
        lcd.clear();
        lcd.noBacklight();
        currentState = IDLE;
        currentText = "";
      }
      break;
      
    case TYPING:
      displayTypingText();
      break;
  }
}

void checkTypingInput() {
  while (Serial.available()) {
    char inChar = (char)Serial.read();
    
    // ✅ FIXED: Proper newline detection
    if (inChar == '\n' || inChar == '\r') {
      if (typingBuffer.length() > 0) {
        inputString = typingBuffer;
        stringComplete = true;
        typingBuffer = "";
      }
      lcdTypingMode = false;
      currentState = IDLE;
      lcd.noBacklight();
      return;
    } 
    else if (inChar == 127 || inChar == 8) {
      if (typingBuffer.length() > 0) {
        typingBuffer.remove(typingBuffer.length() - 1);
        lcdTypingMode = true;
        currentState = TYPING;
      }
    } 
    else if (inChar >= 32 && inChar <= 126) {
      typingBuffer += inChar;
      lcdTypingMode = true;
      currentState = TYPING;
    }
  }
}

void displayTypingText() {
  lcd.backlight();
  lcd.clear();
  lcd.setCursor(0, 0);
  String displayText = typingBuffer;
  if (displayText.length() > 16) {
    displayText = displayText.substring(displayText.length() - 16);
  }
  lcd.print(displayText);
  for (int i = displayText.length(); i < 16; i++) lcd.print(" ");
  lcd.setCursor(0, 1);
  lcd.print("Typing...     ");
}

void displayTextOnLCD() {
  lcd.backlight();
  lcd.clear();
  lcd.setCursor(0, 0);
  if (currentText.length() <= 16) {
    lcd.print(currentText);
    for (int i = currentText.length(); i < 16; i++) lcd.print(" ");
    lcd.setCursor(0, 1);
    lcd.print("               ");
  } else {
    lcd.print(currentText.substring(0, 16));
    lcd.setCursor(0, 1);
    String line2 = currentText.substring(16);
    if (line2.length() > 16) line2 = line2.substring(0, 16);
    lcd.print(line2);
    for (int i = line2.length(); i < 16; i++) lcd.print(" ");
  }
}

void scrollText() {
  if (millis() - lastScrollTime >= 300) {
    lastScrollTime = millis();
    String display = currentText + "           ";
    int len = display.length();
    lcd.clear();
    lcd.setCursor(0, 0);
    lcd.print(display.substring(scrollIndex, scrollIndex + 16));
    scrollIndex++;
    if (scrollIndex > len - 16) scrollIndex = 0;
  }
}

void sendStatusToHTML(int motion) {
  String status = "STATE:";
  switch (currentState) {
    case IDLE: status += "IDLE"; break;
    case WELCOME: status += "WELCOME"; break;
    case LED_WAIT: status += "LED_WAIT"; break;
    case GOODBYE: status += "GOODBYE"; break;
    case TYPING: status += "TYPING"; break;
  }
  status += "|MOTION:" + String(motion);
  status += "|MOTION_ENABLED:" + String(motionEnabled ? "1" : "0");
  status += "|TYPING_MODE:" + String(lcdTypingMode ? "1" : "0");
  status += "|LEDS:";
  for (int i = 0; i < 10; i++) {
    status += digitalRead(leds[i]) == HIGH ? "1" : "0";
  }
  status += "|LCD:" + currentText;
  Serial.println(status);
}

void processCommand(String cmd) {
  cmd.trim();
  Serial.print("CMD:"); Serial.println(cmd);
  
  if (cmd == "MOTION_ENABLE") {
    motionEnabled = true;
    Serial.println("MOTION_ENABLED:1");
  }
  else if (cmd == "MOTION_DISABLE") {
    motionEnabled = false;
    allLEDsOff();
    currentState = IDLE;
    lcd.clear();
    lcd.noBacklight();
    Serial.println("MOTION_ENABLED:0");
  }
  else if (cmd == "TEST_LEDS") testLEDs();
  else if (cmd == "ALL_ON") allLEDsOn();
  else if (cmd == "ALL_OFF") allLEDsOff();
  else if (cmd == "FORCE_WELCOME") {
    currentState = WELCOME;
    stateStartTime = millis();
    scrollIndex = 0;
    allLEDsOn();
    lcd.backlight();
    lcd.clear();
    currentText = WELCOME_TEXT;
  }
  else if (cmd == "FORCE_GOODBYE") {
    currentState = GOODBYE;
    stateStartTime = millis();
    scrollIndex = 0;
    allLEDsOff();
    lcd.backlight();
    lcd.clear();
    currentText = GOODBYE_TEXT;
  }
  else if (cmd.startsWith("TEXT:")) {
    currentText = cmd.substring(5);
    lcd.backlight();
    displayTextOnLCD();
    currentState = IDLE;
  }
}

void allLEDsOn() { for (int i = 0; i < 10; i++) digitalWrite(leds[i], HIGH); }
void allLEDsOff() { for (int i = 0; i < 10; i++) digitalWrite(leds[i], LOW); }
void testLEDs() {
  for (int i = 0; i < 10; i++) { digitalWrite(leds[i], HIGH); delay(100); }
  delay(500);
  for (int i = 0; i < 10; i++) { digitalWrite(leds[i], LOW); }
}
