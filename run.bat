@echo off
title Starting Iron Slot App...


tasklist /FI "IMAGENAME eq httpd.exe" 2>NUL | find /I /N "httpd.exe">NUL
if "%ERRORLEVEL%"=="1" (
    start "" "C:\xampp\apache\bin\httpd.exe"
)

tasklist /FI "IMAGENAME eq mysqld.exe" 2>NUL | find /I /N "mysqld.exe">NUL
if "%ERRORLEVEL%"=="1" (
    start "" "C:\xampp\mysql\bin\mysqld.exe" --port=3307
)

timeout /t 2 /nobreak >NUL
start "" "http://localhost/GymBooking/index.php"