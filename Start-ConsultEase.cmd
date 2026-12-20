@echo off
setlocal
powershell.exe -NoProfile -File "%~dp0scripts\start-local.ps1"
if errorlevel 1 (
    echo.
    echo ConsultEase could not open. See the error above.
    pause
    exit /b 1
)
