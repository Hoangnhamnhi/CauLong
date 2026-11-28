@echo off
cd /d "%~dp0"
title Cau Long Online - PHP Server

set "PHP=C:\xampp\php\php.exe"

if not exist "%PHP%" (
    echo Khong tim thay PHP tai C:\xampp\php\php.exe
    echo Hay cai XAMPP hoac sua bien PHP trong file start.cmd.
    pause
    exit /b 1
)

echo Dang khoi dong website...
start "PHP Server" /b "%PHP%" -S 127.0.0.1:8000

timeout /t 2 /nobreak > nul
start "" "http://127.0.0.1:8000/html/trang_chu.html"

echo Website da mo tren trinh duyet.
echo Link: http://127.0.0.1:8000/html/trang_chu.html
echo Khong dong cua so nay khi dang su dung website.
pause
