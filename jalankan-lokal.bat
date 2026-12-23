@echo off
title SIBUMDES Kabupaten Polewali Mandar — Peluncur Server Lokal
echo ====================================================================
echo   SIBUMDES KABUPATEN POLEWALI MANDAR (NaRa Flow v3.0)
echo ====================================================================
echo.

where php >nul 2>nul
if %errorlevel% neq 0 (
    echo [INFO] PHP belum ditemukan di PATH sistem.
    echo Pastikan PHP 8.1+ atau Laragon / XAMPP telah terpasang dan masuk ke PATH.
    pause
    exit /b 1
)

if not exist ".env" (
    echo [INFO] File .env belum ditemukan. Menyalin .env.example menjadi .env ...
    copy ".env.example" ".env" >nul
    echo [OK] File .env berhasil dibuat. Sesuaikan DB_CONNECTION=mysql atau DB_CONNECTION=sqlite di .env bila diperlukan.
    echo.
)

echo [OK] Menjalankan server SIBUMDES di http://localhost:8000 ...
echo Tekan Ctrl+C untuk menghentikan server.
echo.
start "" "http://localhost:8000"
php -S localhost:8000 -t public
