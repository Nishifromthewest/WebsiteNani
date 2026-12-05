@echo off
rem Keukenscherm met automatisch afdrukken zonder afdrukvenster.
rem 1. Zet de bonnenprinter als STANDAARDPRINTER in Windows (Instellingen > Printers).
rem 2. Vervang het adres hieronder door jullie echte adres als de site online staat.
rem 3. Dubbelklik dit bestand. Meld je aan, ga naar Keuken en zet "Automatisch afdrukken" aan.
set URL=http://localhost:8000/staff/index.php?p=keuken
set CHROME="%ProgramFiles%\Google\Chrome\Application\chrome.exe"
if not exist %CHROME% set CHROME="%ProgramFiles(x86)%\Google\Chrome\Application\chrome.exe"
start "" %CHROME% --kiosk-printing --user-data-dir="%LOCALAPPDATA%\NaniKeuken" --app=%URL%
