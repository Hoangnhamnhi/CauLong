@echo off
chcp 65001 > nul
cd /d "%~dp0"
title Sao chép dự án vào XAMPP htdocs

echo ======================================================================
echo   DỰ ÁN SÂN CẦU LÔNG ONLINE - XUẤT BẢN VÀO XAMPP HTDOCS
echo ======================================================================
echo.

set HTDOCS=
if exist "E:\xampp\htdocs" set HTDOCS=E:\xampp\htdocs
if exist "C:\xampp\htdocs" set HTDOCS=C:\xampp\htdocs
if exist "D:\xampp\htdocs" set HTDOCS=D:\xampp\htdocs

if "%HTDOCS%"=="" (
    echo [!] Khong tim thay thu muc htdocs cua XAMPP tren o dia C, D, E.
    pause
    exit /b
)

echo [*] Thu muc XAMPP dich: %HTDOCS%\CauLong
echo [*] Dang sao chep toan bo thu muc du an vao XAMPP htdocs...
echo.

if not exist "%HTDOCS%\CauLong" mkdir "%HTDOCS%\CauLong"
xcopy /E /I /Y /Q "%~dp0*" "%HTDOCS%\CauLong\"

echo.
echo ======================================================================
echo   DA SAO CHEP THANH CONG!
echo.
echo   Tu bay gio, chi can bat Apache va MySQL trong XAMPP Control Panel,
echo   ban co the truy cap truc tiep vao dia chi:
echo.
echo   http://localhost/CauLong/html/trang_chu.html
echo ======================================================================
echo.

start http://localhost/CauLong/html/trang_chu.html
pause
