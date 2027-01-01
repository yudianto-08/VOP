@echo off
chcp 65001 >nul
echo ============================================================
echo   PEMBUNGKUS APLIKASI E-VOTING OSIS ^& PESANTREN KE .EXE
echo ============================================================
echo.

where python >nul 2>nul
if %errorlevel% neq 0 (
    echo [ERROR] Python belum terpasang. Unduh dari https://www.python.org/downloads/
    echo Pastikan mencentang "Add Python to PATH" saat instalasi.
    pause
    exit /b 1
)

echo [1/3] Memeriksa dan memasang PyInstaller...
python -m pip install --upgrade pip pyinstaller

echo.
echo [2/3] Mengompilasi EVotingOSIS.exe...
python -m PyInstaller --onefile --noconsole --name "EVotingOSIS" "%~dp0evoting_launcher.py"

if %errorlevel% neq 0 (
    echo [ERROR] Proses kompilasi gagal.
    pause
    exit /b 1
)

echo.
echo [3/3] Selesai! Berkas hasil berada di folder dist\EVotingOSIS.exe
echo Salin EVotingOSIS.exe ke folder utama aplikasi (sejajar dengan index.php).
echo ============================================================
pause
